<?php

declare(strict_types=1);

namespace Touch\Console\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Style\SymfonyStyle;
use Touch\Console\Server\DevelopmentServer;

/**
 * Does not load the application: the server loads it on each request, so an error in it shows up there.
 *
 * @internal
 */
#[AsCommand(name: 'serve', description: 'Serve public/ with PHP\'s web server, for development only')]
final class ServeCommand
{
    public function __construct(private readonly string $root) {}

    public function __invoke(
        SymfonyStyle $io,
        #[Option('The address to listen on')]
        string $host = '127.0.0.1',
        #[Option('The port to listen on')]
        string $port = '8000',
    ): int {
        if (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
            $io->getErrorStyle()->error("The port must be a number from 1 to 65535, not \"{$port}\".");
            return Command::FAILURE;
        }
        if (!is_file("{$this->root}/public/index.php")) {
            $io->getErrorStyle()->error("{$this->root}/public/index.php does not exist: there is nothing to serve.");
            return Command::FAILURE;
        }

        $server = new DevelopmentServer($this->root, $host, (int) $port);
        $io->writeln([
            'Serving http://' . OutputFormatter::escape($server->address()) . ', for development only.',
            'Press Ctrl+C to stop.',
        ]);

        return $server->run();
    }
}
