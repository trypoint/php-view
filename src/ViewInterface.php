<?php

declare(strict_types=1);

namespace Point\View;

use Psr\Http\Message\ResponseInterface;

/**
 * Renders native PHP templates into PSR-7 responses.
 */
interface ViewInterface
{
    /**
     * Render a template and append it to the response body.
     *
     * @param array<string, mixed> $data
     */
    public function render(ResponseInterface $response, string $template, array $data = []): ResponseInterface;

    /**
     * Render a template to a string.
     *
     * @param array<string, mixed> $data
     */
    public function renderToString(string $template, array $data = []): string;
}
