<?php

declare(strict_types=1);

namespace Touch\Console\Tests;

use Touch\Console\Tests\Fixtures\Provider\CacheProvider;

final class AboutTest extends ProjectTestCase
{
    public function test_shows_the_versions_and_the_application(): void
    {
        $this->project->bootstrap('$kernel->addProvider(new ' . CacheProvider::class . '());');

        $output = $this->about();

        $this->assertMatchesRegularExpression('~ericktucto/touch\s+v1\.\d+\.\d+~', $output);
        $this->assertMatchesRegularExpression('~ericktucto/touch-console\s+\S+~', $output);
        $this->assertStringContainsString(PHP_VERSION, $output);
        $this->assertMatchesRegularExpression('~mbstring\s+(not )?loaded~', $output);
        $this->assertStringContainsString($this->project->root, $output);
        $this->assertMatchesRegularExpression('~Environment\s+testing~', $output);
        $this->assertMatchesRegularExpression('~Compiled container\s+no~', $output);
        $this->assertStringContainsString(CacheProvider::class, $output);
        $this->assertMatchesRegularExpression('~Trusted proxies\s+none~', $output);
    }

    public function test_shows_the_trusted_proxies(): void
    {
        $this->project->write('config.yml', "env: testing\ntrusted_proxies: 10.0.0.1, 10.1.0.0/16\n");
        $this->project->bootstrap();

        $this->assertStringContainsString('10.0.0.1, 10.1.0.0/16', $this->about());
    }

    private function about(): string
    {
        $tester = $this->runConsole(['command' => 'about'], $this->project->root);
        $tester->assertCommandIsSuccessful($tester->getErrorOutput());

        return $tester->getDisplay(true);
    }
}
