<?php

declare(strict_types=1);

namespace Touch\Console\Filesystem;

use FilesystemIterator;
use RuntimeException;
use SplFileInfo;

/** @internal */
final class Directory
{
    /**
     * Deletes everything inside the folder, hidden files included, and keeps the folder. A symbolic link is deleted
     * as a link: what it points to is not touched.
     *
     * @throws RuntimeException if something cannot be read or deleted
     */
    public static function empty(string $path): void
    {
        /** @var SplFileInfo $item */
        foreach (new FilesystemIterator($path, FilesystemIterator::SKIP_DOTS) as $item) {
            $child = $item->getPathname();
            // isDir() is true for a link to a folder, so the link is checked first
            if (!$item->isLink() && $item->isDir()) {
                self::empty($child);
                $deleted = @rmdir($child);
            } else {
                $deleted = @unlink($child);
            }
            if (!$deleted) {
                throw new RuntimeException("Cannot delete {$child}");
            }
        }
    }
}
