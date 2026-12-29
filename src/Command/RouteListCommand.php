<?php

declare(strict_types=1);

namespace Touch\Console\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Touch\Console\ApplicationLoader;
use Touch\Console\Route\RouteDescription;

/** @internal */
#[AsCommand(name: 'route:list', description: 'List the routes of the application')]
final class RouteListCommand
{
    public function __construct(private readonly ApplicationLoader $loader) {}

    public function __invoke(
        SymfonyStyle $io,
        OutputInterface $output,
        #[Option('Only the routes that answer this method')]
        ?string $method = null,
        #[Option('Only the routes whose path contains this text')]
        ?string $path = null,
        #[Option('Only the routes whose name contains this text')]
        ?string $name = null,
        #[Option('Print the routes as JSON')]
        bool $json = false,
    ): int {
        $router = $this->loader->load()->route();

        $routes = [];
        foreach ($router->getRoutes() as $route) {
            $description = RouteDescription::of($route, $router->handlerOf($route), $this->loader->root);
            if ($this->matches($description, $method, $path, $name)) {
                $routes[] = $description;
            }
        }

        if ($json) {
            $this->printJson($output, $routes);
        } elseif ($routes === []) {
            // To stderr: the output of this command is only routes
            $io->getErrorStyle()->writeln('No routes found.');
        } else {
            $this->printTable($io, $routes, RouteDescription::middlewareNames($router->getMiddlewareStack()));
        }
        return Command::SUCCESS;
    }

    private function matches(RouteDescription $route, ?string $method, ?string $path, ?string $name): bool
    {
        return ($method === null || in_array(strtoupper($method), array_map(strtoupper(...), $route->methods), true))
            && ($path === null || str_contains($route->path, $path))
            && ($name === null || ($route->name !== null && str_contains($route->name, $name)));
    }

    /** @param list<RouteDescription> $routes */
    private function printJson(OutputInterface $output, array $routes): void
    {
        $data = array_map(fn(RouteDescription $route): array => [
            'method' => $route->methods,
            'path' => $route->path,
            'name' => $route->name,
            'handler' => $route->handler,
            'middleware' => $route->middleware,
        ], $routes);

        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;
        // Raw: the console would read a "<...>" inside a value as a style tag
        $output->writeln(json_encode($data, $flags), OutputInterface::OUTPUT_RAW);
    }

    /**
     * @param list<RouteDescription> $routes
     * @param list<string> $globalMiddleware
     */
    private function printTable(SymfonyStyle $io, array $routes, array $globalMiddleware): void
    {
        if ($globalMiddleware !== []) {
            $io->writeln('Global middleware: ' . OutputFormatter::escape(implode(', ', $globalMiddleware)));
        }

        $rows = array_map(fn(RouteDescription $route): array => array_map(OutputFormatter::escape(...), [
            implode('|', $route->methods),
            $route->path,
            $route->name ?? '',
            $route->handler,
            implode(', ', $route->middleware),
        ]), $routes);

        $io->table(['Method', 'Path', 'Name', 'Handler', 'Middleware'], $rows);
    }
}
