<?php

declare(strict_types=1);

namespace Touch\Console\Command;

use InvalidArgumentException;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Touch\Console\ApplicationLoader;

/** @internal */
#[AsCommand(name: 'route:url', description: 'Print the URL of a named route')]
final class RouteUrlCommand
{
    public function __construct(private readonly ApplicationLoader $loader) {}

    /** @param array<string> $parameters */
    public function __invoke(
        SymfonyStyle $io,
        OutputInterface $output,
        #[Argument('The name of the route')]
        string $name,
        #[Argument('The parameters of the URL, as key=value')]
        array $parameters = [],
    ): int {
        $router = $this->loader->load()->route();

        try {
            $values = $this->parse($parameters);
            $values = $this->encodePathValues($router->getNamedRoute($name)->getPath(), $values);
            $url = $router->generateUrl($name, $values);
        } catch (InvalidArgumentException $exception) {
            // To stderr, so that a script which captures the URL never captures a message instead
            $io->getErrorStyle()->error($exception->getMessage());
            return Command::FAILURE;
        }

        $output->writeln($url, OutputInterface::OUTPUT_RAW);
        return Command::SUCCESS;
    }

    /**
     * @param array<string> $parameters
     * @return array<string, string>
     */
    private function parse(array $parameters): array
    {
        $values = [];
        foreach ($parameters as $parameter) {
            $parts = explode('=', $parameter, 2);
            if (count($parts) !== 2 || $parts[0] === '') {
                throw new InvalidArgumentException(
                    "Write the parameter \"{$parameter}\" as key=value, for example id=5.",
                );
            }
            [$key, $value] = $parts;
            if (array_key_exists($key, $values)) {
                throw new InvalidArgumentException("The parameter \"{$key}\" is given twice.");
            }
            $values[$key] = $value;
        }
        return $values;
    }

    /**
     * generateUrl() puts the values in the path as they are: a space, "/" or "?" would change the URL. The ones
     * that go to the query are encoded by generateUrl() itself.
     *
     * @param array<string, string> $values
     * @return array<string, string>
     */
    private function encodePathValues(string $path, array $values): array
    {
        // The placeholders {name} and {name:pattern}, as league/route reads them
        preg_match_all('/\{([^}:]+)(?::[^}]+)?\}/', $path, $placeholders);

        foreach ($placeholders[1] as $key) {
            if (!array_key_exists($key, $values)) {
                continue;
            }
            if ($values[$key] === '') {
                throw new InvalidArgumentException("The parameter \"{$key}\" is part of the path: it cannot be empty.");
            }
            $values[$key] = rawurlencode($values[$key]);
        }
        return $values;
    }
}
