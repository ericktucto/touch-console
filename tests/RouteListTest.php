<?php

declare(strict_types=1);

namespace Touch\Console\Tests;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionFunction;
use Touch\Console\ApplicationLoader;
use Touch\Console\Tests\Fixtures\Controller\PingHandler;
use Touch\Console\Tests\Fixtures\Controller\UserController;
use Touch\Console\Tests\Fixtures\Middleware\AuditMiddleware;
use Touch\Console\Tests\Fixtures\Middleware\AuthMiddleware;
use Touch\Console\Tests\Fixtures\Middleware\LogMiddleware;

final class RouteListTest extends ConsoleTestCase
{
    public function test_shows_a_table_with_the_global_middleware_above(): void
    {
        $tester = $this->runConsole(['command' => 'route:list']);
        $output = $tester->getDisplay();

        $tester->assertCommandIsSuccessful();
        $this->assertStringStartsWith('Global middleware: ' . LogMiddleware::class, $output);
        $this->assertMatchesRegularExpression('/Method\s+Path\s+Name\s+Handler\s+Middleware/', $output);
        $this->assertStringContainsString('PUT|PATCH', $output);
        $this->assertStringContainsString(UserController::class . '::index', $output);
        $this->assertStringContainsString(AuthMiddleware::class . ', ' . AuditMiddleware::class, $output);
    }

    public function test_lists_the_routes_outside_groups_first_without_automatic_options(): void
    {
        $paths = array_column($this->json(), 'path');

        $this->assertSame([
            '/',
            '/users',
            '/users/{id}',
            '/string',
            '/invokable-class',
            '/invokable-object',
            '/object-method',
            '/request-handler',
            'https://api.example.com:8443/secure',
            'example.com/hosted',
            '*:8080/port-only',
            '/admin/users/{id}',
        ], $paths);
    }

    #[DataProvider('handlers')]
    public function test_names_the_handler(string $path, string $handler): void
    {
        $this->assertSame($handler, $this->route($path)['handler']);
    }

    /** @return iterable<string, array{string, string}> */
    public static function handlers(): iterable
    {
        yield 'class and method' => ['/users', UserController::class . '::index'];
        yield 'string' => ['/string', UserController::class . '::show'];
        yield 'invokable class' => ['/invokable-class', UserController::class];
        yield 'invokable object' => ['/invokable-object', 'class@anonymous'];
        yield 'object and method' => ['/object-method', PingHandler::class];
        yield 'request handler' => ['/request-handler', PingHandler::class];
    }

    public function test_tells_where_a_closure_is(): void
    {
        $router = (new ApplicationLoader(self::PROJECT))->load()->route();
        $closure = $router->handlerOf($router->getNamedRoute('home'));
        $this->assertInstanceOf(Closure::class, $closure);
        $line = (new ReflectionFunction($closure))->getStartLine();

        $this->assertSame("Closure (bootstrap/app.php:{$line})", $this->route('/')['handler']);
    }

    public function test_json_has_the_method_and_middleware_as_lists(): void
    {
        $this->assertSame([
            'method' => ['GET'],
            'path' => '/admin/users/{id}',
            'name' => 'admin.users.show',
            'handler' => UserController::class . '::show',
            'middleware' => [AuthMiddleware::class, AuditMiddleware::class],
        ], $this->route('/admin/users/{id}'));
        $this->assertNull($this->route('/string')['name']);
        $this->assertSame([], $this->route('/string')['middleware']);
    }

    public function test_filters_by_method_ignoring_case(): void
    {
        $this->assertSame(['/users/{id}'], array_column($this->json(['--method' => 'patch']), 'path'));
    }

    public function test_filters_by_path(): void
    {
        $this->assertSame(
            ['/users', '/users/{id}', '/admin/users/{id}'],
            array_column($this->json(['--path' => '/users']), 'path'),
        );
    }

    public function test_filters_by_name(): void
    {
        $this->assertSame(
            ['users.index', 'users.update', 'admin.users.show'],
            array_column($this->json(['--name' => 'users.']), 'name'),
        );
    }

    public function test_combines_the_filters(): void
    {
        $this->assertSame(
            ['/users'],
            array_column($this->json(['--method' => 'GET', '--name' => 'users.index']), 'path'),
        );
    }

    public function test_says_when_no_route_matches(): void
    {
        $tester = $this->runConsole(['command' => 'route:list', '--path' => '/nothing']);

        $tester->assertCommandIsSuccessful();
        $this->assertSame('', $tester->getDisplay());
        $this->assertSame("No routes found.\n", $tester->getErrorOutput(true));
        $this->assertSame([], $this->json(['--path' => '/nothing']));
    }

    public function test_says_when_there_are_no_routes(): void
    {
        $tester = $this->runConsole(['command' => 'route:list'], __DIR__ . '/Fixtures/EmptyProject');

        $tester->assertCommandIsSuccessful();
        $this->assertSame('', $tester->getDisplay());
        $this->assertSame("No routes found.\n", $tester->getErrorOutput(true));
    }

    /**
     * @param array<string, string> $options
     * @return list<array<string, mixed>>
     */
    private function json(array $options = []): array
    {
        $tester = $this->runConsole(['command' => 'route:list', '--json' => true] + $options);
        $tester->assertCommandIsSuccessful();

        /** @var list<array<string, mixed>> */
        return json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return array<string, mixed> */
    private function route(string $path): array
    {
        $routes = array_column($this->json(), null, 'path');
        $this->assertArrayHasKey($path, $routes);

        return $routes[$path];
    }
}
