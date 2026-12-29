<?php

declare(strict_types=1);

namespace Touch\Console\Tests;

use Touch\Console\Tests\Fixtures\Provider\IntrusiveProvider;

/** Runs the executable as a project does, through the proxy of vendor/bin. */
final class ExecutableTest extends ProjectTestCase
{
    private const string ROUTE = "\$app->route()->get('/hi', fn() => null)->setName('hi');";

    public function test_lists_the_commands(): void
    {
        $this->project->bootstrap();

        [$exitCode, $output] = $this->project->run(['list']);

        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('Touch Console', $output);
        $this->assertStringContainsString('route:list', $output);
    }

    public function test_finds_the_bootstrap_of_the_project(): void
    {
        $this->project->bootstrap(after: self::ROUTE);

        [$exitCode, $output, $errors] = $this->project->run(['route:url', 'hi']);

        $this->assertSame(0, $exitCode, $errors);
        $this->assertSame("/hi\n", $output);
    }

    public function test_finds_the_project_when_vendor_is_a_symbolic_link(): void
    {
        $this->project->bootstrap(after: self::ROUTE);
        rename("{$this->project->root}/vendor", "{$this->project->base}/vendor");
        symlink("{$this->project->base}/vendor", "{$this->project->root}/vendor");

        [$exitCode, $output, $errors] = $this->project->run(['route:url', 'hi']);

        $this->assertSame(0, $exitCode, $errors);
        $this->assertSame("/hi\n", $output);
    }

    public function test_warnings_of_the_bootstrap_do_not_reach_stdout(): void
    {
        $this->project->bootstrap(after: self::ROUTE . "\ntrigger_error('Careful', E_USER_WARNING);");

        [$exitCode, $output, $errors] = $this->project->run(['route:url', 'hi'], ['-d', 'display_errors=1']);

        $this->assertSame(0, $exitCode, $errors);
        $this->assertSame("/hi\n", $output);
        $this->assertStringContainsString('Careful', $errors);
    }

    public function test_an_error_of_the_bootstrap_is_a_message_and_exit_code_1(): void
    {
        $this->project->bootstrap('no_such_function();');

        [$exitCode, $output, $errors] = $this->project->run(['route:list']);

        $this->assertSame(1, $exitCode);
        $this->assertSame('', $output);
        $this->assertStringContainsString('no_such_function', $errors);
    }

    public function test_prints_normally_when_a_provider_takes_over_errors_and_output(): void
    {
        $this->project->bootstrap('$kernel->addProvider(new ' . IntrusiveProvider::class . '());', self::ROUTE);

        foreach (['route:list', 'about', 'config:check', 'config:show', 'container:list'] as $command) {
            [$exitCode, $output, $errors] = $this->project->run([$command]);

            $this->assertSame(0, $exitCode, $command . $errors);
            $this->assertNotSame('', $output, $command);
        }
    }

    public function test_says_when_composer_was_not_installed(): void
    {
        // A copy of the executable in a folder whose vendor/ has no autoload
        $executable = (string) file_get_contents(dirname(__DIR__) . '/bin/touch-console');
        $this->project->write('copy/bin/touch-console', $executable);
        $pipes = [];
        $process = proc_open(
            [PHP_BINARY, "{$this->project->root}/copy/bin/touch-console"],
            [1 => ['pipe', 'w'], 2 => ['redirect', 1]],
            $pipes,
        );
        $output = (string) stream_get_contents($pipes[1]);

        $this->assertSame(1, proc_close($process));
        $this->assertStringContainsString('Run composer install first.', $output);
    }
}
