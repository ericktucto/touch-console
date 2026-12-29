<?php

declare(strict_types=1);

namespace Touch\Console\Filesystem;

/**
 * Operations on paths as text: nothing here reads the disk, so symbolic links are not followed.
 *
 * @internal
 */
final class Path
{
    public static function isAbsolute(string $path): bool
    {
        return preg_match('~^([a-zA-Z]:)?[/\\\\]~', $path) === 1;
    }

    /** Removes the `.` and `..` of an absolute path. */
    public static function normalize(string $path): string
    {
        $parts = [];
        foreach (explode('/', str_replace(DIRECTORY_SEPARATOR, '/', $path)) as $part) {
            if ($part === '..') {
                array_pop($parts);
            } elseif ($part !== '' && $part !== '.') {
                $parts[] = $part;
            }
        }
        // A Windows drive is the first part and takes no slash before it
        $prefix = preg_match('/^[a-zA-Z]:$/', $parts[0] ?? '') === 1 ? '' : '/';

        return $prefix . implode('/', $parts);
    }

    /** The path from the root, to show it; a path outside the root stays as it is. */
    public static function relative(string $path, string $root): string
    {
        // PHP gives the files it loads by their real path, and the root may be written through a symbolic link
        $real = realpath($root);
        foreach ($real === false ? [$root] : [$root, $real] as $folder) {
            if (str_starts_with($path, $folder . DIRECTORY_SEPARATOR)) {
                return substr($path, strlen($folder) + 1);
            }
        }
        return $path;
    }
}
