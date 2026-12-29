<?php

declare(strict_types=1);

namespace Touch\Console\Tests;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\ApplicationTester;
use Touch\Console\ApplicationLoader;
use Touch\Console\Console;

abstract class ConsoleTestCase extends TestCase
{
    protected const string PROJECT = __DIR__ . '/Fixtures/Project';

    /** @param array<string, mixed> $input */
    protected function runConsole(array $input, string $root = self::PROJECT): ApplicationTester
    {
        $console = new Console(new ApplicationLoader($root));
        $console->setAutoExit(false);

        $tester = new ApplicationTester($console);
        // A wide terminal, so that no cell of a table is wrapped
        $columns = getenv('COLUMNS');
        putenv('COLUMNS=400');
        try {
            $tester->run($input, ['capture_stderr_separately' => true]);
        } finally {
            putenv($columns === false ? 'COLUMNS' : "COLUMNS={$columns}");
        }
        return $tester;
    }
}
