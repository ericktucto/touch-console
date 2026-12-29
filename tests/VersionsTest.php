<?php

declare(strict_types=1);

namespace Touch\Console\Tests;

use Touch\Console\Versions;

final class VersionsTest extends ConsoleTestCase
{
    public function test_shows_dev_when_there_is_no_version(): void
    {
        $this->assertSame('dev', Versions::label(null));
        $this->assertSame('dev', Versions::label('1.0.0+no-version-set'));
        $this->assertSame('v0.1.0', Versions::label('v0.1.0'));
        $this->assertSame('dev', Versions::of('ericktucto/not-installed'));
    }

    public function test_the_console_tells_its_version(): void
    {
        $tester = $this->runConsole(['--version' => true]);

        $this->assertSame(
            'Touch Console ' . Versions::of('ericktucto/touch-console') . "\n",
            $tester->getDisplay(true),
        );
    }
}
