# Examples

## Standalone (no framework)

```bash
composer install
php examples/standalone.php
```

The response example requires `httpsoft/http-message`. If you installed production dependencies only, install that provider in the consuming application. The example renders `examples/templates/hello.php` through `layouts/default.php` and `snippets/header.php`, writing to a PSR-7 response created by `httpsoft/http-message`.

## Point Framework

```bash
composer require trypoint/point
php -S 127.0.0.1:8080 -t examples/point/public
```

Then open <http://127.0.0.1:8080/> and <http://127.0.0.1:8080/article/getting-started>.

- `examples/point/public/index.php` registers `ViewMiddleware`, two named routes and a URL generator adapter.
- `examples/templates` holds the shared templates used by both examples.

Point is an optional dependency. The templates are exercised by `tests/ExamplesTest.php`; the Point entry point is illustrative and requires the framework to be installed.
