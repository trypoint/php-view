<?php

declare(strict_types=1);

namespace Point\View\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Point\View\Exception\InvalidTemplateNameException;
use Point\View\Exception\RenderException;
use Point\View\Tests\Support\Files;
use Point\View\View;

final class SecurityTest extends TestCase
{
    private View $view;

    protected function setUp(): void
    {
        $this->view = View::fromPaths(__DIR__ . '/fixtures/templates');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function payloads(): iterable
    {
        yield 'script tag' => ['<script>alert(1)</script>'];
        yield 'image onerror' => ['<img src=x onerror=alert(1)>'];
        yield 'svg onload' => ['<svg/onload=alert(1)>'];
        yield 'attribute break out' => ['"><iframe src=javascript:alert(1)>'];
        yield 'single quote breakout' => ["' autofocus onfocus='alert(1)"];
        yield 'javascript url' => ['javascript:alert(1)'];
        yield 'entity double encode' => ['&lt;script&gt;alert(1)&lt;/script&gt;'];
        yield 'utf7 style' => ['+ADw-script+AD4-alert(1)+ADw-/script+AD4-'];
        yield 'template syntax' => ['{{ 7*7 }}'];
        yield 'php tag' => ['<?php echo "pwned"; ?>'];
    }

    #[DataProvider('payloads')]
    public function testHtmlContextEscapesEveryPayload(string $payload): void
    {
        $output = $this->view->renderToString('hello', ['title' => $payload]);

        self::assertSame(
            '<h1>' . htmlspecialchars($payload, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8') . '</h1>',
            $output,
        );
        self::assertStringNotContainsString('<script', $output);
        self::assertStringNotContainsString('<?php', $output);
    }

    public function testAttributeContextEscapesQuotesAndBackticks(): void
    {
        $payload = '" onmouseover="alert(1)`';
        $output = $this->view->renderToString('escape-contexts', [
            'link' => $payload,
            'name' => 'x',
            'payload' => 'x',
        ]);

        self::assertStringNotContainsString('" onmouseover="', $output);
        self::assertStringContainsString('&quot; onmouseover=&quot;alert(1)&#96;', $output);
    }

    public function testJavascriptContextCannotTerminateTheScriptTag(): void
    {
        $output = $this->view->renderToString('escape-contexts', [
            'link' => '/',
            'name' => 'x',
            'payload' => '</script><script>alert(1)</script>',
        ]);

        self::assertStringNotContainsString('</script><script>', $output);
        self::assertStringContainsString('\u003C\/script\u003E', $output);
    }

    public function testDataIsNeverExecutedAsPhp(): void
    {
        $output = $this->view->renderToString('hello', ['title' => '<?php echo "pwned"; ?>']);

        self::assertStringContainsString('&lt;?php', $output);
        self::assertStringNotContainsString('pwned";', $output);
    }

    public function testSnippetTraversalIsRejected(): void
    {
        $this->expectException(InvalidTemplateNameException::class);

        $this->view->renderToString('traversal-snippet');
    }

    public function testLayoutTraversalIsRejected(): void
    {
        $this->expectException(InvalidTemplateNameException::class);

        $this->view->renderToString('bad-layout');
    }

    public function testNullByteTemplateNamesAreRejected(): void
    {
        $this->expectException(InvalidTemplateNameException::class);

        $this->view->renderToString("hello\0");
    }

    public function testUnknownNamespacesAreRejected(): void
    {
        $this->expectException(InvalidTemplateNameException::class);

        $this->view->renderToString('nope::hello');
    }

    public function testFailedRendersDoNotLeakPartialOutput(): void
    {
        $directory = Files::createDirectory();

        try {
            Files::write($directory, 'partial.php', '<?php echo "SECRET-OUTPUT"; throw new \RuntimeException("boom"); ?>');
            $view = View::fromPaths($directory);

            $level = ob_get_level();
            ob_start();

            try {
                $view->renderToString('partial');
                self::fail('Expected a RenderException.');
            } catch (RenderException) {
                self::assertSame('', (string) ob_get_contents());
            } finally {
                ob_end_clean();
            }

            self::assertSame($level, ob_get_level());
        } finally {
            Files::remove($directory);
        }
    }

    public function testRenderedDataCannotInjectTemplateDirectives(): void
    {
        $output = $this->view->renderToString('hello', ['title' => '<?php $this->layout("evil"); ?>']);

        self::assertStringContainsString('&lt;?php', $output);
        self::assertStringNotContainsString('<?php', $output);
    }
    public function testTemplateNamesRejectTrailingLineBreaks(): void
    {
        $this->expectException(InvalidTemplateNameException::class);
        $this->view->renderToString("hello\n");
    }

    public function testInvalidTemplateNameIsSafeToLog(): void
    {
        try {
            $this->view->renderToString("home\r\nnext");
            self::fail('Expected an invalid template name.');
        } catch (InvalidTemplateNameException $exception) {
            self::assertSame("home\r\nnext", $exception->template());
            self::assertDoesNotMatchRegularExpression('/[\x00-\x1f\x7f]/', $exception->getMessage());
        }
    }

    public function testNamespaceNamesRejectTrailingLineBreaks(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new \Point\View\TemplateResolver([], ["admin\n" => __DIR__ . '/fixtures/templates']);
    }

    public function testSectionNamesRejectTrailingLineBreaks(): void
    {
        $this->expectException(\Point\View\Exception\ViewException::class);
        (new \Point\View\SectionRegistry())->set("title\n", 'text');
    }

}
