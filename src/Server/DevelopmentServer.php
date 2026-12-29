<?php

declare(strict_types=1);

namespace Touch\Console\Server;

/**
 * PHP's built-in web server over the public/ folder of a project.
 *
 * @internal
 */
final class DevelopmentServer
{
    private const string ROUTER = __DIR__ . '/../../resources/serve.php';

    public function __construct(
        private readonly string $root,
        private readonly string $host,
        private readonly int $port,
    ) {}

    public function address(): string
    {
        // An IPv6 address goes in brackets: [::1]:8000
        $host = str_contains($this->host, ':') && !str_starts_with($this->host, '[') ? "[{$this->host}]" : $this->host;

        return "{$host}:{$this->port}";
    }

    /** @return list<string> */
    public function command(): array
    {
        return [PHP_BINARY, '-S', $this->address(), '-t', "{$this->root}/public", self::ROUTER];
    }

    /**
     * Runs the server in the foreground, with the output of this process, until it ends.
     *
     * @return int its exit code
     */
    public function run(): int
    {
        $pipes = [];
        $process = proc_open($this->command(), [STDIN, STDOUT, STDERR], $pipes, $this->root);
        if ($process === false) {
            return 1;
        }
        $this->forwardSignals($process);

        do {
            usleep(100_000);
            $status = proc_get_status($process);
        } while ($status['running']);
        proc_close($process);

        // As a shell tells it: 128 plus the number of the signal that ended the server
        return $status['signaled'] ? 128 + $status['termsig'] : $status['exitcode'];
    }

    /**
     * Without this, stopping only this process (kill, an IDE, a supervisor) would leave the server holding the port.
     *
     * @param resource $process
     */
    private function forwardSignals($process): void
    {
        if (!function_exists('pcntl_async_signals')) {
            return;
        }
        pcntl_async_signals(true);
        foreach ([SIGINT, SIGTERM, SIGHUP] as $signal) {
            pcntl_signal($signal, fn(int $received) => proc_terminate($process, $received));
        }
    }
}
