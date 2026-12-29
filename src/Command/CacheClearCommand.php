<?php

declare(strict_types=1);

namespace Touch\Console\Command;

use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Style\SymfonyStyle;
use Touch\Application;
use Touch\Console\ApplicationLoader;
use Touch\Console\Container\CompiledFile;
use Touch\Console\Filesystem\CacheFolder;
use Touch\Console\Filesystem\Directory;
use Touch\Console\Filesystem\Path;
use Touch\Core\Contracts\CachingProvider;

/** @internal */
#[AsCommand(name: 'cache:clear', description: 'Delete the compiled container and empty the caches of the providers')]
final class CacheClearCommand
{
    public function __construct(private readonly ApplicationLoader $loader) {}

    public function __invoke(SymfonyStyle $io): int
    {
        $application = $this->loader->load();
        $errors = $io->getErrorStyle();
        $exitCode = Command::SUCCESS;
        $cleared = [];

        $compiled = CompiledFile::of($application);
        if ($compiled !== null) {
            if (@unlink($compiled)) {
                $cleared[] = 'Deleted ' . $this->shown($compiled);
            } else {
                $errors->writeln('Cannot delete ' . $this->shown($compiled));
                $exitCode = Command::FAILURE;
            }
        }

        foreach ($this->cacheDirectories($application) as $directory) {
            // Resolved once: what is checked is what gets emptied
            $real = realpath($directory);
            $refusal = CacheFolder::refusal($directory, $real, $this->loader->root);
            if ($refusal !== null) {
                $errors->writeln('Refused to empty ' . $this->shown($directory) . ": {$refusal}.");
                $exitCode = Command::FAILURE;
                continue;
            }
            // A folder that is not there has nothing to empty
            if ($real === false) {
                continue;
            }
            try {
                Directory::empty($real);
                $cleared[] = 'Emptied ' . $this->shown($real);
            } catch (RuntimeException $exception) {
                $errors->writeln(OutputFormatter::escape($exception->getMessage()));
                $exitCode = Command::FAILURE;
            }
        }

        // Two providers may spell the same folder differently
        $io->writeln(array_unique($cleared));
        if ($cleared === [] && $exitCode === Command::SUCCESS) {
            $io->writeln('Nothing to clear.');
        }
        return $exitCode;
    }

    /** @return list<string> */
    private function cacheDirectories(Application $application): array
    {
        $directories = [];
        foreach ($application->getKernel()->getProviders() as $provider) {
            if ($provider instanceof CachingProvider) {
                $directories = [...$directories, ...$provider->cacheDirectories()];
            }
        }
        return array_values(array_unique($directories));
    }

    private function shown(string $path): string
    {
        // Only an absolute path can lose its "..": a relative one is shown as the provider wrote it
        if (Path::isAbsolute($path)) {
            $path = Path::normalize($path);
        }
        return OutputFormatter::escape(Path::relative($path, $this->loader->root));
    }
}
