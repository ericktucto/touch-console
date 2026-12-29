<?php

declare(strict_types=1);

namespace Touch\Console\Tests\Fixtures\Provider;

use Override;
use Touch\Core\Contracts\AbstractServiceProvider;
use Touch\Core\Contracts\CachingProvider;

/** Declares the folders it is given as its caches. */
final class CacheProvider extends AbstractServiceProvider implements CachingProvider
{
    /** @var list<string> */
    private readonly array $directories;

    public function __construct(string ...$directories)
    {
        $this->directories = array_values($directories);
    }

    #[Override]
    public function cacheDirectories(): array
    {
        return $this->directories;
    }
}
