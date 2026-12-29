<?php

declare(strict_types=1);

namespace Touch\Console;

use Override;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;
use Touch\Console\Command\AboutCommand;
use Touch\Console\Command\CacheClearCommand;
use Touch\Console\Command\ConfigCheckCommand;
use Touch\Console\Command\ConfigShowCommand;
use Touch\Console\Command\ContainerCompileCommand;
use Touch\Console\Command\ContainerListCommand;
use Touch\Console\Command\RouteListCommand;
use Touch\Console\Command\RouteUrlCommand;
use Touch\Console\Command\ServeCommand;

/**
 * The console with all its commands.
 *
 * @internal
 */
final class Console extends Application
{
    public function __construct(ApplicationLoader $loader)
    {
        parent::__construct('Touch Console', Versions::of('ericktucto/touch-console'));

        // addCommands() and invokable commands are what symfony/console 7.4 and 8 have in common
        $this->addCommands([
            new AboutCommand($loader),
            new CacheClearCommand($loader),
            new ConfigCheckCommand($loader),
            new ConfigShowCommand($loader),
            new ContainerCompileCommand($loader),
            new ContainerListCommand($loader),
            new RouteListCommand($loader),
            new RouteUrlCommand($loader),
            new ServeCommand($loader->root),
        ]);
    }

    /**
     * Whatever is thrown, an Error of bootstrap/app.php too, ends as a message and exit code 1. symfony/console
     * would leave an Error as a PHP fatal, and would use the code of an exception as the exit code (255 for the
     * one Whoops makes of a warning).
     */
    #[Override]
    public function doRun(InputInterface $input, OutputInterface $output): int
    {
        try {
            return parent::doRun($input, $output);
        } catch (Throwable $exception) {
            $errors = $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;
            $this->renderThrowable($exception, $errors);
            return Command::FAILURE;
        }
    }
}
