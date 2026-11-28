# Point PHP-View

## Introduction

Point PHP-View renders native PHP templates into PSR-7 responses. It follows Slim PHP-View's small, practical surface but adds immutable, context-aware `ViewValue` objects for template data.

Templates are plain PHP files. There is no compiler, template language, mandatory framework or container. Point Framework integration is optional.

## Requirements

- PHP `>= 8.4.27` with `ext-mbstring`.
- A PSR-7 / PSR-17 implementation supplied by the application.

The library depends only on `psr/http-message` and `psr/http-factory`.

## Installation

Install the initial alpha from Packagist once published:

```bash
composer require trypoint/php-view:0.1.0-alpha.1
```

For development from a source checkout:

```bash
composer install
```

## Quick start

```php
<?php

use Point\View\View;

require __DIR__ . '/vendor/autoload.php';

$view = View::fromPaths(__DIR__ . '/templates');

// In a PSR-7 route handler:
return $view->render($response, 'home', [
    'title' => 'Hello, World!',
]);
```

`templates/home.php`:

```php
<h1><?= $title->esc() ?></h1>
```

Template names omit `.php`. Use `pages/about` for subpaths and `admin::dashboard` for configured namespaces.

## Usage with Point Framework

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

`ViewMiddleware` puts the view in the `view` request attribute. Pass another name as the second constructor argument if needed.

## Standalone usage

Install the PSR-7 / PSR-17 implementation used in this example with `composer require httpsoft/http-message` and load Composer's autoloader as in the quick start.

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

Use `render()` for an existing PSR-7 response and `renderToString()` when you need a string.

## Fluent template variables

Every top-level data value is an immutable `ViewValue`. Transformations return new values.

```php
<?= $title->esc() ?>
<?= $title->upper()->esc() ?>
<?= $content->raw() ?>
<?= $this->get('subtitle', 'Welcome')->esc() ?>
```

`esc()`, `attr()`, `js()`, `css()`, `url()`, `json()` and `raw()` encode for their output context. Arrays and plain objects are not stringified; use `value()` or `json()`. See [template variables](docs/variables.md).

## Layouts and snippets

```php
<?php $this->layout('default'); ?>
<h1><?= $title->esc() ?></h1>
```

`templates/layouts/default.php`:

```php
<!doctype html>
<html><body><?= $content->raw() ?></body></html>
```

Render reusable fragments with `$this->snippet('header')`. See [templates](docs/templates.md) for sections and namespaces.

## Escaping and security

Treat templates as trusted code and data as untrusted. Use `esc()` for HTML text, `attr()` for quoted attributes, `js()` for inline scripts, `css()` for CSS values and `url()` for URL components. `raw()` is only for trusted markup.

Template names are restricted to safe relative paths, and resolved files must remain inside a configured root. See [escaping and security](docs/escaping.md).

## Documentation

- [Rendering](docs/rendering.md)
- [Template variables](docs/variables.md)
- [Templates, layouts, snippets and sections](docs/templates.md)
- [Escaping and security](docs/escaping.md)
- [Standalone, PSR and Point integration](docs/integration.md)
- [Migrating from Slim PHP-View](docs/migration.md)

## Testing

From a source checkout:

```bash
composer install
composer cs:check
composer stan
composer test
```

See [examples/](examples/): `php examples/standalone.php` and `examples/point`.

## Contributing

Keep changes small and focused. See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

MIT. See [LICENSE.md](LICENSE.md).
