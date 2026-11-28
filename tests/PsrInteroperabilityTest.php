<?php

declare(strict_types=1);

namespace Point\View\Tests;

use HttpSoft\Message\ResponseFactory as HttpSoftResponseFactory;
use HttpSoft\Message\ServerRequestFactory;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Point\View\View;

final class PsrInteroperabilityTest extends TestCase
{
    private View $view;

    protected function setUp(): void
    {
        $this->view = View::fromPaths(__DIR__ . '/fixtures/templates');
    }

    public function testRendersIntoAnHttpSoftResponse(): void
    {
        $response = (new HttpSoftResponseFactory())->createResponse(200);

        $this->view->render($response, 'hello', ['title' => 'HttpSoft']);

        self::assertSame('<h1>HttpSoft</h1>', (string) $response->getBody());
    }

    public function testRendersIntoANyholmResponseThroughPsr17(): void
    {
        $response = $this->view->renderResponse(new Psr17Factory(), 'hello', ['title' => 'Nyholm']);

        self::assertSame('<h1>Nyholm</h1>', (string) $response->getBody());
        self::assertSame(200, $response->getStatusCode());
    }

    public function testRendersIntoAPsr7ResponseBuiltElsewhere(): void
    {
        $factory = new Psr17Factory();
        $response = $factory->createResponse(202)->withHeader('X-Renderer', 'php-view');

        $result = $this->view->render($response, 'page', ['body' => 'Body']);

        self::assertSame(202, $result->getStatusCode());
        self::assertSame('php-view', $result->getHeaderLine('X-Renderer'));
    }

    public function testServerRequestAttributesCarryTheViewAcrossImplementations(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/');
        $request = $request->withAttribute('view', $this->view);

        $attribute = $request->getAttribute('view');

        self::assertInstanceOf(View::class, $attribute);
        self::assertSame('<h1>Attr</h1>', $attribute->renderToString('hello', ['title' => 'Attr']));
    }
}
