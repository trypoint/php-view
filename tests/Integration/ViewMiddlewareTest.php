<?php

declare(strict_types=1);

namespace Point\View\Tests\Integration;

use HttpSoft\Message\ResponseFactory;
use HttpSoft\Message\ServerRequestFactory;
use PHPUnit\Framework\TestCase;
use Point\View\Integration\ViewMiddleware;
use Point\View\View;
use Point\View\ViewInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class ViewMiddlewareTest extends TestCase
{
    public function testMiddlewareAttachesTheViewToTheRequest(): void
    {
        $view = View::fromPaths(__DIR__ . '/../fixtures/templates');
        $middleware = new ViewMiddleware($view);
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/');

        $handler = new class (new ResponseFactory()) implements RequestHandlerInterface {
            public function __construct(private readonly ResponseFactoryInterface $factory)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $view = $request->getAttribute('view');

                if (!$view instanceof ViewInterface) {
                    throw new \RuntimeException('The view was not attached to the request.');
                }

                return $view->render($this->factory->createResponse(), 'hello', ['title' => 'Middleware']);
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertSame('<h1>Middleware</h1>', (string) $response->getBody());
    }

    public function testTheAttributeNameIsConfigurable(): void
    {
        $view = View::fromPaths(__DIR__ . '/../fixtures/templates');
        $middleware = new ViewMiddleware($view, 'phpView');
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $view = $request->getAttribute('phpView');

                if (!$view instanceof ViewInterface) {
                    throw new \RuntimeException('The view was not attached to the request.');
                }

                return $view->render((new ResponseFactory())->createResponse(), 'hello', ['title' => 'Alias']);
            }
        };

        self::assertSame('<h1>Alias</h1>', (string) $middleware->process($request, $handler)->getBody());
        self::assertNull($request->getAttribute('view'));
    }

    public function testAnEmptyAttributeNameIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ViewMiddleware(View::fromPaths(__DIR__ . '/../fixtures/templates'), '');
    }
}
