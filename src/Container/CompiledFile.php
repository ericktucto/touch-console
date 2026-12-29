<?php

declare(strict_types=1);

namespace Touch\Console\Container;

use DI\Container;
use ReflectionClass;
use Touch\Application;

/** @internal */
final class CompiledFile
{
    /** The file of the compiled container of the application, or null when it does not compile it. */
    public static function of(Application $application): ?string
    {
        $container = $application->getContainer();
        if ($container::class === Container::class) {
            return null;
        }
        $file = (new ReflectionClass($container))->getFileName();
        return $file === false ? null : $file;
    }
}
