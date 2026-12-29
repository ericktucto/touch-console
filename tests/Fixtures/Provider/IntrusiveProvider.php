<?php

declare(strict_types=1);

namespace Touch\Console\Tests\Fixtures\Provider;

use ErrorException;
use Override;
use Psr\Container\ContainerInterface;
use Touch\Core\Contracts\AbstractServiceProvider;

/** Does what a debugger does on boot, as Whoops in debug: it takes over errors and buffers the output. */
final class IntrusiveProvider extends AbstractServiceProvider
{
    #[Override]
    public function boot(ContainerInterface $container): void
    {
        set_error_handler(function (int $level, string $message, string $file, int $line): bool {
            if ((error_reporting() & $level) === 0) {
                return false;
            }
            throw new ErrorException($message, 0, $level, $file, $line);
        });
        set_exception_handler(fn() => print 'the handler of the provider');
        ob_start();
    }
}
