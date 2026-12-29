<?php

declare(strict_types=1);

namespace Touch\Console\Route;

use League\Route\Route;
use Psr\Http\Server\MiddlewareInterface;

/**
 * What route:list shows of a route, as text. It is read from the definition: no controller or middleware is created.
 *
 * @internal
 */
final class RouteDescription
{
    /**
     * @param list<string> $methods
     * @param list<string> $middleware the ones of the group and of the route, not the global ones
     */
    private function __construct(
        public readonly array $methods,
        public readonly string $path,
        public readonly ?string $name,
        public readonly string $handler,
        public readonly array $middleware,
    ) {}

    /** @param callable|array<array-key, mixed>|string $handler as Router::handlerOf() gives it */
    public static function of(Route $route, callable|array|string $handler, string $root): self
    {
        $group = $route->getParentGroup();

        return new self(
            array_values((array) $route->getMethod()),
            self::url($route),
            $route->getName(),
            HandlerName::of($handler, $root),
            [
                ...self::middlewareNames($group?->getMiddlewareStack() ?? []),
                ...self::middlewareNames($route->getMiddlewareStack()),
            ],
        );
    }

    /**
     * @param iterable<MiddlewareInterface|string> $middleware
     * @return list<string>
     */
    public static function middlewareNames(iterable $middleware): array
    {
        $names = [];
        foreach ($middleware as $item) {
            $names[] = is_string($item) ? $item : get_debug_type($item);
        }
        return $names;
    }

    /** The path alone, unless the route only answers to a scheme, host or port. */
    private static function url(Route $route): string
    {
        $scheme = $route->getScheme();
        $host = $route->getHost();
        $port = $route->getPort();
        if ($scheme === null && $host === null && $port === null) {
            return $route->getPath();
        }

        return ($scheme === null ? '' : "{$scheme}://")
            . ($host ?? '*')
            . ($port === null ? '' : ":{$port}")
            . $route->getPath();
    }
}
