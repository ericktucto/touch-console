<?php

declare(strict_types=1);

namespace Touch\Console\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;
use Touch\Console\ApplicationLoader;

/** @internal */
#[AsCommand(name: 'config:check', description: 'Start the application and tell whether something fails')]
final class ConfigCheckCommand
{
    public function __construct(private readonly ApplicationLoader $loader) {}

    public function __invoke(SymfonyStyle $io): int
    {
        try {
            $application = $this->loader->load();
            // Runs the callbacks of the route groups, which otherwise wait for the first request
            $routes = count($application->route()->getRoutes());
        } catch (Throwable $exception) {
            $io->getErrorStyle()->error($exception::class . ': ' . $exception->getMessage());
            return Command::FAILURE;
        }

        $io->writeln(sprintf(
            'OK: env %s, %s, %s.',
            OutputFormatter::escape((string) $application->config('env')),
            $this->counted($routes, 'route'),
            $this->counted(count($application->getKernel()->getProviders()), 'provider'),
        ));
        return Command::SUCCESS;
    }

    private function counted(int $count, string $noun): string
    {
        return $count === 1 ? "1 {$noun}" : "{$count} {$noun}s";
    }
}
