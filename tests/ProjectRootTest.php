<?php

declare(strict_types=1);

namespace Touch\Console\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Touch\Console\Filesystem\ProjectRoot;

final class ProjectRootTest extends TestCase
{
    #[DataProvider('projects')]
    public function test_finds_the_folder_that_holds_vendor(string $autoload, string $script, string $root): void
    {
        $this->assertSame($root, ProjectRoot::find($autoload, $script, '/srv/app'));
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function projects(): iterable
    {
        $proxy = '/srv/app/vendor/bin/../autoload.php';

        yield 'the path of the proxy' => [$proxy, '/srv/app/vendor/bin/touch-console', '/srv/app'];
        yield 'a relative command' => [$proxy, 'vendor/bin/touch-console', '/srv/app'];
        yield 'with dots' => [$proxy, './vendor/bin/../bin/touch-console', '/srv/app'];
        yield 'a symlinked vendor' => ['/opt/vendor/bin/../autoload.php', 'vendor/bin/touch-console', '/srv/app'];
        yield 'another vendor-dir' => ['/srv/app/libs/bin/../autoload.php', 'libs/bin/touch-console', '/srv/app'];
        yield 'the package itself' => ['/srv/console/vendor/autoload.php', 'bin/touch-console', '/srv/console'];
    }
}
