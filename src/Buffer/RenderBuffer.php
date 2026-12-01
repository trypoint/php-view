<?php

declare(strict_types=1);

namespace Point\View\Buffer;

use Fiber;
use Point\View\Exception\RenderException;
use Throwable;
use WeakReference;

/**
 * Captures template output while its own buffer is still active.
 *
 * @internal
 */
final class RenderBuffer
{
    private static int $activeCaptures = 0;

    /** @var WeakReference<object>|null */
    private static ?WeakReference $owner = null;

    private readonly int $level;

    private bool $closed = false;

    private bool $flushed = false;

    private function __construct()
    {
        $fiber = Fiber::getCurrent();
        if (self::$activeCaptures !== 0 && !self::isOwner()) {
            throw new RenderException('Another Fiber owns the active template output capture.');
        }

        $this->level = ob_get_level() + 1;
        if (!ob_start($this->handle(...))) {
            throw new RenderException('Unable to start output buffering for template rendering.');
        }

        if (self::$activeCaptures++ === 0) {
            self::$owner = $fiber === null ? null : WeakReference::create($fiber);
        }
    }

    public static function start(): self
    {
        return new self();
    }

    public function finish(): string
    {
        if ($this->closed || !self::isOwner() || ob_get_level() !== $this->level) {
            throw new RenderException('The active output buffer does not belong to this capture.');
        }

        $output = ob_get_clean();
        if ($output === false) {
            throw new RenderException('The template output buffer could not be read.');
        }

        if ($this->flushed) {
            throw new RenderException('Templates must not flush renderer-owned output buffers.');
        }

        return $output;
    }

    /** @param callable(): void $render */
    public static function capture(callable $render): string
    {
        $buffer = self::start();

        try {
            $render();
            while (!$buffer->closed && ob_get_level() > $buffer->level) {
                self::requireRemovableBuffer();
                if (!ob_end_flush()) {
                    throw new RenderException('An output buffer above the template capture could not be flushed.');
                }
            }

            return $buffer->finish();
        } catch (Throwable $exception) {
            try {
                while (!$buffer->closed && ob_get_level() >= $buffer->level) {
                    self::requireRemovableBuffer();
                    if (!ob_end_clean()) {
                        throw new RenderException('An output buffer could not be removed during cleanup.');
                    }
                }
            } catch (Throwable $cleanup) {
                throw new RenderException(
                    'Template output cleanup failed: ' . $cleanup->getMessage(),
                    previous: $exception,
                );
            }

            throw $exception;
        }
    }

    private function handle(string $output, int $phase): string
    {
        if (($phase & PHP_OUTPUT_HANDLER_FINAL) !== 0) {
            $this->closed = true;
            if (--self::$activeCaptures === 0) {
                self::$owner = null;
            }

            return '';
        }

        if (($phase & PHP_OUTPUT_HANDLER_FLUSH) !== 0) {
            $this->flushed = true;

            return '';
        }

        return $output;
    }

    private static function isOwner(): bool
    {
        $fiber = Fiber::getCurrent();

        return self::$owner === null ? $fiber === null : $fiber !== null && self::$owner->get() === $fiber;
    }

    private static function requireRemovableBuffer(): void
    {
        $status = ob_get_status();
        if (($status['flags'] & PHP_OUTPUT_HANDLER_REMOVABLE) === 0) {
            throw new RenderException('A non-removable output buffer prevents template capture cleanup.');
        }
    }
}
