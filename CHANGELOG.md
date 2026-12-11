# Changelog

All notable changes to Point PHP-View are documented here.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.1.1] - 2026-12-11

- Preserve literal backslashes in canonical Unix template paths so distinct directories stay distinct during containment checks.
- Document how to use wrapped values in conditions, escape nested data, and select the correct output context.
- Normalize supported URL parameters before generation and escape generated URLs in template examples.
- Escape Unicode values in CSS and reject control characters in template identifiers.
- Reject overlapping captures from different Fibers and suppress explicit flushes of renderer-owned buffers.
- Disable checkout credential persistence in CI.

## [0.1.0] - 2026-11-30

First stable release. The runtime, dependencies and frozen public API match v0.1.0-rc.1.

### Known limitations

- Windows rendering still incurs filesystem lookup costs for freshness and containment.
- Shared-hosting compatibility remains unverified.

## [0.1.0-rc.1] - 2026-11-30

- Documented the release candidate's frozen public API and production error-handling guidance.

### Known limitations

- Windows rendering still incurs filesystem lookup costs for freshness and containment.
- Shared-hosting compatibility has yet to be verified on a shared host.

## [0.1.0-beta.1] - 2026-11-28

- Clarified that attribute escaping requires quoted HTML attributes and that implicit string conversion uses the value's escape context.

### Known limitations

- Windows minimal renders still incur per-lookup filesystem freshness and containment costs.

## [0.1.0-alpha.2] - 2026-11-28

- Consolidated public usage and security guidance into the README.
- Moved runnable demos to the independent consumer and kept the rendering fixtures in the test suite.
- Simplified resolver configuration copies and namespace splitting.

### Known limitations

- Windows minimal renders still incur per-lookup filesystem freshness and containment costs. The alpha.1 to alpha.2 benchmark did not show a consistent latency improvement.

## [0.1.0-alpha.1] - 2026-11-28

Initial public alpha. Requires PHP `>= 8.4.27` with `ext-mbstring`.

### Added

- `Point\View\View` rendering native PHP templates to strings, PSR-7 response bodies and PSR-17 responses.
- Automatic wrapping of template data in immutable `Point\View\ViewValue` objects.
- Fluent value transformations: `excerpt()`, `upper()`, `lower()`, `trim()`, `or()`, `withContext()`.
- Context-aware escaping for HTML, attributes, JavaScript, CSS and URLs, plus explicit `raw()` output.
- Escaped-by-default string conversion for `ViewValue`.
- Layouts with `$this->layout()`, optional default layouts and reserved `content` variable.
- Snippets with data overrides and nested snippet rendering.
- Per-render sections with `$this->start()`/`$this->end()` and `$this->section()` defaults.
- Template namespaces (`admin::dashboard`) and multiple search roots.
- Hardened `Point\View\TemplateResolver`: name whitelisting, traversal rejection, realpath containment and symlink escape protection.
- Output buffering isolation through `Point\View\Buffer\RenderBuffer`.
- Structured exceptions: `ViewException`, `TemplateNotFoundException`, `InvalidTemplateNameException`, `RenderException`, `UnsupportedValueException`.
- Optional Point Framework integration through `Point\View\Integration\ViewMiddleware` (PSR-15).
- PHPUnit 13 test suite covering rendering, escaping, security, PSR interoperability and the middleware.
- PHPStan level 8 and PHP-CS-Fixer configuration, GitHub Actions CI for PHP 8.4 and 8.5.
- Standalone and Point Framework examples.
- Documentation for architecture, security, PSR interoperability and Point integration.

### Known limitations

- On Windows, minimal renders are slower than the earlier development snapshot because template resolution checks filesystem freshness and containment on every lookup.
