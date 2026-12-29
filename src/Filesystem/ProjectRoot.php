<?php

declare(strict_types=1);

namespace Touch\Console\Filesystem;

/**
 * The folder of the project that runs the console, the one that holds vendor/.
 *
 * @internal
 */
final class ProjectRoot
{
    /**
     * @param string $autoload the path of Composer's autoload.php
     * @param string $script the executable as it was called
     */
    public static function find(string $autoload, string $script, string $currentDirectory): string
    {
        // PHP resolves the symbolic links of the files it loads, so with a symlinked vendor/ the autoload leads to
        // the link's target. The command that was typed still goes through the project.
        if (!Path::isAbsolute($script)) {
            $script = "{$currentDirectory}/{$script}";
        }
        $script = Path::normalize($script);
        if (str_ends_with($script, '/vendor/bin/touch-console')) {
            return dirname($script, 3);
        }

        // Another vendor-dir, or the repository of this package: Composer's path has `..`, as vendor/bin/..
        return dirname(Path::normalize($autoload), 2);
    }
}
