<?php

declare(strict_types=1);

namespace Touch\Console\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Touch\Console\ApplicationLoader;

final class ApplicationLoaderTest extends ConsoleTestCase
{
    public function test_loads_the_application_only_once(): void
    {
        $loader = new ApplicationLoader(self::PROJECT);

        $this->assertSame($loader->load(), $loader->load());
    }

    public function test_explains_how_to_create_a_missing_bootstrap(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches(
            '~bootstrap/app\.php does not exist\..*return \$app;.*public/index\.php.*->run\(\);~s',
        );

        (new ApplicationLoader(__DIR__))->load();
    }

    public function test_explains_that_the_bootstrap_must_return_the_application(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('~does not return a Touch\\\\Application\..*return \$app;~s');

        (new ApplicationLoader(__DIR__ . '/Fixtures/NotAnApplication'))->load();
    }

    public function test_a_command_shows_the_error_and_fails(): void
    {
        $tester = $this->runConsole(['command' => 'route:list'], __DIR__);

        $this->assertSame(1, $tester->getStatusCode());
        $this->assertStringContainsString('does not exist', $tester->getErrorOutput());
    }

    /** @return iterable<string, array{string}> */
    public static function failures(): iterable
    {
        yield 'an Error' => ['throw new Error("The bootstrap broke");'];
        yield 'an Exception' => ['throw new Exception("The bootstrap broke");'];
        yield 'an exception with a code' => ['throw new ErrorException("The bootstrap broke", E_USER_WARNING);'];
    }

    #[DataProvider('failures')]
    public function test_a_failing_bootstrap_is_a_message_and_exit_code_1(string $code): void
    {
        $project = new TemporaryProject();
        $project->write('bootstrap/app.php', "<?php\n\n{$code}\n");

        try {
            $tester = $this->runConsole(['command' => 'route:list'], $project->root);
        } finally {
            $project->remove();
        }

        $this->assertSame(1, $tester->getStatusCode());
        $this->assertStringContainsString('The bootstrap broke', $tester->getErrorOutput());
    }

    public function test_listing_the_commands_does_not_load_the_application(): void
    {
        $tester = $this->runConsole(['command' => 'list'], __DIR__);

        $tester->assertCommandIsSuccessful();
        $this->assertStringContainsString('Touch Console', $tester->getDisplay());
        $this->assertStringContainsString('route:url', $tester->getDisplay());
    }
}
