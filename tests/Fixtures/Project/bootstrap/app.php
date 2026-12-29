<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use League\Route\RouteGroup;
use Touch\Application;
use Touch\Console\Tests\Fixtures\Controller\PingHandler;
use Touch\Console\Tests\Fixtures\Controller\UserController;
use Touch\Console\Tests\Fixtures\Middleware\AuditMiddleware;
use Touch\Console\Tests\Fixtures\Middleware\AuthMiddleware;
use Touch\Console\Tests\Fixtures\Middleware\LogMiddleware;
use Touch\Core\Kernel;
use Touch\Http\Response;

$app = Application::create(new Kernel(dirname(__DIR__)));

$router = $app->route();
$router->middleware(LogMiddleware::class);

$router->get('/', fn() => Response::json(['message' => 'Hello']))->setName('home');
$router->get('/users', [UserController::class, 'index'])->setName('users.index');
$router->map(['PUT', 'PATCH'], '/users/{id}', [UserController::class, 'show'])->setName('users.update');
$router->get('/string', UserController::class . '::show');
$router->get('/invokable-class', UserController::class);
$router->get('/invokable-object', new class {
    public function __invoke(): void {}
});
$router->get('/object-method', [new PingHandler(), 'handle']);
$router->get('/request-handler', new PingHandler());

$router->group('/admin', function (RouteGroup $group): void {
    $group->get('/users/{id}', [UserController::class, 'show'])
        ->setName('admin.users.show')
        ->middleware(new AuditMiddleware());
}, AuthMiddleware::class);

$router->get('/secure', PingHandler::class)->setScheme('https')->setHost('api.example.com')->setPort(8443);
$router->get('/hosted', PingHandler::class)->setHost('example.com');
$router->get('/port-only', PingHandler::class)->setPort(8080);

return $app;
