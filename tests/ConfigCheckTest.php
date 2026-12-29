<?php

declare(strict_types=1);

namespace Touch\Console\Tests;

use PHPUnit\Framework\Attributes\DataProvider;

final class ConfigCheckTest extends ProjectTestCase
{
    public function test_says_ok(): void
    {
        $this->project->bootstrap(after: "\$app->route()->get('/', fn() => null);");

        $tester = $this->runConsole(['command' => 'config:check'], $this->project->root);

        $tester->assertCommandIsSuccessful($tester->getErrorOutput());
        $this->assertSame("OK: env testing, 1 route, 0 providers.\n", $tester->getDisplay(true));
    }

    #[DataProvider('failures')]
    public function test_tells_what_fails(string $config, string $before, string $after, string $message): void
    {
        $this->project->write('config.yml', $config);
        $this->project->bootstrap($before, $after);

        $tester = $this->runConsole(['command' => 'config:check'], $this->project->root);

        $this->assertSame(1, $tester->getStatusCode());
        $this->assertSame('', $tester->getDisplay());
        $this->assertStringContainsString($message, $tester->getErrorOutput());
    }

    /** @return iterable<string, array{string, string, string, string}> */
    public static function failures(): iterable
    {
        $provider = <<<'PHP'
            $kernel->addProvider(new class extends Touch\Core\Contracts\AbstractServiceProvider {
                public function boot(Psr\Container\ContainerInterface $container): void
                {
                    throw new RuntimeException('The provider broke');
                }
            });
            PHP;
        $group = "\$app->route()->group('/a', fn() => throw new LogicException('The group broke'));";

        yield 'missing variable' => ["env: \${TC_MISSING}\n", '', '', 'TC_MISSING'];
        yield 'bad YAML' => ["env: [testing\n", '', '', 'ParseException'];
        yield 'a provider' => ["env: testing\n", $provider, '', 'RuntimeException: The provider broke'];
        yield 'a route group' => ["env: testing\n", '', $group, 'LogicException: The group broke'];
    }
}
