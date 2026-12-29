<?php

declare(strict_types=1);

namespace Touch\Console\Command;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Touch\Console\ApplicationLoader;

/** @internal */
#[AsCommand(name: 'container:list', description: 'List the entries of the container')]
final class ContainerListCommand
{
    public function __construct(private readonly ApplicationLoader $loader) {}

    public function __invoke(
        SymfonyStyle $io,
        OutputInterface $output,
        #[Argument('Only the entries that contain this text, in any case')]
        ?string $filter = null,
    ): int {
        $names = $this->loader->load()->getContainer()->getKnownEntryNames();
        if ($filter !== null) {
            $names = array_filter($names, fn(string $name): bool => stripos($name, $filter) !== false);
        }

        if ($names === []) {
            // To stderr: the output of this command is only names
            $io->getErrorStyle()->writeln('No entries found.');
        }
        foreach ($names as $name) {
            $output->writeln($name, OutputInterface::OUTPUT_RAW);
        }
        return Command::SUCCESS;
    }
}
