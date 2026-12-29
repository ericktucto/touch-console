<?php

declare(strict_types=1);

namespace Touch\Console;

use Throwable;
use Touch\Application;
use Touch\Console\Container\BrokenContainerHint;

/**
 * Gives the commands the application of the project, the one bootstrap/app.php returns. Nothing is loaded until a
 * command asks for it, so the commands that do not need the application work without it.
 *
 * @internal
 */
final class ApplicationLoader
{
    private const string HOW_TO_CREATE = <<<'TEXT'
        Create the application in bootstrap/app.php, which returns it:

        <?php
        require_once dirname(__DIR__) . '/vendor/autoload.php';

        $app = Touch\Application::create(new Touch\Core\Kernel(dirname(__DIR__)));
        $app->route()->get('/', fn() => Touch\Http\Response::json(['message' => 'Hello']));

        return $app;

        And run it from public/index.php:

        <?php (require dirname(__DIR__) . '/bootstrap/app.php')->run();
        TEXT;

    private ?Application $application = null;

    public function __construct(public readonly string $root) {}

    /** @throws \RuntimeException if bootstrap/app.php is missing or does not return an Application */
    public function load(): Application
    {
        return $this->application ??= $this->requireBootstrap();
    }

    private function requireBootstrap(): Application
    {
        $file = "{$this->root}/bootstrap/app.php";
        if (!is_file($file)) {
            throw $this->error("{$file} does not exist.");
        }

        try {
            // A static closure, so that the file sees neither $this nor the variables of this method
            $application = (static fn(string $bootstrap): mixed => require $bootstrap)($file);
        } catch (Throwable $exception) {
            $hint = BrokenContainerHint::for($exception);
            if ($hint === null) {
                throw $exception;
            }
            $message = $exception::class . ": {$exception->getMessage()}\n\n{$hint}";
            throw new \RuntimeException($message, previous: $exception);
        }

        if (!$application instanceof Application) {
            throw $this->error("{$file} does not return a " . Application::class . '.');
        }
        return $application;
    }

    private function error(string $problem): \RuntimeException
    {
        return new \RuntimeException($problem . "\n\n" . self::HOW_TO_CREATE);
    }
}
