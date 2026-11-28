<?php

declare(strict_types=1);

namespace Point\View;

use Closure;
use InvalidArgumentException;
use Point\View\Buffer\RenderBuffer;
use Point\View\Exception\RenderException;
use Point\View\Exception\ViewException;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Throwable;
use WeakMap;

/**
 * Renders native PHP templates with automatic view-value wrapping.
 *
 * ```php
 * $view = View::fromPaths(__DIR__ . '/templates');
 *
 * $app->get('/', function ($request, $response) use ($view) {
 *     return $view->render($response, 'home', ['title' => 'Hello']);
 * });
 * ```
 *
 * Each render call gets its own section registry, buffer and template context.
 * Shared defaults live on the View instance. PHP output buffering still uses
 * the execution environment's buffer stack.
 */
final class View implements ViewInterface
{
    /** @var array<string, mixed> */
    private array $shared = [];

    /** @var WeakMap<SectionRegistry, int> */
    private WeakMap $snippetDepth;

    /**
     * @param (\Closure(string, array<string, string>, bool): string)|null $urlGenerator
     */
    public function __construct(
        private readonly TemplateResolver $resolver,
        private readonly ?string $defaultLayout = null,
        private readonly string $layoutPrefix = 'layouts/',
        private readonly string $snippetPrefix = 'snippets/',
        private readonly EscapeContext $defaultContext = EscapeContext::Html,
        private readonly ?Closure $urlGenerator = null,
    ) {
        $this->snippetDepth = new WeakMap();
        if ($layoutPrefix !== '' && str_contains($layoutPrefix, '..')) {
            throw new InvalidArgumentException('The layout prefix must not contain "..".');
        }

        if ($snippetPrefix !== '' && str_contains($snippetPrefix, '..')) {
            throw new InvalidArgumentException('The snippet prefix must not contain "..".');
        }
    }

    /**
     * Create a view rooted at one or more template directories.
     */
    public static function fromPaths(string ...$paths): self
    {
        return new self(new TemplateResolver(array_values($paths)));
    }

    /**
     * Render a template and append the output to a PSR-7 response body.
     *
     * @param array<string, mixed> $data
     */
    public function render(ResponseInterface $response, string $template, array $data = []): ResponseInterface
    {
        $body = $response->getBody();

        if (!$body->isWritable()) {
            throw new RenderException('The response body stream is not writable.');
        }

        $output = $this->renderToString($template, $data);
        if ($output === '') {
            return $response;
        }

        if (!$body->isSeekable()) {
            throw new RenderException('The response body stream must be seekable to append output.', $template);
        }

        $length = strlen($output);
        try {
            $body->seek(0, SEEK_END);
            for ($offset = 0; $offset < $length; $offset += $written) {
                $chunk = substr($output, $offset, 8192);
                $written = $body->write($chunk);
                if ($written <= 0 || $written > strlen($chunk)) {
                    throw new RenderException('The response body stream reported an invalid write count.', $template);
                }
            }
        } catch (RenderException $exception) {
            throw $exception;
        } catch (RuntimeException $exception) {
            throw new RenderException('Unable to append output to the response body stream.', $template, $exception);
        }

        return $response->hasHeader('Content-Length') ? $response->withoutHeader('Content-Length') : $response;
    }

    /**
     * Render a template, its layout and every snippet to a string.
     *
     * @param array<string, mixed> $data
     */
    public function renderToString(string $template, array $data = []): string
    {
        return $this->renderTemplate($template, array_merge($this->shared, $data));
    }

    /**
     * Render a template into a fresh PSR-17 response.
     *
     * @param array<string, mixed> $data
     * @param array<string, string|list<string>> $headers
     */
    public function renderResponse(
        ResponseFactoryInterface $factory,
        string $template,
        array $data = [],
        int $status = 200,
        array $headers = [],
    ): ResponseInterface {
        $response = $factory->createResponse($status);

        foreach ($headers as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $this->render($response, $template, $data);
    }

    /**
     * Share a variable with every render performed by this view.
     */
    public function share(string $name, mixed $value): void
    {
        TemplateContext::assertVariableName($name);
        $this->shared[$name] = $value;
    }

    /**
     * @return array<string, mixed>
     */
    public function shared(): array
    {
        return $this->shared;
    }

    public function hasTemplate(string $template): bool
    {
        return $this->resolver->exists($template);
    }

    public function resolver(): TemplateResolver
    {
        return $this->resolver;
    }

    public function defaultLayout(): ?string
    {
        return $this->defaultLayout;
    }

    public function layoutPrefix(): string
    {
        return $this->layoutPrefix;
    }

    public function snippetPrefix(): string
    {
        return $this->snippetPrefix;
    }

    public function defaultContext(): EscapeContext
    {
        return $this->defaultContext;
    }

    /**
     * @return (\Closure(string, array<string, string>, bool): string)|null
     */
    public function urlGenerator(): ?Closure
    {
        return $this->urlGenerator;
    }

    /**
     * Render a snippet inside an existing render.
     *
     * @internal
     *
     * @param array<string, mixed> $data
     */
    public function renderSnippet(string $name, array $data, SectionRegistry $sections): string
    {
        $template = $this->prefixed($this->snippetPrefix, $name);
        $path = $this->resolver->resolve($template);
        $context = new TemplateContext($data, $sections, $this, false);

        $depth = $this->snippetDepth[$sections] ?? 0;
        if ($depth >= 64) {
            throw new RenderException('A template may nest at most 64 snippets.', $template);
        }

        $this->snippetDepth[$sections] = $depth + 1;
        try {
            return $this->renderFile($path, $context, $template);
        } finally {
            if ($depth === 0) {
                unset($this->snippetDepth[$sections]);
            } else {
                $this->snippetDepth[$sections] = $depth;
            }
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderTemplate(string $template, array $data): string
    {
        $sections = new SectionRegistry();
        $path = $this->resolver->resolve($template);
        $context = new TemplateContext($data, $sections, $this, true);

        $output = $this->renderFile($path, $context, $template);

        $layout = $context->declaredLayout() ?? $this->defaultLayout;
        if ($layout === null || $layout === '') {
            return $output;
        }

        $layoutName = $this->prefixed($this->layoutPrefix, $layout);
        $layoutPath = $this->resolver->resolve($layoutName);
        $layoutContext = new TemplateContext(
            array_merge($data, ['content' => $output]),
            $sections,
            $this,
            false,
        );

        return $this->renderFile($layoutPath, $layoutContext, $layoutName);
    }

    private function renderFile(string $path, TemplateContext $context, string $template): string
    {
        try {
            return $this->evaluate($path, $context);
        } catch (ViewException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new RenderException(
                sprintf('Template "%s" failed: %s', $template, $exception->getMessage()),
                $template,
                $exception,
            );
        }
    }

    private function evaluate(string $path, TemplateContext $context): string
    {
        $data = $context->variables();

        try {
            return RenderBuffer::capture(function () use ($path, $data, $context): void {
                (function (string $__path, array $__data): void {
                    extract($__data, EXTR_SKIP);
                    include $__path;
                })->call($context, $path, $data);
                $context->assertSectionsClosed();
            });
        } finally {
            $context->discardOpenSections();
        }
    }

    /**
     * Prefix a template name, keeping namespace prefixes intact.
     */
    private function prefixed(string $prefix, string $name): string
    {
        $namespace = '';
        $relative = $name;

        if (str_contains($name, '::')) {
            [$namespace, $relative] = explode('::', $name, 2);
            $namespace .= '::';
        }

        TemplateResolver::assertValidName($relative);

        if ($prefix !== '' && !str_starts_with($relative, $prefix)) {
            $relative = $prefix . $relative;
        }

        return $namespace . $relative;
    }
}
