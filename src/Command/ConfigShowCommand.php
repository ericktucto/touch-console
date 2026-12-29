<?php

declare(strict_types=1);

namespace Touch\Console\Command;

use stdClass;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Yaml\Yaml;
use Touch\Console\ApplicationLoader;
use Touch\Console\Config\SecretHider;

/** @internal */
#[AsCommand(name: 'config:show', description: 'Print the config, with its environment variables and without secrets')]
final class ConfigShowCommand
{
    public function __construct(private readonly ApplicationLoader $loader) {}

    public function __invoke(
        SymfonyStyle $io,
        OutputInterface $output,
        #[Argument('Only this key, with dots for the inner ones: databases.mysql')]
        ?string $key = null,
    ): int {
        // What config() returns when the key does not exist: no value of a config file is this object
        $missing = new stdClass();
        $value = $this->loader->load()->config($key ?? '*', $missing);
        if ($value === $missing) {
            $io->getErrorStyle()->error("The config has no key \"{$key}\".");
            return Command::FAILURE;
        }

        // The whole key goes to the hider: databases.mysql.password is a secret too
        $yaml = Yaml::dump(SecretHider::hide($value, $key ?? ''), 10, 2);
        $output->writeln(rtrim($yaml), OutputInterface::OUTPUT_RAW);

        return Command::SUCCESS;
    }
}
