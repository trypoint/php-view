# Escaping and security

Point PHP-View treats templates as trusted code and template **data** as untrusted. Templates execute with your application's privileges, so deploy template files only from directories you control. No output layer can promise universal security; pick the encoding that matches the output location.

## Output contexts

| Situation | Use |
| --- | --- |
| HTML text | `esc()` |
| Quoted HTML attribute | `attr()` |
| Inline JavaScript literal | `js()` |
| CSS declaration value | `css()` |
| URL path segment or query value | `url()` |
| Machine-readable JSON | `json()` |
| Trusted, already-rendered markup | `raw()` |

`esc()` uses the value's context, which defaults to `EscapeContext::Html`. Pass an explicit case or use `withContext()` when needed. Implicit string conversion calls `esc()`. `raw()` is not sanitised and is the intended way to emit layout and section output.

CSS and URL encoding are contextual helpers: restrict allowed values before placing them in a declaration or complete URL. `js()` emits a JSON literal with HTML-sensitive characters hex-escaped. A JSON encoding failure raises `UnsupportedValueException`.

## Template resolution

Template names are restricted to `A-Z a-z 0-9 _ . - /` after an optional `namespace::` prefix. Names must be 1–255 bytes and cannot contain `..`, `.`, empty segments, backslashes, colons, null bytes, absolute paths, drive letters or stream wrappers.

Each lookup rechecks file existence, readability and canonical containment in a configured root. Symlinks that escape a root are rejected. Control write access to template directories: a filesystem change between lookup and inclusion can still affect the result.

## Render isolation and limits

- Each render gets its own section registry and output capture; sections do not leak between requests.
- `View::share()` is explicit state on the view instance. Do not share request-specific data on a long-lived view.
- A page may declare one layout; layouts and snippets cannot declare another. Nesting is limited to 64 snippet calls.
- PHP errors from a template are wrapped in `RenderException` with the cause preserved. Use production error handling so error pages do not expose application details.
- Keep renderer-owned output buffers intact. Closing or replacing one, or leaving a non-removable buffer open, can prevent recovery. Already emitted output and destroyed caller buffers cannot be restored.
- Filesystem races and deliberately corrupted buffers are outside the documented contract.

Report vulnerabilities privately as described in [SECURITY.md](../SECURITY.md).
