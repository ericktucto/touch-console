<?php

declare(strict_types=1);

namespace Touch\Console\Route;

use Closure;
use Psr\Http\Server\RequestHandlerInterface;
use ReflectionFunction;
use Touch\Console\Filesystem\Path;

/**
 * Names the handler of a route the way its author would look for it: a class and method, or the file of a closure.
 *
 * @internal
 */
final class HandlerName
{
    /** @param callable|array<array-key, mixed>|string $handler */
    public static function of(callable|array|string $handler, string $root): string
    {
        if (is_string($handler)) {
            return $handler;
        }
        if ($handler instanceof Closure) {
            return self::closure($handler, $root);
        }
        if (is_object($handler)) {
            return get_debug_type($handler);
        }

        [$target, $method] = $handler;
        // league/route keeps a RequestHandlerInterface object as [$handler, 'handle']
        if ($target instanceof RequestHandlerInterface && $method === 'handle') {
            return get_debug_type($target);
        }
        $class = is_object($target) ? get_debug_type($target) : $target;

        return $class . '::' . $method;
    }

    private static function closure(Closure $closure, string $root): string
    {
        $function = new ReflectionFunction($closure);
        $file = $function->getFileName();
        // A closure of a PHP function, as strlen(...), has no file
        if ($file === false) {
            return 'Closure';
        }

        return 'Closure (' . Path::relative($file, $root) . ":{$function->getStartLine()})";
    }
}
