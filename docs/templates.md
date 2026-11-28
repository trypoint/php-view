# Templates

Templates are native PHP files with the `.php` extension. Names are relative to a configured root: `home` loads `home.php`, and `pages/about` loads `pages/about.php`. A configured `namespace::name` selects that namespace's roots.

## Template helpers

Inside a template, layout or snippet, `$this` is a `Point\View\TemplateContext`.

| Helper | Purpose |
| --- | --- |
| `$this->layout('default')` | Wrap the page in `layouts/default.php`. |
| `$this->snippet('header', ['title' => 'Override'])` | Render `snippets/header.php` with current data plus overrides. |
| `$this->start('sidebar')` / `$this->end()` | Capture a section. `startSection()` / `endSection()` are aliases. |
| `$this->section('sidebar', '<aside>empty</aside>')` | Render captured section content or a default. |
| `$this->url('article', ['slug' => 'hello'])` | Generate a URL through the configured generator. |
| `$this->get('title', 'Untitled')`, `$this->has('title')`, `$this->all()` | Access template variables as `ViewValue` objects. |
| `$this->e($value)`, `$this->value($value)` | Escape or wrap an ad-hoc value. |

## Layouts

Declare one layout from the page template. It defaults to `layouts/<name>.php` and receives rendered output as `$content`:

```php
<?php $this->layout('default'); ?>
<h1><?= $title->esc() ?></h1>
```

```php
<!-- layouts/default.php -->
<!doctype html>
<html>
<head><title><?= $title->esc() ?></title></head>
<body>
    <?= $content->raw() ?>
    <?= $this->section('sidebar') ?>
</body>
</html>
```

A declared layout wins over the constructor's `defaultLayout`; an empty name opts out. `content` is reserved for layout output. Layouts and snippets cannot declare another layout. Namespaces are preserved: `admin::default` resolves inside the `admin` namespace.

## Snippets

```php
<?= $this->snippet('header') ?>
<?= $this->snippet('card', ['title' => 'Override']) ?>
```

Snippets resolve under `snippets/`, inherit the current template data, and share the active section registry. Template nesting is limited to 64 snippet calls.

## Sections

```php
<?php $this->start('sidebar'); ?>
<aside><?= $title->esc() ?></aside>
<?php $this->end(); ?>
```

Sections live for one render only. Finish a section in the same template that started it; the last completed section with a name wins inside that render. Section content is raw markup, so never place untrusted strings in it.

## Namespaces

```php
use Point\View\TemplateResolver;
use Point\View\View;

$resolver = new TemplateResolver(
    [__DIR__ . '/templates'],
    [
        'admin' => __DIR__ . '/admin/templates',
        'blog' => [__DIR__ . '/blog/templates', __DIR__ . '/blog/overrides'],
    ],
);

$view = new View($resolver);
$html = $view->renderToString('admin::dashboard', $data);
```

Names and namespace identifiers are restricted to safe characters. Prefixes are applied without losing the namespace: `$this->snippet('admin::nav')` resolves within `admin`. See [escaping and security](escaping.md) for path rules.
