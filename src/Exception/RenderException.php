<?php

declare(strict_types=1);

namespace Point\View\Exception;

use Throwable;

/**
 * Wraps any failure raised while evaluating a template or layout.
 */
final class RenderException extends ViewException
{
    public function __construct(
        string $message,
        private readonly ?string $template = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function template(): ?string
    {
        return $this->template;
    }
}
