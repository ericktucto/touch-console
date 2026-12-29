<?php

declare(strict_types=1);

namespace Touch\Console\Tests;

use PHPUnit\Framework\Attributes\DataProvider;

final class RouteUrlTest extends ConsoleTestCase
{
    /** @param list<string> $parameters */
    #[DataProvider('urls')]
    public function test_prints_the_url(string $name, array $parameters, string $url): void
    {
        $tester = $this->runConsole(['command' => 'route:url', 'name' => $name, 'parameters' => $parameters]);

        $tester->assertCommandIsSuccessful();
        $this->assertSame("{$url}\n", $tester->getDisplay(true));
    }

    /** @return iterable<string, array{string, list<string>, string}> */
    public static function urls(): iterable
    {
        yield 'without parameters' => ['users.index', [], '/users'];
        yield 'with a parameter' => ['users.update', ['id=5'], '/users/5'];
        yield 'of a group' => ['admin.users.show', ['id=5'], '/admin/users/5'];
        yield 'the rest goes in the query' => ['users.index', ['q=a=b'], '/users?q=a%3Db'];
        yield 'a space, slash and ? stay in the parameter' => ['users.update', ['id=a b/c?d'], '/users/a%20b%2Fc%3Fd'];
        yield 'an empty one of the query' => ['users.index', ['q='], '/users?q='];
    }

    /** @param list<string> $parameters */
    #[DataProvider('errors')]
    public function test_fails_with_a_message_on_stderr(string $name, array $parameters, string $message): void
    {
        $tester = $this->runConsole(['command' => 'route:url', 'name' => $name, 'parameters' => $parameters]);

        $this->assertSame(1, $tester->getStatusCode());
        $this->assertSame('', $tester->getDisplay());
        $this->assertStringContainsString($message, $tester->getErrorOutput());
    }

    /** @return iterable<string, array{string, list<string>, string}> */
    public static function errors(): iterable
    {
        yield 'unknown name' => ['nothing', [], 'No route of the name (nothing) exists'];
        yield 'missing parameter' => ['users.update', [], 'Missing required parameters {id}'];
        yield 'parameter without =' => ['users.update', ['5'], 'Write the parameter "5" as key=value'];
        yield 'empty key' => ['users.update', ['=5'], 'Write the parameter "=5" as key=value'];
        yield 'repeated key' => ['users.update', ['id=1', 'id=2'], 'The parameter "id" is given twice'];
        yield 'empty value of the path' => ['users.update', ['id='], 'it cannot be empty'];
    }
}
