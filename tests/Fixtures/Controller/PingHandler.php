<?php

declare(strict_types=1);

namespace Touch\Console\Tests\Fixtures\Controller;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Touch\Http\Response;

final class PingHandler implements RequestHandlerInterface
{
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return Response::json(['message' => 'pong']);
    }
}
