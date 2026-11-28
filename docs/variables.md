# Template variables

Every top-level value passed to a template becomes a `Point\View\ViewValue`. Transformation methods return new wrappers; referenced objects can still be mutable. `ViewValue` is `Stringable`, and implicit conversion uses its escape context, which defaults to HTML.

```php
<h1><?= $title->esc() ?></h1>
<p><?= $description->excerpt(150)->esc() ?></p>
<?= $content->raw() ?>
```

## Methods

| Method | Result |
| --- | --- |
| `esc(?EscapeContext $context = null)` | Escaped string for the value's context. |
| `attr()`, `js()`, `css()`, `url()` | Encoded output for attribute, script, CSS and URL-component contexts. |
| `json(int $flags = 0)` | JSON payload without HTML escaping. |
| `raw()` | Unescaped string. Use only for trusted markup. |
| `excerpt(int $length = 150, string $suffix = '…', bool $preserveWords = true)` | Whitespace-normalised `ViewValue`. |
| `upper()`, `lower()`, `trim()` | Transformed `ViewValue`. |
| `or(mixed $fallback)` | Fallback `ViewValue` when null, empty string or empty array. |
| `length()`, `isEmpty()`, `isNull()`, `isTruthy()` | Inspectors. |
| `value()` | The underlying raw value. |
| `context()`, `withContext(EscapeContext $context)` | Inspect or rebind the default escaping context. |
| `ViewValue::of(mixed $value, EscapeContext $context = EscapeContext::Html)` | Wrap a value; existing wrappers are returned unchanged. |

## Optional and structured data

Inside a template, `$this` exposes the actual data methods:

```php
<?= $this->get('subtitle', 'Welcome')->esc() ?>
<?= $this->has('subtitle') ? 'yes' : 'no' ?>
<?= $this->value($record)->upper()->esc() ?>
<?= $this->e($unescaped) ?>
```

`get()` returns a `ViewValue` for the supplied default when the name is absent. `e()` and `escape()` wrap and escape a value without adding it to the template data. `all()` returns every variable as a `ViewValue`.

Strings, integers, floats, booleans, `null`, backed enums, `Stringable` objects and `DateTimeInterface` values can be stringified. Arrays and plain objects cannot: read them with `value()` or encode them with `json()` / `js()`. Unsupported values raise `UnsupportedValueException`.

See [escaping](escaping.md) for choosing the right output method.
