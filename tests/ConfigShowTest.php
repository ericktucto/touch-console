<?php

declare(strict_types=1);

namespace Touch\Console\Tests;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Yaml\Yaml;
use Touch\Console\Config\SecretHider;

final class ConfigShowTest extends ProjectTestCase
{
    private const string CONFIG = <<<'YAML'
        env: ${TC_ENV:-testing}
        name: ${TC_NAME}
        app_key: abc123
        redis: redis://ana:hunter2@cache.example.com:6379
        services:
          api_tokens: [first-secret, second-secret]
          mailer:
            user: ana
            Password: hunter2
            client_secret: hunter2
            dsn: smtp://example.com
            credentials: { user: ana }
        YAML;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        putenv('TC_NAME=Ana\'s shop');
        $this->project->write('config.yml', self::CONFIG);
        $this->project->bootstrap();
    }

    #[Override]
    protected function tearDown(): void
    {
        putenv('TC_NAME');
        parent::tearDown();
    }

    public function test_prints_the_config_with_the_variables_and_without_secrets(): void
    {
        $output = $this->show();
        $config = Yaml::parse($output);

        $this->assertSame('testing', $config['env']);
        $this->assertSame("Ana's shop", $config['name']);
        $this->assertSame('********', $config['app_key']);
        $this->assertSame('redis://ana:********@cache.example.com:6379', $config['redis']);
        $this->assertSame('********', $config['services']['api_tokens']);
        $this->assertSame('ana', $config['services']['mailer']['user']);
        $this->assertSame('********', $config['services']['mailer']['credentials']);
        foreach (['hunter2', 'abc123', 'first-secret', 'smtp://'] as $secret) {
            $this->assertStringNotContainsString($secret, $output);
        }
    }

    #[DataProvider('keys')]
    public function test_prints_only_a_key(string $key, string $expected): void
    {
        $this->assertSame($expected, $this->show($key));
    }

    /** @return iterable<string, array{string, string}> */
    public static function keys(): iterable
    {
        yield 'a value' => ['services.mailer.user', "ana\n"];
        yield 'a secret' => ['services.mailer.Password', "'********'\n"];
        yield 'under a secret' => ['services.mailer.credentials.user', "'********'\n"];
    }

    public function test_prints_a_subtree(): void
    {
        $mailer = Yaml::parse($this->show('services.mailer'));

        $this->assertSame('********', $mailer['client_secret']);
        $this->assertSame('ana', $mailer['user']);
    }

    public function test_fails_with_an_unknown_key(): void
    {
        $tester = $this->runConsole(['command' => 'config:show', 'key' => 'services.nothing'], $this->project->root);

        $this->assertSame(1, $tester->getStatusCode());
        $this->assertSame('', $tester->getDisplay());
        $this->assertStringContainsString('no key "services.nothing"', $tester->getErrorOutput());
    }

    private function show(?string $key = null): string
    {
        $tester = $this->runConsole(['command' => 'config:show', 'key' => $key], $this->project->root);
        $tester->assertCommandIsSuccessful($tester->getErrorOutput());

        return $tester->getDisplay(true);
    }

    #[DataProvider('urls')]
    public function test_hides_the_password_of_a_url(string $url, string $shown): void
    {
        $this->assertSame($shown, SecretHider::hide($url, 'url'));
    }

    /** @return iterable<string, array{string, string}> */
    public static function urls(): iterable
    {
        yield 'with a slash' => ['redis://ana:pa/ss@host:6379/0', 'redis://ana:********@host:6379/0'];
        yield 'with an @' => ['mysql://ana:p@ss@host/db', 'mysql://ana:********@host/db'];
        yield 'without user' => ['redis://:secret@host', 'redis://:********@host'];
        yield 'without password' => ['redis://host:6379/0', 'redis://host:6379/0'];
        yield 'with a user alone' => ['ftp://ana@example.com/a', 'ftp://ana@example.com/a'];
        yield 'followed by text' => [
            'redis://ana:pa/ss@host then ana@example.com',
            'redis://ana:********@host then ana@example.com',
        ];
    }
}
