<?php

declare(strict_types=1);

/**
 * Standalone rendering without Point Framework.
 *
 * Run with: php examples/standalone.php
 */

use HttpSoft\Message\ResponseFactory;
use Point\View\TemplateResolver;
use Point\View\View;

require dirname(__DIR__) . '/vendor/autoload.php';

$view = new View(
    new TemplateResolver([__DIR__ . '/templates']),
    'default',
    urlGenerator: static function (string $name, array $params, bool $absolute): string {
        $query = $params === [] ? '' : '?' . http_build_query($params);
        $path = '/' . $name . $query;

        return $absolute ? 'https://example.test' . $path : $path;
    },
);

$response = $view->renderResponse(new ResponseFactory(), 'hello', [
    'title' => 'Point PHP-View',
    'site' => 'Point PHP-View',
    'description' => 'Native PHP templates with immutable view values, context-aware escaping, layouts, snippets and sections.',
    'heading' => 'Read the guide',
    'slug' => 'getting-started',
]);

echo $response->getBody();
