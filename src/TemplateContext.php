<?php

declare(strict_types=1);

namespace Point\View;

use InvalidArgumentException;
use Point\View\Exception\ViewException;

/**
 * The `$this` object available inside every template, layout and snippet.
 *
 * Templates never receive framework internals: `$this` exposes only context
 * helpers, and view data arrives as escaped-on-demand {@see ViewValue} objects.
 *
 *     <?php $this->layout('default'); ?>
 *     <?= $this->snippet('header') ?>
 *     <?= $this->section('sidebar') ?>
 *     <a href="<?= $this->value($this->url('home'))->attr() ?>">Home</a>
 */
final class TemplateContext
{
    /** @var array<string, mixed> */
    private readonly array $data;

    /** @var array<string, ViewValue> */
    private array $values;

    private ?string $layout = null;

    private readonly int $sectionDepth;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        array $data,
        private readonly SectionRegistry $sections,
        private readonly View $view,
        private readonly bool $layoutAllowed,
    ) {
        $escapeContext = $view->defaultContext();
        $values = [];
        foreach ($data as $name => $value) {
            self::assertVariableName($name);
            $values[$name] = ViewValue::of($value, $escapeContext);
        }

        $this->data = $data;
        $this->values = $values;
        $this->sectionDepth = count($sections->openSections());
    }

    /** @internal */
    public static function assertVariableName(string|int $name): void
    {
        if (!is_string($name) || preg_match('#^[A-Za-z_][A-Za-z0-9_]*$#D', $name) !== 1
            || match (strtolower($name)) {
                'this', 'globals', '__path', '__data' => true,
                default => false,
            }
        ) {
            throw new InvalidArgumentException(sprintf('Invalid or reserved template variable name "%s".', addcslashes((string) $name, "\0..\37\177")));
        }
    }

    /** @internal */
    public function assertSectionsClosed(): void
    {
        if (count($this->sections->openSections()) !== $this->sectionDepth) {
            throw new ViewException('Every section started in a template must end in the same template.');
        }
    }

    /** @internal */
    public function discardOpenSections(): void
    {
        $this->sections->discardOpenSections($this->sectionDepth);
    }

    /**
     * Declare the layout wrapping this template.
     *
     * Names are resolved relative to the configured layout prefix, so
     * `$this->layout('default')` loads `layouts/default.php` by default.
     * An empty name opts out of the configured default layout for this render.
     *
     * @throws ViewException when called from a layout or a snippet, where a second wrap is not allowed
     */
    public function layout(string $name): void
    {
        if (!$this->layoutAllowed) {
            throw new ViewException('Layouts can only be declared by a template, not by a layout or snippet.');
        }

        $this->layout = $name;
    }

    /**
     * The layout explicitly declared by the template, if any.
     */
    public function declaredLayout(): ?string
    {
        return $this->layout;
    }

    /**
     * Read a template variable as a view value.
     */
    public function get(string $name, mixed $default = null): ViewValue
    {
        return $this->values[$name] ?? ViewValue::of($default, $this->view->defaultContext());
    }

    public function has(string $name): bool
    {
        return array_key_exists($name, $this->values);
    }

    /**
     * All template variables as view values.
     *
     * @return array<string, ViewValue>
     */
    public function all(): array
    {
        return $this->values;
    }

    /**
     * Escape using the existing wrapper context or the configured default (HTML by default).
     */
    public function e(mixed $value): string
    {
        return ViewValue::of($value, $this->view->defaultContext())->esc();
    }

    /**
     * Alias of {@see self::e()}.
     */
    public function escape(mixed $value): string
    {
        return $this->e($value);
    }

    /**
     * Wrap a value so fluent transformations can be chained.
     */
    public function value(mixed $value): ViewValue
    {
        return ViewValue::of($value, $this->view->defaultContext());
    }

    /**
     * Render a named section captured by the template, or the default markup.
     */
    public function section(string $name, string $default = ''): string
    {
        return $this->sections->render($name, $default);
    }

    /**
     * Start capturing a section.
     */
    public function start(string $name): void
    {
        $this->sections->start($name);
    }

    /**
     * Alias of {@see self::start()}.
     */
    public function startSection(string $name): void
    {
        $this->sections->start($name);
    }

    /**
     * Stop capturing the innermost open section.
     */
    public function end(): void
    {
        if (count($this->sections->openSections()) === $this->sectionDepth) {
            throw new ViewException('Cannot end a section without starting one in the same template.');
        }

        $this->sections->end();
    }

    /**
     * Alias of {@see self::end()}.
     */
    public function endSection(): void
    {
        $this->end();
    }

    /**
     * Render a snippet with the current template data plus overrides.
     *
     * @param array<string, mixed> $data
     */
    public function snippet(string $name, array $data = []): string
    {
        return $this->view->renderSnippet($name, array_merge($this->data, $data), $this->sections);
    }

    /**
     * Generate a URL for a named route. Escape the result for its output context.
     *
     * Parameters use string keys and string, integer or float values (including wrapped values).
     *
     * @param array<array-key, mixed> $params
     */
    public function url(string $name, array $params = [], bool $absolute = false): string
    {
        $generator = $this->view->urlGenerator();

        if ($generator === null) {
            throw new ViewException(
                'No URL generator is configured. Pass a urlGenerator closure to ' . View::class . ' to use $this->url().',
            );
        }

        $normalised = [];
        foreach ($params as $key => $value) {
            $value = $value instanceof ViewValue ? $value->value() : $value;
            if (!is_string($key) || (!is_string($value) && !is_int($value) && !is_float($value))) {
                throw new InvalidArgumentException('URL parameters must have string keys and string, integer or float values.');
            }

            $normalised[$key] = (string) $value;
        }

        return $generator($name, $normalised, $absolute);
    }

    /**
     * The wrapped variables extracted into the template scope.
     *
     * @internal
     *
     * @return array<string, ViewValue>
     */
    public function variables(): array
    {
        return $this->values;
    }

    /**
     * The raw template data, used internally to render snippets.
     *
     * @internal
     *
     * @return array<string, mixed>
     */
    public function data(): array
    {
        return $this->data;
    }
}
