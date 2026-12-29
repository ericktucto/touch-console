<?php

declare(strict_types=1);

namespace Touch\Console\Container;

use DI\CompiledContainer;
use ReflectionClass;
use Throwable;

/**
 * An old or broken compiled container keeps the application from starting, and the commands that would delete it
 * need the application to know where it is. This tells, from the error, which file to delete by hand.
 *
 * @internal
 */
final class BrokenContainerHint
{
    /** What to do, or null when the compiled container has no part in the error. */
    public static function for(Throwable $exception): ?string
    {
        for ($error = $exception; $error !== null; $error = $error->getPrevious()) {
            foreach ([['file' => $error->getFile()], ...$error->getTrace()] as $frame) {
                $file = self::compiledFile($frame['file'] ?? '', $frame['class'] ?? '');
                if ($file !== null) {
                    return "The compiled container may be old or broken. If so, delete {$file}\n"
                        . 'and run container:compile.';
                }
            }
        }
        return null;
    }

    /** The compiled file that a line of the trace points to, if it does. */
    private static function compiledFile(string $file, string $class): ?string
    {
        // PHP-DI's parent class lives in a file of the same name
        $parent = (new ReflectionClass(CompiledContainer::class))->getFileName();
        if (basename($file) === 'CompiledContainer.php' && $file !== $parent) {
            return $file;
        }
        // A compiled container with another name
        if (is_subclass_of($class, CompiledContainer::class)) {
            $path = (new ReflectionClass($class))->getFileName();
            return $path === false ? null : $path;
        }
        return null;
    }
}
