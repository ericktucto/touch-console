<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

return Touch\Application::create(new Touch\Core\Kernel(dirname(__DIR__)));
