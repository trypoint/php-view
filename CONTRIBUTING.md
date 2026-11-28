# Contributing

Keep changes small, focused and relevant to the existing API. This is a small native PHP rendering library, not a framework or CMS. Avoid new layers, dependencies or speculative features without a clear functional requirement.

## Setup

```bash
composer install
```

Use PHP 8.4.27 or later with `ext-mbstring`.

## Checks

```bash
composer cs:check
composer stan
composer test
```

Add or update tests for behavior changes. Keep public documentation concise and aligned with the implemented signatures. Internal phase records stay in `docs/development/` and are not public documentation.

Point Framework integration is optional. Do not modify the Point Framework repository to make a change here.

Report security issues privately as described in [SECURITY.md](SECURITY.md).
