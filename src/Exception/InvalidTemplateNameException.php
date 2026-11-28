<?php

declare(strict_types=1);

namespace Point\View\Exception;

/**
 * Thrown when a template name is not a safe, relative template identifier.
 *
 * This guards path traversal, absolute paths, stream wrappers and control
 * characters before any filesystem access happens.
 */
final class InvalidTemplateNameException extends ViewException
{
    public function __construct(
        private readonly string $template,
        private readonly string $reason,
    ) {
        parent::__construct(sprintf('Invalid template name "%s": %s.', $template, $reason));
    }

    public function template(): string
    {
        return $this->template;
    }

    public function reason(): string
    {
        return $this->reason;
    }
}
