<?php

declare(strict_types=1);

namespace Point\View\Tests;

use PHPUnit\Framework\TestCase;
use Point\View\TemplateResolver;
use Point\View\View;

final class ExamplesTest extends TestCase
{
    public function testTheShippedExamplePageRendersEndToEnd(): void
    {
        $view = new View(
            new TemplateResolver([dirname(__DIR__) . '/examples/templates']),
            'default',
            urlGenerator: static fn (string $name, array $params, bool $absolute): string => '/' . $name . ($params === [] ? '' : '?' . http_build_query($params)),
        );

        $output = $view->renderToString('hello', [
            'title' => 'Point PHP-View',
            'site' => 'Point PHP-View',
            'description' => 'Example description',
            'heading' => 'Read the guide',
            'slug' => 'getting-started',
        ]);

        self::assertStringStartsWith('<!doctype html>', $output);
        self::assertStringContainsString('<h1>Point PHP-View</h1>', $output);
        self::assertStringContainsString('<header>', $output);
        self::assertStringContainsString('href="/home"', $output);
        self::assertStringContainsString('href="/article?slug=getting-started"', $output);
        self::assertStringContainsString('<aside>', $output);
    }
}
