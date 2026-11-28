# Migrating from Slim PHP-View

The surface is intentionally familiar: construct a view, pass a PSR-7 response and ordinary PHP data, and return the response. The differences are template variables and explicit escaping.

| Slim PHP-View | Point PHP-View |
| --- | --- |
| `new PhpRenderer($dir)` | `View::fromPaths($dir)` or `new View(new TemplateResolver([$dir]))` |
| `$renderer->render($response, 'home.php', $data)` | `$view->render($response, 'home', $data)` |
| `$renderer->fetch('part.php', $data)` | `$view->renderToString('part', $data)` or `$this->snippet('part')` |
| `$renderer->setLayout('layout.php')` | `$this->layout('default')` or the constructor's `defaultLayout` |
| `$renderer->addAttribute($key, $value)` | `$view->share($key, $value)` |
| Raw `<?= $name ?>` | `<?= $name->esc() ?>` |
| `htmlspecialchars()` helper | Context methods: `esc()`, `attr()`, `js()`, `css()`, `url()` |

Template names omit `.php`. Layouts live under `layouts/` and snippets under `snippets/`; a page calls `$this->layout('default')` and `$this->snippet('header')`. `$content` in a layout is a `ViewValue`; emit it with `$content->raw()`.

Optional data uses `$this->get('name', '')` rather than relying on an undefined variable. Arrays and plain objects are not stringified; use `value()` or `json()`.

`render()` appends at EOF, requires a writable and seekable body for non-empty output, and returns a response without `Content-Length`. Review response headers and exception handling when replacing Slim's renderer. See [rendering](rendering.md) and [integration](integration.md).
