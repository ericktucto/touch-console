<?php

declare(strict_types=1);

namespace Touch\Console\Filesystem;

/**
 * Says whether cache:clear may empty a folder. It only decides: nothing is deleted here.
 *
 * @internal
 */
final class CacheFolder
{
    /** The folders of the project that hold its code: emptying one is surely a mistake of a provider. */
    private const array CODE_FOLDERS = ['bootstrap', 'public', 'src', 'vendor'];

    /**
     * Why the folder must not be emptied, or null when it can be.
     *
     * @param string|false $real realpath() of the folder, the same the caller empties; false when it is not there
     */
    public static function refusal(string $folder, string|false $real, string $root): ?string
    {
        // A relative folder would be read against the current directory, which is not the one of the web server
        if (!Path::isAbsolute($folder)) {
            return 'it is not an absolute path';
        }
        // Normalized: with a trailing slash, is_link() looks at the target
        if (is_link(Path::normalize($folder))) {
            return 'it is a symbolic link';
        }
        if (!file_exists($folder)) {
            return null;
        }
        if (!is_dir($folder)) {
            return 'it is not a folder';
        }

        // Real paths, so that neither ".." nor a symbolic link on the way gets out of the project
        $project = realpath($root);
        if ($real === false || $project === false) {
            return 'its real path cannot be known';
        }
        if ($real === $project || $real === dirname($real)) {
            return 'it is the root of the project or of the disk';
        }
        if (!str_starts_with($real, $project . DIRECTORY_SEPARATOR)) {
            return 'it is outside the project';
        }
        foreach (self::CODE_FOLDERS as $code) {
            if ($real === realpath($project . DIRECTORY_SEPARATOR . $code)) {
                return "it is the {$code} folder of the project";
            }
        }
        return null;
    }
}
