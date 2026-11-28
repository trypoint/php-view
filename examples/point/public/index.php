<?php

declare(strict_types=1);

/**
 * Optional Point Framework integration.
 *
 * Install the framework first: composer require trypoint/point
 * Then serve this file: php -S 127.0.0.1:8080 -t examples/point/public
 */

use Point\Factory\AppFactory;
use Point\Interfaces\UrlGeneratorInterface;
use Point\View\Integration\ViewMiddleware;
use Point\View\TemplateResolver;
use Point\View\View;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$app = AppFactory::create();
$container = $app->getContainer();

$view = new View(
    new TemplateResolver([dirname(__DIR__, 2) . '/templates']),
    'default',
    urlGenerator: static function (string $name, array $params, bool $absolute) use ($container): string {
        $generator = $container->get(UrlGeneratorInterface::class);

        if (!$generator instanceof UrlGeneratorInterface) {
            throw new RuntimeException('The URL generator is not registered in the container.');
        }

        $path = $generator->urlFor($name, $params);

        return $absolute ? 'https://example.test' . $path : $path;
    },
);

$app->add(new ViewMiddleware($view));

$app->get('/', function ($request, $response) use ($view) {
    $view = $request->getAttribute('view');

    return $view->render($response, 'hello', [
        'title' => 'Point PHP-View',
        'site' => 'Point PHP-View',
        'description' => 'Rendered by Point Framework with the optional view middleware.',
        'heading' => 'Read the guide',
        'slug' => 'getting-started',
    ]);
})->setName('home');

$app->get('/article/{slug}', function ($request, $response, array $args) use ($view) {
    $view = $request->getAttribute('view');

    return $view->render($response, 'hello', [
        'title' => 'Article: ' . $args['slug'],
        'site' => 'Point PHP-View',
        'description' => 'A routed article rendered through the same template.',
        'heading' => 'Back home',
        'slug' => $args['slug'],
    ]);
})->setName('article');

$app->run();
