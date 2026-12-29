<?php

declare(strict_types=1);

namespace Touch\Console\Tests;

/** Every folder given to the command here is inside the temporary project's own base folder. */
final class CacheClearTest extends ProjectTestCase
{
    public function test_empties_the_folders_of_the_providers_and_keeps_them(): void
    {
        $this->project->write('var/cache/my views/nested/deep/a.php', 'a');
        $this->project->write('var/cache/my views/.hidden', 'b');
        $this->project->write('var/sessions/keep', 'session');
        $this->provider("\$root . '/var/cache/my views'", "\$root . '/var/cache/missing'");

        $tester = $this->runConsole(['command' => 'cache:clear'], $this->project->root);

        $tester->assertCommandIsSuccessful($tester->getErrorOutput());
        $this->assertSame("Emptied var/cache/my views\n", $tester->getDisplay(true));
        $this->assertSame(['.', '..'], scandir("{$this->project->root}/var/cache/my views"));
        $this->assertFileExists("{$this->project->root}/var/sessions/keep");
    }

    public function test_does_not_follow_symbolic_links(): void
    {
        $this->project->write('../outside/precious.txt', 'keep me');
        $this->project->write('var/cache/a', 'a');
        symlink("{$this->project->base}/outside", "{$this->project->root}/var/cache/link");
        $this->provider("\$root . '/var/cache'");

        $tester = $this->runConsole(['command' => 'cache:clear'], $this->project->root);

        $tester->assertCommandIsSuccessful($tester->getErrorOutput());
        $this->assertSame(['.', '..'], scandir("{$this->project->root}/var/cache"));
        $this->assertFileExists("{$this->project->base}/outside/precious.txt");
    }

    public function test_refuses_folders_that_are_not_safe_and_empties_the_others(): void
    {
        $this->project->write('../outside/precious.txt', 'keep me');
        $this->project->write('var/cache/a', 'a');
        symlink("{$this->project->base}/outside", "{$this->project->root}/linked");
        $this->provider(
            "'no-such-folder/cache'",
            '$root',
            "\$root . '/../outside'",
            "\$root . '/linked'",
            "\$root . '/var/cache'",
        );

        $tester = $this->runConsole(['command' => 'cache:clear'], $this->project->root);
        $errors = $tester->getErrorOutput();

        $this->assertSame(1, $tester->getStatusCode());
        $this->assertStringContainsString('no-such-folder/cache: it is not an absolute path', $errors);
        $this->assertStringContainsString('it is the root of the project', $errors);
        $this->assertStringContainsString('outside: it is outside the project', $errors);
        $this->assertStringContainsString('linked: it is a symbolic link', $errors);
        $this->assertSame("Emptied var/cache\n", $tester->getDisplay(true));
        $this->assertFileExists("{$this->project->base}/outside/precious.txt");
        $this->assertFileExists("{$this->project->root}/config.yml");
    }

    public function test_refuses_links_files_and_the_folders_of_the_code(): void
    {
        foreach (['bootstrap', 'public', 'src', 'vendor', 'var/cache', 'var/other'] as $folder) {
            $this->project->write("{$folder}/keep", 'keep me');
        }
        symlink("{$this->project->root}/var/other", "{$this->project->root}/var/link");
        $this->provider(
            "\$root . '/bootstrap'",
            "\$root . '/public/'",
            "\$root . '/src'",
            "\$root . '/var/../vendor'",
            "\$root . '/var/link/'",
            "\$root . '/var/cache/keep'",
        );

        $tester = $this->runConsole(['command' => 'cache:clear'], $this->project->root);
        $errors = $tester->getErrorOutput();

        $this->assertSame(1, $tester->getStatusCode());
        foreach (['bootstrap', 'public', 'src', 'vendor'] as $folder) {
            $this->assertStringContainsString("{$folder}: it is the {$folder} folder of the project", $errors);
            $this->assertFileExists("{$this->project->root}/{$folder}/keep");
        }
        $this->assertStringContainsString('var/link: it is a symbolic link', $errors);
        $this->assertStringContainsString('var/cache/keep: it is not a folder', $errors);
        $this->assertFileExists("{$this->project->root}/var/other/keep");
        $this->assertFileExists("{$this->project->root}/var/cache/keep");
        $this->assertSame('', $tester->getDisplay());
    }

    public function test_shows_each_folder_once_and_normalized(): void
    {
        $this->project->write('var/cache/t2/a', 'a');
        $this->provider("\$root . '/var/cache/../cache/t2'", "\$root . '/var/cache/t2/'");

        $tester = $this->runConsole(['command' => 'cache:clear'], $this->project->root);

        $tester->assertCommandIsSuccessful($tester->getErrorOutput());
        $this->assertSame("Emptied var/cache/t2\n", $tester->getDisplay(true));
    }

    public function test_says_when_there_is_nothing_to_clear(): void
    {
        $this->project->bootstrap();

        $tester = $this->runConsole(['command' => 'cache:clear'], $this->project->root);

        $tester->assertCommandIsSuccessful();
        $this->assertSame("Nothing to clear.\n", $tester->getDisplay(true));
    }

    /** @param string ...$directories PHP expressions, where $root is the project */
    private function provider(string ...$directories): void
    {
        $list = implode(', ', $directories);
        $this->project->bootstrap(<<<PHP
            \$root = dirname(__DIR__);
            \$kernel->addProvider(new Touch\\Console\\Tests\\Fixtures\\Provider\\CacheProvider({$list}));
            PHP);
    }
}
