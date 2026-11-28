<?php

declare(strict_types=1);

namespace Point\View\Integration;

use Point\View\ViewInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Optional Point Framework integration.
 *
 * The middleware attaches the view to the request, so any later route handler
 * or middleware in the pipeline can render a template without global state:
 *
 * ```php
 * $app->add(new ViewMiddleware($view));
 *
 * $app->get('/', function ($request, $response) {
 *     return $request->getAttribute('view')->render($response, 'home', ['title' => 'Home']);
 * });
 * ```
 */
final class ViewMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ViewInterface $view,
        private readonly string $attribute = 'view',
    ) {
        if ($attribute === '') {
            throw new \InvalidArgumentException('The request attribute name must not be empty.');
        }
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        return $handler->handle($request->withAttribute($this->attribute, $this->view));
    }
}
