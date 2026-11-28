# Rendering

Create a view from one or more template roots. Roots are searched in order, and template names omit the `.php` extension.

```php
use Point\View\View;

$view = View::fromPaths(__DIR__ . '/templates');
```

For namespaces, prefixes, a default layout, a custom escape context or a URL generator, use the resolver-based constructor:

```php
use Point\View\TemplateResolver;
use Point\View\View;

$view = new View(
    new TemplateResolver([__DIR__ . '/templates']),
    defaultLayout: 'default',
);
```

## Public rendering methods

| Method | Result |
| --- | --- |
| `View::fromPaths(string ...$paths)` | Creates a view with ordered template roots. |
| `renderToString(string $template, array $data = []): string` | Renders a page, its layout and snippets to a string. |
| `render(ResponseInterface $response, string $template, array $data = []): ResponseInterface` | Appends output to a PSR-7 response and returns the response to emit. |
| `renderResponse(ResponseFactoryInterface $factory, string $template, array $data = [], int $status = 200, array $headers = []): ResponseInterface` | Creates a PSR-17 response and applies the same append contract. |
| `share(string $name, mixed $value): void` | Adds a default available to every render; per-render data overrides it. |
| `shared(): array` | Returns the shared defaults. |
| `hasTemplate(string $template): bool` | Reports whether a name can be resolved. |
| `resolver(): TemplateResolver` | Returns the configured resolver. |

`View` implements `ViewInterface`, which declares `render()` and `renderToString()`.

## Response contract

`render()` requires a writable body. Non-empty output also requires a seekable body; output is appended at EOF regardless of the current cursor. An empty render leaves the body, cursor and headers unchanged.

The supplied and returned responses share the mutable body stream. `render()` removes any `Content-Length` header from the returned response; status and other headers keep their supplied values. Set `Content-Type` yourself when emitting HTML. A failed write can leave partial output in the stream.

```php
$response = $response->withHeader('Content-Type', 'text/html; charset=UTF-8');

return $view->render($response, 'home', $data);
```

## Data and errors

Use valid PHP identifiers as data keys. `this`, `GLOBALS`, `__path` and `__data` are reserved, including case variants. See [template variables](variables.md) for how values are exposed.

- `InvalidArgumentException` — invalid configuration or data key.
- `InvalidTemplateNameException` — unsafe name or unknown namespace.
- `TemplateNotFoundException` — no configured root contains the template.
- `RenderException` — template execution or response stream failure; the original failure is preserved as the cause.

All view exceptions extend `ViewException`.

See [templates](templates.md) for composition and [integration](integration.md) for PSR factories.
