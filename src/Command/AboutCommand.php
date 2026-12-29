<?php

declare(strict_types=1);

namespace Touch\Console\Command;

use Composer\InstalledVersions;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Style\SymfonyStyle;
use Touch\Application;
use Touch\Console\ApplicationLoader;
use Touch\Console\Container\CompiledFile;
use Touch\Console\Filesystem\Path;
use Touch\Console\Versions;

/** @internal */
#[AsCommand(name: 'about', description: 'Show the versions and the settings of the application')]
final class AboutCommand
{
    private const array EXTENSIONS = ['mbstring', 'apcu', 'redis', 'pdo'];

    public function __construct(private readonly ApplicationLoader $loader) {}

    public function __invoke(SymfonyStyle $io): int
    {
        $application = $this->loader->load();

        $this->section($io, 'Touch', $this->touchPackages());
        $this->section($io, 'PHP', $this->php());
        $this->section($io, 'Application', $this->application($application));

        return Command::SUCCESS;
    }

    /** @param array<string, string> $values */
    private function section(SymfonyStyle $io, string $title, array $values): void
    {
        $io->section($title);
        $rows = [];
        foreach ($values as $name => $value) {
            $rows[] = [$name => OutputFormatter::escape($value)];
        }
        $io->definitionList(...$rows);
    }

    /** @return array<string, string> the version of Touch and of each touch-* package */
    private function touchPackages(): array
    {
        $versions = [];
        foreach (InstalledVersions::getInstalledPackages() as $package) {
            if ($package === 'ericktucto/touch' || str_starts_with($package, 'ericktucto/touch-')) {
                $versions[$package] = Versions::of($package);
            }
        }
        ksort($versions);

        return $versions;
    }

    /** @return array<string, string> */
    private function php(): array
    {
        $values = ['Version' => PHP_VERSION];
        foreach (self::EXTENSIONS as $extension) {
            $values[$extension] = extension_loaded($extension) ? 'loaded' : 'not loaded';
        }
        return $values;
    }

    /** @return array<string, string> */
    private function application(Application $application): array
    {
        $compiled = CompiledFile::of($application);
        $providers = array_map(get_debug_type(...), $application->getKernel()->getProviders());
        $proxies = (array) $application->config('trusted_proxies', []);

        return [
            'Root' => $this->loader->root,
            'Environment' => (string) $application->config('env'),
            'Compiled container' => $compiled === null
                ? 'no'
                : 'yes (' . Path::relative($compiled, $this->loader->root) . ')',
            'Providers' => implode("\n", $providers) ?: 'none',
            'Trusted proxies' => implode(', ', $proxies) ?: 'none',
        ];
    }
}
