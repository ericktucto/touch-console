<?php

declare(strict_types=1);

namespace Touch\Console\Tests;

use PHPUnit\Framework\Attributes\DataProvider;

/** The compiled container is tested with real processes: PHP cannot load its class twice. */
final class ContainerTest extends ProjectTestCase
{
    private const string COMPILE = "\$kernel->getBuilder()->enableCompilation(dirname(__DIR__) . '/var/cache/di');";
    private const string FILE = '/var/cache/di/CompiledContainer.php';

    public function test_compiles_the_container_again(): void
    {
        $this->project->bootstrap(self::COMPILE);
        $this->project->write(self::FILE, "<?php class CompiledContainer extends DI\\CompiledContainer {}\n// old\n");

        [$exitCode, $output, $errors] = $this->project->run(['container:compile']);

        $this->assertSame(0, $exitCode, $errors);
        $this->assertSame("Compiled var/cache/di/CompiledContainer.php\n", $output);
        $this->assertStringNotContainsString('// old', (string) file_get_contents($this->project->root . self::FILE));
    }

    public function test_fails_when_the_other_process_does_not_compile(): void
    {
        $this->project->bootstrap(
            "if (basename(\$_SERVER['SCRIPT_FILENAME']) !== 'app.php') {\n    " . self::COMPILE . "\n}",
        );

        [$exitCode, , $errors] = $this->project->run(['container:compile']);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('The container was not compiled', $errors);
    }

    #[DataProvider('brokenContainers')]
    public function test_tells_which_file_to_delete_when_the_compiled_container_is_broken(string $compiled): void
    {
        $this->project->bootstrap(self::COMPILE);
        $this->project->write(self::FILE, $compiled);

        [$exitCode, , $errors] = $this->project->run(['config:check']);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('The container broke', $errors);
        $this->assertStringContainsString('run container:compile', $errors);
        // Without the line breaks of the error box, which may cut the path
        $this->assertStringContainsString(
            $this->project->root . self::FILE,
            (string) preg_replace('/\s*\n\s*/', '', $errors),
        );
    }

    /** @return iterable<string, array{string}> */
    public static function brokenContainers(): iterable
    {
        yield 'it fails as it is loaded' => ['<?php throw new RuntimeException("The container broke");'];
        yield 'it fails as an entry is made' => [<<<'PHP'
            <?php

            class CompiledContainer extends DI\CompiledContainer
            {
                protected const METHOD_MAPPING = [Touch\Http\Router::class => 'router'];

                protected function router(): never
                {
                    throw new RuntimeException('The container broke');
                }
            }
            PHP];
    }

    public function test_gives_no_hint_for_other_errors(): void
    {
        $this->project->bootstrap(self::COMPILE . "\nthrow new RuntimeException('My own error');");

        [$exitCode, , $errors] = $this->project->run(['route:list']);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('My own error', $errors);
        $this->assertStringNotContainsString('container:compile', $errors);
    }

    public function test_tells_how_to_enable_the_compilation(): void
    {
        $this->project->bootstrap();

        $tester = $this->runConsole(['command' => 'container:compile'], $this->project->root);

        $this->assertSame(1, $tester->getStatusCode());
        $this->assertStringContainsString('->enableCompilation(', $tester->getErrorOutput());
    }

    public function test_cache_clear_deletes_the_compiled_file(): void
    {
        $this->project->bootstrap(self::COMPILE);

        [$exitCode, $output, $errors] = $this->project->run(['cache:clear']);

        $this->assertSame(0, $exitCode, $errors);
        $this->assertSame("Deleted var/cache/di/CompiledContainer.php\n", $output);
        $this->assertFileDoesNotExist($this->project->root . self::FILE);
    }

    public function test_about_shows_the_compiled_file(): void
    {
        $this->project->bootstrap(self::COMPILE);

        [$exitCode, $output, $errors] = $this->project->run(['about']);

        $this->assertSame(0, $exitCode, $errors);
        $this->assertStringContainsString('yes (var/cache/di/CompiledContainer.php)', $output);
    }

    public function test_lists_the_entries_one_per_line(): void
    {
        $this->project->bootstrap(after: "\$app->getContainer()->set('App.Mailer', 1);");

        $tester = $this->runConsole(['command' => 'container:list'], $this->project->root);
        $names = explode("\n", trim($tester->getDisplay(true)));

        $tester->assertCommandIsSuccessful();
        $this->assertContains('config', $names);
        $this->assertContains('Touch\\Http\\Router', $names);
        $sorted = $names;
        sort($sorted);
        $this->assertSame($sorted, $names);
    }

    public function test_filters_the_entries_in_any_case(): void
    {
        $this->project->bootstrap(after: "\$app->getContainer()->set('App.Mailer', 1);");

        $tester = $this->runConsole(['command' => 'container:list', 'filter' => 'mailer'], $this->project->root);

        $this->assertSame("App.Mailer\n", $tester->getDisplay(true));
    }

    public function test_says_on_stderr_when_no_entry_matches(): void
    {
        $this->project->bootstrap();

        $tester = $this->runConsole(['command' => 'container:list', 'filter' => 'nothing'], $this->project->root);

        $tester->assertCommandIsSuccessful();
        $this->assertSame('', $tester->getDisplay());
        $this->assertStringContainsString('No entries found.', $tester->getErrorOutput());
    }
}
