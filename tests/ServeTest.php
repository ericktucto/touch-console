<?php

declare(strict_types=1);

namespace Touch\Console\Tests;

use Touch\Console\Server\DevelopmentServer;

final class ServeTest extends ConsoleTestCase
{
    public function test_builds_the_command_of_the_web_server(): void
    {
        $command = (new DevelopmentServer('/srv/app', '127.0.0.1', 8000))->command();

        $this->assertSame([PHP_BINARY, '-S', '127.0.0.1:8000', '-t', '/srv/app/public'], array_slice($command, 0, 5));
        $this->assertSame(dirname(__DIR__) . '/resources/serve.php', realpath($command[5]));
    }

    public function test_puts_an_ipv6_address_in_brackets(): void
    {
        $this->assertSame('[::1]:8000', (new DevelopmentServer('/srv/app', '::1', 8000))->address());
        $this->assertSame('[::1]:8000', (new DevelopmentServer('/srv/app', '[::1]', 8000))->address());
    }

    public function test_rejects_a_port_that_is_not_a_number(): void
    {
        foreach (['abc', '0', '70000'] as $port) {
            $tester = $this->runConsole(['command' => 'serve', '--port' => $port]);

            $this->assertSame(1, $tester->getStatusCode());
            $this->assertStringContainsString('The port must be a number', $tester->getErrorOutput());
        }
    }

    public function test_needs_public_index(): void
    {
        $tester = $this->runConsole(['command' => 'serve'], __DIR__);

        $this->assertSame(1, $tester->getStatusCode());
        $this->assertStringContainsString('public/index.php does not exist', $tester->getErrorOutput());
    }

    public function test_serves_the_application_and_the_files_of_public(): void
    {
        // Without it, stopping the console would leave the web server running
        if (!function_exists('pcntl_async_signals')) {
            $this->markTestSkipped('It needs the pcntl extension');
        }
        $port = $this->freePort();
        $log = (string) tempnam(sys_get_temp_dir(), 'serve');
        $pipes = [];
        $server = proc_open(
            [PHP_BINARY, self::PROJECT . '/vendor/bin/touch-console', 'serve', "--port={$port}"],
            [1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']],
            $pipes,
        );
        try {
            $this->waitFor($port);

            $this->assertStringContainsString('{"message":"Hello"}', $this->get($port, '/'));
            $this->assertStringContainsString('{"message":"pong"}', $this->get($port, '/request-handler?a=1'));
            $this->assertStringContainsString('User-agent: *', $this->get($port, '/robots.txt'));
            foreach (['/../config.yml', '/%2e%2e/config.yml', '/..%2fconfig.yml'] as $path) {
                $this->assertStringNotContainsString('env: testing', $this->get($port, $path), $path);
            }
            $this->assertStringContainsString('for development only', (string) file_get_contents($log));
        } finally {
            proc_terminate($server);
            proc_close($server);
            unlink($log);
        }

        // Stopping the console stops the web server too
        $this->assertFalse(@fsockopen('127.0.0.1', $port), 'The web server is still running');
    }

    private function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $address = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr($address, strrpos($address, ':') + 1);
    }

    private function waitFor(int $port): void
    {
        for ($attempt = 0; $attempt < 100; $attempt++) {
            $connection = @fsockopen('127.0.0.1', $port);
            if ($connection !== false) {
                fclose($connection);
                return;
            }
            usleep(50_000);
        }
        $this->fail('The server did not start');
    }

    /** Sends the path as it is written: an HTTP client would resolve its "..". */
    private function get(int $port, string $path): string
    {
        $connection = fsockopen('127.0.0.1', $port, timeout: 5);
        stream_set_timeout($connection, 5);
        fwrite($connection, "GET {$path} HTTP/1.1\r\nHost: localhost\r\nConnection: close\r\n\r\n");
        $response = (string) stream_get_contents($connection);
        fclose($connection);

        return $response;
    }
}
