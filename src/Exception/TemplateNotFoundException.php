<?php

declare(strict_types=1);

namespace Point\View\Exception;

use Throwable;

/**
 * Thrown when a template file cannot be resolved inside the configured roots.
 */
final class TemplateNotFoundException extends ViewException
{
    /**
     * @param list<string> $searchedPaths
     */
    public function __construct(
        private readonly string $template,
        private readonly array $searchedPaths = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct(
            sprintf('Template "%s" was not found in the configured template paths.', $template),
            0,
            $previous,
        );
    }

    public function template(): string
    {
        return $this->template;
    }

    /**
     * @return list<string>
     */
    public function searchedPaths(): array
    {
        return $this->searchedPaths;
    }
}
