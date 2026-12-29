<?php

declare(strict_types=1);

namespace Touch\Console\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Style\SymfonyStyle;
use Touch\Console\ApplicationLoader;
use Touch\Console\Container\CompiledFile;
use Touch\Console\Filesystem\Path;

/** @internal */
#[AsCommand(name: 'container:compile', description: 'Compile the container now, not on the first request')]
final class ContainerCompileCommand
{
    private const string HOW_TO_ENABLE = <<<'TEXT'
        The container is not compiled. Enable it in bootstrap/app.php, before Application::create():
        $kernel->getBuilder()->enableCompilation(dirname(__DIR__) . '/var/cache/container');
        TEXT;

    public function __construct(private readonly ApplicationLoader $loader) {}

    public function __invoke(SymfonyStyle $io): int
    {
        $file = CompiledFile::of($this->loader->load());
        if ($file === null) {
            $io->getErrorStyle()->writeln(self::HOW_TO_ENABLE);
            return Command::FAILURE;
        }

        if (!@unlink($file)) {
            $io->getErrorStyle()->error("Cannot delete {$file}");
            return Command::FAILURE;
        }

        // In another process: this one already has the old class loaded and would not write it again
        [$exitCode, $messages] = $this->runBootstrap();
        clearstatcache();
        if ($exitCode !== 0 || !is_file($file)) {
            $io->getErrorStyle()->error("The container was not compiled (exit code {$exitCode}). {$messages}");
            return Command::FAILURE;
        }

        $io->writeln('Compiled ' . OutputFormatter::escape(Path::relative($file, $this->loader->root)));
        return Command::SUCCESS;
    }

    /** @return array{int, string} the exit code and what the process wrote */
    private function runBootstrap(): array
    {
        $pipes = [];
        $process = proc_open(
            [PHP_BINARY, '-d', 'display_errors=stderr', "{$this->loader->root}/bootstrap/app.php"],
            [1 => ['pipe', 'w'], 2 => ['redirect', 1]],
            $pipes,
            $this->loader->root,
        );
        if ($process === false) {
            return [1, 'PHP could not be started.'];
        }
        $messages = trim((string) stream_get_contents($pipes[1]));
        fclose($pipes[1]);

        return [proc_close($process), $messages];
    }
}
