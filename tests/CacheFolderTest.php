<?php

declare(strict_types=1);

namespace Touch\Console\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Touch\Console\Filesystem\CacheFolder;

/** The dangerous folders are checked here, where nothing can be deleted. */
final class CacheFolderTest extends TestCase
{
    #[DataProvider('folders')]
    public function test_tells_why_a_folder_must_not_be_emptied(string $folder, ?string $reason): void
    {
        $this->assertSame($reason, CacheFolder::refusal($folder, realpath($folder), __DIR__));
    }

    /** @return iterable<string, array{string, ?string}> */
    public static function folders(): iterable
    {
        $rootReason = 'it is the root of the project or of the disk';

        yield 'relative' => ['Fixtures', 'it is not an absolute path'];
        yield 'the project' => [__DIR__, $rootReason];
        yield 'the project through ..' => [__DIR__ . '/Fixtures/..', $rootReason];
        yield 'the disk' => ['/', $rootReason];
        yield 'above the project' => [dirname(__DIR__), 'it is outside the project'];
        yield 'a sibling' => [dirname(__DIR__) . '/src', 'it is outside the project'];
        yield 'a file' => [__FILE__, 'it is not a folder'];
        yield 'inside' => [__DIR__ . '/Fixtures', null];
        yield 'missing' => [__DIR__ . '/missing', null];
    }

    public function test_refuses_when_the_project_cannot_be_resolved(): void
    {
        $this->assertSame(
            'its real path cannot be known',
            CacheFolder::refusal(__DIR__, __DIR__, __DIR__ . '/missing'),
        );
    }

    #[DataProvider('codeFolders')]
    public function test_refuses_the_folders_of_the_code(string $name): void
    {
        $folder = __DIR__ . "/Fixtures/Project/{$name}";

        $this->assertSame(
            "it is the {$name} folder of the project",
            CacheFolder::refusal($folder, realpath($folder), __DIR__ . '/Fixtures/Project'),
        );
    }

    /** @return iterable<string, array{string}> */
    public static function codeFolders(): iterable
    {
        // The ones the fixture project has; src is checked by the test of the command
        yield 'bootstrap' => ['bootstrap'];
        yield 'public' => ['public'];
        yield 'vendor' => ['vendor'];
    }
}
