<?php

declare(strict_types=1);

namespace Touch\Console\Tests;

use Override;

abstract class ProjectTestCase extends ConsoleTestCase
{
    protected TemporaryProject $project;

    #[Override]
    protected function setUp(): void
    {
        $this->project = new TemporaryProject();
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->project->remove();
    }
}
