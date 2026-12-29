<?php

declare(strict_types=1);

namespace Touch\Console\Tests\Fixtures\Controller;

use LogicException;

/** Its constructor throws: listing the routes must not create it. */
final class UserController
{
    public function __construct()
    {
        throw new LogicException('The controller must not be created');
    }

    public function index(): void {}

    public function show(): void {}

    public function __invoke(): void {}
}
