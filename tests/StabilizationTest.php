<?php

declare(strict_types=1);

namespace Point\View\Tests;

use InvalidArgumentException;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Point\View\Buffer\RenderBuffer;
use Point\View\Exception\RenderException;
use Point\View\Exception\ViewException;
use Point\View\TemplateResolver;
use Point\View\Tests\Support\Files;
use Point\View\View;
use Psr\Http\Message\StreamInterface;
use RuntimeException;

final class StabilizationTest extends TestCase
{
    private function view(): View
    {
        return View::fromPaths(__DIR__ . '/fixtures/templates');
    }

    public function testAppendPreservesPrefilledBodyAndResponseMetadata(): void
    {
        $response = (new Psr17Factory())->createResponse(202)
            ->withProtocolVersion('2')
            ->withHeader('Content-Type', 'text/html')
            ->withHeader('Content-Length', '6')
            ->withHeader('X-Test', 'kept');
        $body = $response->getBody();
        $body->write('prefix');
        $body->seek(2);

        $result = $this->view()->render($response, 'hello', ['title' => 'A']);

        self::assertSame('prefix<h1>A</h1>', (string) $body);
        self::assertSame($body, $result->getBody());
        self::assertSame(202, $result->getStatusCode());
        self::assertSame('2', $result->getProtocolVersion());
        self::assertSame('text/html', $result->getHeaderLine('Content-Type'));
        self::assertSame('kept', $result->getHeaderLine('X-Test'));
        self::assertFalse($result->hasHeader('Content-Length'));
    }

    public function testPartialWritesCompleteTheOutput(): void
    {
        $stream = $this->createMock(StreamInterface::class);
        $stream->method('isWritable')->willReturn(true);
        $stream->method('isSeekable')->willReturn(true);
        $stream->expects($this->once())->method('seek')->with(0, SEEK_END);
        $actual = '';
        $stream->expects($this->exactly(3))->method('write')->willReturnCallback(
            static function (string $chunk) use (&$actual): int {
                $part = substr($chunk, 0, 4);
                $actual .= $part;

                return strlen($part);
            },
        );

        $response = (new Psr17Factory())->createResponse()->withBody($stream);
        $this->view()->render($response, 'hello', ['title' => 'A']);

        self::assertSame('<h1>A</h1>', $actual);
    }

    public function testZeroWriteFails(): void
    {
        $stream = $this->createStub(StreamInterface::class);
        $stream->method('isWritable')->willReturn(true);
        $stream->method('isSeekable')->willReturn(true);
        $stream->method('write')->willReturn(0);
        $response = (new Psr17Factory())->createResponse()->withBody($stream);

        $this->expectException(RenderException::class);
        $this->view()->render($response, 'hello', ['title' => 'A']);
    }

    public function testLargeOutputAppendsFromBeginningOfStream(): void
    {
        $response = (new Psr17Factory())->createResponse();
        $body = $response->getBody();
        $body->write('prefix');
        $body->rewind();
        $title = str_repeat('A', 32768);

        $this->view()->render($response, 'hello', ['title' => $title]);

        self::assertSame('prefix<h1>' . $title . '</h1>', (string) $body);
    }

    public function testNonSeekableStreamRejectsNonEmptyOutputWithoutWriting(): void
    {
        $stream = $this->createMock(StreamInterface::class);
        $stream->method('isWritable')->willReturn(true);
        $stream->expects($this->never())->method('write');
        $response = (new Psr17Factory())->createResponse()->withBody($stream);

        $this->expectException(RenderException::class);
        $this->expectExceptionMessage('seekable');
        $this->view()->render($response, 'hello', ['title' => 'A']);
    }

    public function testWriteFailurePreservesProviderException(): void
    {
        $failure = new RuntimeException('Provider write failed');
        $stream = $this->createStub(StreamInterface::class);
        $stream->method('isWritable')->willReturn(true);
        $stream->method('isSeekable')->willReturn(true);
        $stream->method('write')->willThrowException($failure);
        $response = (new Psr17Factory())->createResponse()->withBody($stream);

        try {
            $this->view()->render($response, 'hello', ['title' => 'A']);
            self::fail('Expected the provider failure.');
        } catch (RenderException $caught) {
            self::assertSame($failure, $caught->getPrevious());
        }
    }

    public function testFailurePreservesBothCallerBuffersAndTheOriginalException(): void
    {
        $level = ob_get_level();
        ob_start();
        echo 'outer';
        ob_start();
        echo 'inner';
        $stack = ob_get_status(true);
        $failure = new RuntimeException('original failure');

        try {
            RenderBuffer::capture(static function () use ($failure): void {
                ob_start();
                echo 'discarded';
                throw $failure;
            });
            self::fail('Expected the callback failure.');
        } catch (RuntimeException $caught) {
            self::assertSame($failure, $caught);
            self::assertSame($level + 2, ob_get_level());
            self::assertSame($stack, ob_get_status(true));
            self::assertSame('inner', ob_get_contents());
        } finally {
            ob_end_clean();
            $outer = ob_get_clean();
        }

        self::assertSame('outer', $outer);
    }

    public function testUnclosedSectionFailsAndNextRenderIsIndependent(): void
    {
        $view = $this->view();
        $level = ob_get_level();

        try {
            $view->renderToString('unclosed-section');
            self::fail('Expected an unbalanced section.');
        } catch (ViewException $caught) {
            self::assertStringContainsString('same template', $caught->getMessage());
        }

        self::assertSame($level, ob_get_level());
        self::assertSame('<h1>Next</h1>', $view->renderToString('hello', ['title' => 'Next']));
    }

    public function testReservedLocalsAreRejectedWhenSharingAndRendering(): void
    {
        $view = $this->view();

        foreach (['this', 'GLOBALS', '__path', '__data'] as $name) {
            try {
                $view->share($name, 'reserved');
                self::fail('Expected the shared key to be rejected.');
            } catch (InvalidArgumentException $caught) {
                self::assertStringContainsString($name, $caught->getMessage());
            }
        }

        $this->expectException(InvalidArgumentException::class);
        $view->renderToString('hello', ['__path' => 'reserved']);
    }

    public function testFiniteSnippetNestingHasABoundAndRecovers(): void
    {
        $view = $this->view();
        self::assertSame('done', $view->renderToString('snippets/countdown', ['remaining' => 64]));

        try {
            $view->renderToString('snippets/countdown', ['remaining' => 65]);
            self::fail('Expected the nesting limit.');
        } catch (RenderException $caught) {
            self::assertStringContainsString('64 snippets', $caught->getMessage());
        }

        self::assertSame('done', $view->renderToString('snippets/countdown', ['remaining' => 1]));
    }

    public function testResolverReflectsDeletedTemplate(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'point');
        self::assertIsString($file);

        try {
            $phpFile = $file . '.php';
            self::assertTrue(rename($file, $phpFile));
            $file = $phpFile;

            $root = dirname($file);
            $name = pathinfo($file, PATHINFO_FILENAME);
            $extension = pathinfo($file, PATHINFO_EXTENSION);
            $resolver = TemplateResolver::create([$root], $extension);
            self::assertTrue($resolver->exists($name));
            unlink($file);
            self::assertFalse($resolver->exists($name));
        } finally {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    public function testSnippetLookupObservesNewHigherPriorityFileDuringRender(): void
    {
        $root = Files::createDirectory();
        try {
            Files::write($root, 'first/page.php', <<<'PHP'
                <?php
                echo $this->snippet('label');
                ($update->value())();
                echo $this->snippet('label');
                PHP);
            Files::write($root, 'second/snippets/label.php', 'fallback');

            $view = View::fromPaths($root . '/first', $root . '/second');
            $update = static fn (): string => Files::write($root, 'first/snippets/label.php', 'preferred');
            self::assertSame('fallbackpreferred', $view->renderToString('page', ['update' => $update]));
        } finally {
            Files::remove($root);
        }
    }

    public function testSnippetReadsCurrentValueOfInheritedReferences(): void
    {
        $root = Files::createDirectory();
        try {
            Files::write($root, 'page.php', <<<'PHP'
                <?php
                echo $this->snippet('label');
                ($update->value())();
                echo $this->snippet('label');
                PHP);
            Files::write($root, 'snippets/label.php', '<?= $label->esc() ?>');

            $label = 'before';
            $update = static function () use (&$label): void {
                $label = 'after';
            };
            $view = View::fromPaths($root);
            self::assertSame('beforeafter', $view->renderToString('page', ['label' => &$label, 'update' => $update]));
        } finally {
            Files::remove($root);
        }
    }
}
