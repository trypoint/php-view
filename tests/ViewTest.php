<?php

declare(strict_types=1);

namespace Point\View\Tests;

use HttpSoft\Message\ResponseFactory as HttpSoftResponseFactory;
use InvalidArgumentException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\Stream;
use PHPUnit\Framework\TestCase;
use Point\View\EscapeContext;
use Point\View\Exception\RenderException;
use Point\View\Exception\ViewException;
use Point\View\TemplateResolver;
use Point\View\View;

final class ViewTest extends TestCase
{
    private string $root;

    private View $view;

    protected function setUp(): void
    {
        $this->root = __DIR__ . '/fixtures/templates';
        $this->view = View::fromPaths($this->root);
    }

    public function testRendersATemplateWithEscapedData(): void
    {
        self::assertSame(
            '<h1>&lt;b&gt;Alert&lt;/b&gt;</h1>',
            $this->view->renderToString('hello', ['title' => '<b>Alert</b>']),
        );
    }

    public function testImplicitStringConversionIsEscaped(): void
    {
        self::assertSame('<p>&lt;i&gt;</p>', $this->view->renderToString('implicit', ['title' => '<i>']));
    }

    public function testRawOutputIsOptIn(): void
    {
        self::assertSame(
            '<b>trusted</b>',
            $this->view->renderToString('raw', ['html' => '<b>trusted</b>']),
        );
    }

    public function testTemplateDeclaredLayoutWrapsContent(): void
    {
        self::assertSame(
            '<!doctype html><html><body><p>Body</p></body></html>',
            $this->view->renderToString('page', ['body' => 'Body']),
        );
    }

    public function testDefaultLayoutAppliesWhenNoLayoutIsDeclared(): void
    {
        $view = new View(new TemplateResolver([$this->root]), 'default');

        self::assertSame(
            '<!doctype html><html><body><h1>Hi</h1></body></html>',
            $view->renderToString('hello', ['title' => 'Hi']),
        );
    }

    public function testDeclaredLayoutWinsOverTheDefaultLayout(): void
    {
        $view = new View(new TemplateResolver([$this->root]), 'two-column');
        $output = $view->renderToString('page', ['body' => 'Body']);

        self::assertSame('<!doctype html><html><body><p>Body</p></body></html>', $output);
        self::assertStringNotContainsString('<div class="wrap">', $output);
    }

    public function testAnEmptyLayoutNameOptsOutOfTheDefaultLayout(): void
    {
        $view = new View(new TemplateResolver([$this->root]), 'default');

        self::assertSame('unwrapped', $view->renderToString('no-layout'));
        self::assertSame(
            '<!doctype html><html><body><h1>Wrapped</h1></body></html>',
            $view->renderToString('hello', ['title' => 'Wrapped']),
        );
    }

    public function testSectionsAreAvailableToTheLayout(): void
    {
        $output = $this->view->renderToString('sectioned', ['body' => 'BODY', 'side' => 'SIDE']);

        self::assertStringContainsString('<aside>SIDE</aside>', $output);
        self::assertStringContainsString('<main>BODY</main>', $output);
    }

    public function testSectionDefaultsAreUsedWhenTheTemplateDoesNotCapture(): void
    {
        $output = $this->view->renderToString('plain-page', ['body' => 'BODY']);

        self::assertStringContainsString('<aside>empty</aside>', $output);
        self::assertStringContainsString('<main>BODY</main>', $output);
    }

    public function testSnippetsShareParentDataAndAcceptOverrides(): void
    {
        $output = $this->view->renderToString('snippet-page', ['title' => 'ada']);

        self::assertStringContainsString('<header>ADA</header>', $output);
        self::assertStringContainsString('<nav data-label="Primary"><header>ADA</header></nav>', $output);
    }

    public function testSectionContentDoesNotLeakBetweenRenders(): void
    {
        $first = $this->view->renderToString('sectioned', ['body' => 'BODY', 'side' => 'SECRET']);
        self::assertStringContainsString('SECRET', $first);

        $second = $this->view->renderToString('plain-page', ['body' => 'BODY']);

        self::assertStringNotContainsString('SECRET', $second);
        self::assertStringContainsString('<aside>empty</aside>', $second);
    }

    public function testContentViewVariableCannotBeHijackedByData(): void
    {
        $output = $this->view->renderToString('page', ['body' => 'Body', 'content' => 'HIJACKED']);

        self::assertStringContainsString('<p>Body</p>', $output);
        self::assertStringNotContainsString('HIJACKED', $output);
    }

    public function testRenderWritesToAPsr7ResponseBody(): void
    {
        $response = (new HttpSoftResponseFactory())->createResponse();
        $result = $this->view->render($response, 'hello', ['title' => 'Hi']);

        self::assertSame($response, $result);
        self::assertSame('<h1>Hi</h1>', (string) $result->getBody());
    }

    public function testRenderResponseUsesTheFactoryStatusAndHeaders(): void
    {
        $response = $this->view->renderResponse(
            new Psr17Factory(),
            'hello',
            ['title' => 'Created'],
            201,
            ['Content-Type' => 'text/html; charset=UTF-8', 'X-Test' => ['a', 'b']],
        );

        self::assertSame(201, $response->getStatusCode());
        self::assertSame('text/html; charset=UTF-8', $response->getHeaderLine('Content-Type'));
        self::assertSame(['a', 'b'], $response->getHeader('X-Test'));
        self::assertSame('<h1>Created</h1>', (string) $response->getBody());
    }

    public function testRenderRejectsANonWritableBody(): void
    {
        $handle = fopen('php://memory', 'r');
        self::assertIsResource($handle);

        $response = new Response(200, [], Stream::create($handle));

        $this->expectException(RenderException::class);
        $this->expectExceptionMessage('not writable');

        $this->view->render($response, 'hello', ['title' => 'x']);
    }

    public function testUrlGeneratorReceivesUnescapedViewValues(): void
    {
        $view = new View(
            new TemplateResolver([__DIR__ . '/fixtures/templates']),
            urlGenerator: static function (string $name, array $params, bool $absolute): string {
                self::assertSame(['id' => 'A&B'], $params);

                return '/user?id=A%26B&mode=full';
            },
        );

        self::assertSame(
            '<a href="/user?id=A%26B&amp;mode=full">user</a>',
            rtrim($view->renderToString('url-value', ['id' => 'A&B'])),
        );
    }

    public function testUrlGeneratorRejectsUnsupportedViewValues(): void
    {
        $view = new View(
            new TemplateResolver([__DIR__ . '/fixtures/templates']),
            urlGenerator: static fn (): string => throw new \LogicException('The generator must not be called.'),
        );

        try {
            $view->renderToString('url-value', ['id' => true]);
            self::fail('Expected rendering to reject the boolean route parameter.');
        } catch (\Point\View\Exception\RenderException $exception) {
            self::assertInstanceOf(\InvalidArgumentException::class, $exception->getPrevious());
        }
    }

    public function testUrlHelperUsesTheConfiguredGenerator(): void
    {
        $view = new View(
            new TemplateResolver([$this->root]),
            urlGenerator: static fn (string $name, array $params, bool $absolute): string => ($absolute ? 'https://example.test' : '') . '/' . $name . '/' . ($params['id'] ?? ''),
        );

        self::assertSame(
            '<a href="/user/7">user</a>',
            $view->renderToString('url'),
        );
    }

    public function testUrlHelperRequiresAGenerator(): void
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('No URL generator');

        $this->view->renderToString('url');
    }

    public function testContextHelpersAreAvailableInTemplates(): void
    {
        self::assertSame(
            'Point\View\TemplateContext|fallback|yes|&lt;b&gt;|&lt;b&gt;',
            $this->view->renderToString('context', ['title' => 'T']),
        );
    }

    public function testInvalidVariableNamesAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->view->renderToString('hello', ['bad-name' => 'x']);
    }

    public function testTheThisVariableIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->view->renderToString('hello', ['this' => 'x']);
    }

    public function testTemplateFailuresAreWrappedAndBuffersRestored(): void
    {
        $level = ob_get_level();

        try {
            $this->view->renderToString('error');
            self::fail('Expected a RenderException.');
        } catch (RenderException $exception) {
            self::assertSame('error', $exception->template());
            self::assertStringContainsString('error', $exception->getMessage());
            self::assertInstanceOf(\RuntimeException::class, $exception->getPrevious());
            self::assertSame('template boom', $exception->getPrevious()->getMessage());
        }

        self::assertSame($level, ob_get_level());
    }

    public function testStrayTemplateBuffersAreFlushedAndClosed(): void
    {
        $level = ob_get_level();
        $output = $this->view->renderToString('buffer');

        self::assertSame('leakedok', $output);
        self::assertSame($level, ob_get_level());
    }

    public function testLayoutsCannotDeclareAnotherLayout(): void
    {
        $this->expectException(ViewException::class);

        $this->view->renderToString('uses-nested-layout');
    }

    public function testSnippetsCannotDeclareALayout(): void
    {
        $this->expectException(ViewException::class);

        $this->view->renderToString('uses-snippet-layout');
    }

    public function testSharedDataIsAvailableAndOverridable(): void
    {
        $view = View::fromPaths($this->root);
        $view->share('title', 'Shared');

        self::assertSame('<h1>Shared</h1>', $view->renderToString('hello'));
        self::assertSame('<h1>Overridden</h1>', $view->renderToString('hello', ['title' => 'Overridden']));
        self::assertSame(['title' => 'Shared'], $view->shared());
    }

    public function testSharedDataNamesAreValidated(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->view->share('not valid', 'x');
    }

    public function testHasTemplateReportsAvailability(): void
    {
        self::assertTrue($this->view->hasTemplate('hello'));
        self::assertFalse($this->view->hasTemplate('missing'));
    }

    public function testConfigurationAccessors(): void
    {
        $view = new View(new TemplateResolver([$this->root]), 'default', defaultContext: EscapeContext::Attribute);

        self::assertSame('default', $view->defaultLayout());
        self::assertSame(EscapeContext::Attribute, $view->defaultContext());
        self::assertSame('layouts/', $view->layoutPrefix());
        self::assertSame('snippets/', $view->snippetPrefix());
        self::assertSame(str_replace('\\', '/', $this->root), (string) $view->resolver()->paths()[0]);
    }

    public function testInvalidPrefixesAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new View(new TemplateResolver([$this->root]), null, '../layouts/');
    }
}
