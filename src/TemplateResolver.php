<?php

declare(strict_types=1);

namespace Point\View;

use InvalidArgumentException;
use Point\View\Exception\InvalidTemplateNameException;
use Point\View\Exception\TemplateNotFoundException;
use Point\View\Exception\ViewException;

/**
 * Resolves template names to absolute file paths inside configured roots.
 *
 * Resolution is deliberately strict:
 *
 *  - only relative names made of safe characters are accepted;
 *  - `..`, absolute paths, drive letters and stream wrappers are rejected;
 *  - the resolved real path must stay inside the root it was found in, which
 *    also blocks symlinks escaping the template directory;
 *  - only readable regular files are returned.
 *
 * Instances are immutable: the `with*` methods return configured copies.
 */
final class TemplateResolver
{
    private const NAME_PATTERN = '#^[A-Za-z0-9_][A-Za-z0-9_./-]*$#';

    private const MAX_NAME_LENGTH = 255;

    /** @var list<string> */
    private array $paths;

    /** @var array<string, list<string>> */
    private array $namespaces;

    private string $extension;

    /**
     * @param list<string> $paths
     * @param array<string, string|list<string>> $namespaces
     */
    public function __construct(array $paths = [], array $namespaces = [], string $extension = 'php')
    {
        $normalisedPaths = [];
        foreach ($paths as $path) {
            $normalisedPaths[] = self::normaliseRoot($path);
        }

        $normalisedNamespaces = [];
        foreach ($namespaces as $namespace => $namespacePaths) {
            self::assertValidNamespace($namespace);
            foreach (is_array($namespacePaths) ? $namespacePaths : [$namespacePaths] as $path) {
                $normalisedNamespaces[$namespace][] = self::normaliseRoot($path);
            }
        }

        if ($normalisedPaths === [] && $normalisedNamespaces === []) {
            throw new InvalidArgumentException('At least one template path or namespace path is required.');
        }

        $this->paths = $normalisedPaths;
        $this->namespaces = $normalisedNamespaces;
        $this->extension = self::normaliseExtension($extension);
    }

    /**
     * @param list<string> $paths
     */
    public static function create(array $paths, string $extension = 'php'): self
    {
        return new self($paths, [], $extension);
    }

    /**
     * @return list<string>
     */
    public function paths(): array
    {
        return $this->paths;
    }

    /**
     * @return array<string, list<string>>
     */
    public function namespaces(): array
    {
        return $this->namespaces;
    }

    public function extension(): string
    {
        return $this->extension;
    }

    public function withPath(string $path): self
    {
        $clone = clone $this;
        $clone->paths = [...$this->paths, self::normaliseRoot($path)];

        return $clone;
    }

    public function withNamespace(string $namespace, string $path): self
    {
        self::assertValidNamespace($namespace);

        $clone = clone $this;
        $clone->namespaces = $this->namespaces;
        $clone->namespaces[$namespace][] = self::normaliseRoot($path);

        return $clone;
    }

    public function withExtension(string $extension): self
    {
        $clone = clone $this;
        $clone->extension = self::normaliseExtension($extension);

        return $clone;
    }

    /**
     * Resolve a template name such as `home`, `pages/about` or `admin::dashboard`.
     *
     * @throws InvalidTemplateNameException when the name is unsafe or uses an unknown namespace
     * @throws TemplateNotFoundException when no root contains the template
     */
    public function resolve(string $template): string
    {
        [$namespace, $relative] = $this->split($template);
        self::assertValidName($relative);

        $roots = $namespace === null
            ? $this->paths
            : $this->namespaces[$namespace] ?? throw new InvalidTemplateNameException(
                $template,
                sprintf('the namespace "%s" is not registered', $namespace),
            );

        clearstatcache(true);
        $searched = [];
        foreach ($roots as $root) {
            $candidate = $root . '/' . $relative . '.' . $this->extension;
            $searched[] = $candidate;

            if (!is_file($candidate)) {
                continue;
            }

            $real = realpath($candidate);
            if ($real === false) {
                continue;
            }

            $real = self::normalise($real);

            if (!self::isInside($real, $root) || !is_readable($real)) {
                continue;
            }

            return $real;
        }

        throw new TemplateNotFoundException($template, $searched);
    }

    /**
     * Whether a template can be resolved without throwing.
     */
    public function exists(string $template): bool
    {
        try {
            $this->resolve($template);
        } catch (ViewException) {
            return false;
        }

        return true;
    }

    /**
     * Validate a relative template name, ignoring namespaces.
     *
     * @throws InvalidTemplateNameException
     */
    public static function assertValidName(string $name): void
    {
        if ($name === '') {
            throw new InvalidTemplateNameException($name, 'the name is empty');
        }

        if (strlen($name) > self::MAX_NAME_LENGTH) {
            throw new InvalidTemplateNameException($name, 'the name is longer than 255 bytes');
        }

        if (str_contains($name, "\0")) {
            throw new InvalidTemplateNameException($name, 'the name contains a null byte');
        }

        if (str_contains($name, '\\')) {
            throw new InvalidTemplateNameException($name, 'backslashes are not allowed');
        }

        if (str_contains($name, ':')) {
            throw new InvalidTemplateNameException($name, 'colons are not allowed');
        }

        if (preg_match(self::NAME_PATTERN, $name) !== 1) {
            throw new InvalidTemplateNameException($name, 'only letters, digits, underscore, dash, dot and slash are allowed');
        }

        if (str_ends_with($name, '/') || str_ends_with($name, '.')) {
            throw new InvalidTemplateNameException($name, 'the name must end with a template identifier');
        }

        foreach (explode('/', $name) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new InvalidTemplateNameException($name, 'empty, "." and ".." path segments are not allowed');
            }
        }
    }

    /**
     * @return array{0: string|null, 1: string}
     */
    private function split(string $template): array
    {
        if (!str_contains($template, '::')) {
            return [null, $template];
        }

        $parts = explode('::', $template, 2);
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            throw new InvalidTemplateNameException($template, 'the namespace separator must join a namespace and a template name');
        }

        return [$parts[0], $parts[1]];
    }

    private static function assertValidNamespace(string $namespace): void
    {
        if (preg_match('#^[A-Za-z_][A-Za-z0-9_-]*$#', $namespace) !== 1) {
            throw new InvalidArgumentException(sprintf(
                'Invalid template namespace "%s": use letters, digits, underscore and dash, starting with a letter or underscore.',
                $namespace,
            ));
        }
    }

    private static function normaliseExtension(string $extension): string
    {
        $extension = ltrim(trim($extension), '.');

        if ($extension === '' || preg_match('#^[A-Za-z0-9]+$#', $extension) !== 1) {
            throw new InvalidArgumentException(sprintf('Invalid template extension "%s".', $extension));
        }

        return $extension;
    }

    private static function normaliseRoot(string $path): string
    {
        if ($path === '') {
            throw new InvalidArgumentException('Template paths must not be empty.');
        }

        $real = realpath($path);
        if ($real === false || !is_dir($real)) {
            throw new InvalidArgumentException(sprintf(
                'Template path "%s" does not exist or is not a directory.',
                $path,
            ));
        }

        return self::normalise($real);
    }

    private static function normalise(string $path): string
    {
        $normalised = str_replace('\\', '/', $path);
        $trimmed = rtrim($normalised, '/');

        if ($trimmed === '') {
            return '/';
        }

        if (preg_match('#^[A-Za-z]:$#', $trimmed) === 1) {
            return $trimmed . '/';
        }

        return $trimmed;
    }

    private static function isInside(string $file, string $root): bool
    {
        $root = rtrim($root, '/');

        return $file === $root || str_starts_with($file, $root . '/');
    }
}
