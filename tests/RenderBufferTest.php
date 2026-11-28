<?php

declare(strict_types=1);

namespace Point\View\Tests;

use PHPUnit\Framework\TestCase;
use Point\View\Buffer\RenderBuffer;
use RuntimeException;

final class RenderBufferTest extends TestCase
{
    public function testCaptureReturnsRenderedOutput(): void
    {
        $output = RenderBuffer::capture(static function (): void {
            echo 'hello ';
            echo 'world';
        });

        self::assertSame('hello world', $output);
    }

    public function testCaptureRestoresTheBufferLevelOnSuccess(): void
    {
        $level = ob_get_level();

        RenderBuffer::capture(static function (): void {
            echo 'x';
        });

        self::assertSame($level, ob_get_level());
    }

    public function testCaptureRestoresTheBufferLevelOnFailure(): void
    {
        $level = ob_get_level();

        try {
            RenderBuffer::capture(static function (): void {
                echo 'partial';
                throw new RuntimeException('boom');
            });
            self::fail('Expected the exception to propagate.');
        } catch (RuntimeException $exception) {
            self::assertSame('boom', $exception->getMessage());
        }

        self::assertSame($level, ob_get_level());
    }

    public function testStrayNestedBuffersAreFlushedAndClosed(): void
    {
        $level = ob_get_level();

        $output = RenderBuffer::capture(static function (): void {
            ob_start();
            echo 'stray';
            echo 'kept';
        });

        self::assertSame('straykept', $output);
        self::assertSame($level, ob_get_level());
    }

    public function testCaptureDoesNotFlushIntoAnOuterBuffer(): void
    {
        $level = ob_get_level();
        ob_start();

        try {
            RenderBuffer::capture(static function (): void {
                echo 'inside';
            });

            self::assertSame('', (string) ob_get_contents());
        } finally {
            ob_end_clean();
        }

        self::assertSame($level, ob_get_level());
    }

    public function testNestedCapturesAreIndependent(): void
    {
        $output = RenderBuffer::capture(static function (): void {
            echo 'outer-';
            echo RenderBuffer::capture(static function (): void {
                echo 'inner';
            });
        });

        self::assertSame('outer-inner', $output);
    }
}
