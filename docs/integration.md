# Integration

Point PHP-View has no HTTP message implementation of its own. It consumes PSR-7 and PSR-17 interfaces and can run standalone or inside Point Framework.

## Standalone

Install a PSR-7 / PSR-17 implementation and use a response factory:

```php
use HttpSoft\Message\ResponseFactory;
use Point\View\View;

$view = View::fromPaths(__DIR__ . '/templates');

$response = $view->renderResponse(new ResponseFactory(), 'home', [
    'title' => 'Standalone',
], 200, [
    'Content-Type' => 'text/html; charset=UTF-8',
]);
```

Alternative factories work the same way:

```php
use GuzzleHttp\Psr7\HttpFactory;
use Laminas\Diactoros\ResponseFactory;
use Nyholm\Psr7\Factory\Psr17Factory;

$response = $view->renderResponse(new Psr17Factory(), 'home', $data);
$response = $view->renderResponse(new ResponseFactory(), 'home', $data);
$response = $view->renderResponse(new HttpFactory(), 'home', $data);
```

`render()` appends to an existing PSR-7 response. The body must be writable; non-empty output must also be seekable. Output is appended at EOF, and the returned response drops any existing `Content-Length`. See [rendering](rendering.md).

## Point Framework

Point is optional and is not a runtime dependency of this library. Install it only when using the integration. The single middleware attaches the view to the request:

```php
use Point\Factory\AppFactory;
use Point\View\Integration\ViewMiddleware;
use Point\View\View;

$app = AppFactory::create();
$view = View::fromPaths(__DIR__ . '/templates');
$app->add(new ViewMiddleware($view));

$app->get('/', function ($request, $response) {
    return $request->getAttribute('view')->render($response, 'home', [
        'title' => 'Home',
    ]);
});
```

`ViewMiddleware` implements `Psr\Http\Server\MiddlewareInterface` and sets the `view` attribute to a `ViewInterface`. Pass a different attribute name as the second constructor argument. It does not catch exceptions or short-circuit the pipeline.

To enable `$this->url()` inside templates, pass a `urlGenerator` closure to `View`:

```php
use Point\Interfaces\UrlGeneratorInterface;

$view = new View(
    new TemplateResolver([__DIR__ . '/templates']),
    urlGenerator: static function (string $name, array $params, bool $absolute) use ($container): string {
        $generator = $container->get(UrlGeneratorInterface::class);
        $path = $generator->urlFor($name, $params);

        return $absolute ? 'https://example.test' . $path : $path;
    },
);
```

Point's `urlFor()` percent-encodes substituted values, so pass raw parameters. Build absolute origins from your own configuration. A complete runnable example is in `examples/point`.

No PSR-11 container is required by this library; the example uses Point's container only because the application already has one.
