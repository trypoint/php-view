<?php

declare(strict_types=1);

namespace Point\View;

use Point\View\Buffer\RenderBuffer;
use Point\View\Exception\ViewException;

/**
 * Named sections captured by a template and read by its layout.
 *
 * A registry lives for exactly one render call, so section content never leaks
 * between requests.
 */
final class SectionRegistry
{
    /** @var array<string, string> */
    private array $sections = [];

    /** @var list<array{name: string, buffer: RenderBuffer}> */
    private array $open = [];

    public function start(string $name): void
    {
        self::assertName($name);

        $this->open[] = ['name' => $name, 'buffer' => RenderBuffer::start()];
    }

    public function end(): void
    {
        if ($this->open === []) {
            throw new ViewException('Cannot end a section without starting one.');
        }

        $section = $this->open[array_key_last($this->open)];
        $this->sections[$section['name']] = $section['buffer']->finish();
        array_pop($this->open);
    }

    /**
     * Capture a section from a callable, without manual buffer handling.
     *
     * @param callable(): void $render
     */
    public function capture(string $name, callable $render): void
    {
        self::assertName($name);
        $this->sections[$name] = RenderBuffer::capture($render);
    }

    public function set(string $name, string $content): void
    {
        self::assertName($name);
        $this->sections[$name] = $content;
    }

    public function has(string $name): bool
    {
        return isset($this->sections[$name]);
    }

    public function render(string $name, string $default = ''): string
    {
        return $this->sections[$name] ?? $default;
    }

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        return $this->sections;
    }

    public function clear(): void
    {
        $this->sections = [];
    }

    /**
     * @return list<string>
     */
    public function openSections(): array
    {
        return array_column($this->open, 'name');
    }

    /** @internal The enclosing render buffer is responsible for output cleanup. */
    public function discardOpenSections(int $depth): void
    {
        $this->open = array_slice($this->open, 0, $depth);
    }

    private static function assertName(string $name): void
    {
        if (preg_match('#^[A-Za-z_][A-Za-z0-9_.-]*$#D', $name) !== 1) {
            throw new ViewException(sprintf(
                'Invalid section name "%s": use letters, digits, underscore, dot and dash, starting with a letter or underscore.',
                addcslashes($name, "\0..\37\177"),
            ));
        }
    }
}
