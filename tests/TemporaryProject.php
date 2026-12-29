<?php

declare(strict_types=1);

namespace Touch\Console\Tests;

use Touch\Console\Filesystem\Directory;

/**
 * A project made in the temporary folder, for the tests that write: the compiled container, caches and configs.
 * $root is the project; $base, above it, holds what has to be outside of it. remove() deletes both.
 */
final class TemporaryProject
{
    public readonly string $base;
    public readonly string $root;

    public function __construct()
    {
        $this->base = (string) realpath(sys_get_temp_dir()) . '/touch-console-' . bin2hex(random_bytes(6));
        $this->root = "{$this->base}/project";

        $autoload = var_export(dirname(__DIR__) . '/vendor/autoload.php', true);
        $this->write('vendor/autoload.php', "<?php\n\nreturn require {$autoload};\n");
        // What Composer's proxy does, for this project
        $executable = var_export(dirname(__DIR__) . '/bin/touch-console', true);
        $this->write('vendor/bin/touch-console', <<<PHP
            <?php

            \$GLOBALS['_composer_autoload_path'] = __DIR__ . '/..' . '/autoload.php';

            return include {$executable};

            PHP);
        $this->write('config.yml', "env: testing\n");
    }

    /** A bootstrap/app.php with a kernel: $before runs before Application::create() and $after once created. */
    public function bootstrap(string $before = '', string $after = ''): void
    {
        $this->write('bootstrap/app.php', <<<PHP
            <?php

            require_once dirname(__DIR__) . '/vendor/autoload.php';

            \$kernel = new Touch\\Core\\Kernel(dirname(__DIR__));
            {$before}
            \$app = Touch\\Application::create(\$kernel);
            {$after}

            return \$app;

            PHP);
    }

    public function write(string $path, string $contents): void
    {
        $file = "{$this->root}/{$path}";
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), recursive: true);
        }
        file_put_contents($file, $contents);
    }

    /**
     * Runs the console of the project as a real process.
     *
     * @param list<string> $arguments
     * @param list<string> $phpOptions
     * @return array{int, string, string} exit code, stdout and stderr
     */
    public function run(array $arguments, array $phpOptions = []): array
    {
        $errors = "{$this->base}/stderr.txt";
        $pipes = [];
        $process = proc_open(
            [PHP_BINARY, ...$phpOptions, "{$this->root}/vendor/bin/touch-console", ...$arguments],
            [1 => ['pipe', 'w'], 2 => ['file', $errors, 'w']],
            $pipes,
            $this->base,
        );
        $output = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);

        return [proc_close($process), $output, (string) file_get_contents($errors)];
    }

    public function remove(): void
    {
        // $base is the folder the constructor made, with a random name
        Directory::empty($this->base);
        rmdir($this->base);
    }
}
