<?php

declare(strict_types=1);

namespace Point\View\Buffer;

use Point\View\Exception\RenderException;
use Throwable;

/**
 * Captures template output while its own buffer is still active.
 *
 * @internal
 */
final class RenderBuffer
{
    private readonly int $level;

    private bool $closed = false;

    private function __construct()
    {
        $this->level = ob_get_level() + 1;
        if (!ob_start($this->handle(...))) {
            throw new RenderException('Unable to start output buffering for template rendering.');
        }
    }

    public static function start(): self
    {
        return new self();
    }

    public function finish(): string
    {
        if ($this->closed || ob_get_level() !== $this->level) {
            throw new RenderException('The active output buffer does not belong to this capture.');
        }

        $output = ob_get_clean();
        if ($output === false) {
            throw new RenderException('The template output buffer could not be read.');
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

            return '';
        }

        return $output;
    }

    private static function requireRemovableBuffer(): void
    {
        $status = ob_get_status();
        if (($status['flags'] & PHP_OUTPUT_HANDLER_REMOVABLE) === 0) {
            throw new RenderException('A non-removable output buffer prevents template capture cleanup.');
        }
    }
}
