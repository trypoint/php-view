<?php

declare(strict_types=1);

namespace Point\View;

use BackedEnum;
use DateTimeInterface;
use InvalidArgumentException;
use JsonException;
use Point\View\Exception\UnsupportedValueException;
use Stringable;

/**
 * An immutable template value.
 *
 * Every variable handed to a template is wrapped in a ViewValue. Templates read
 * the value through explicit, fluent transformations, and any string
 * conversion is escaped for the value's context by default:
 *
 *     <?= $title->esc() ?>
 *     <?= $description->excerpt(150)->esc() ?>
 *     <?= $content->raw() ?>
 *
 * Transformations return new wrappers. Referenced objects can remain mutable.
 */
final readonly class ViewValue implements Stringable
{
    private function __construct(
        private mixed $value,
        private EscapeContext $context = EscapeContext::Html,
    ) {
    }

    /**
     * Wrap a raw value, leaving existing instances untouched.
     */
    public static function of(mixed $value, EscapeContext $context = EscapeContext::Html): self
    {
        if ($value instanceof self) {
            return $value;
        }

        return new self($value, $context);
    }

    /**
     * The raw, unescaped value.
     */
    public function value(): mixed
    {
        return $this->value;
    }

    /**
     * The escaping context used by {@see self::esc()} when none is passed.
     */
    public function context(): EscapeContext
    {
        return $this->context;
    }

    /**
     * A copy of this value bound to a different escaping context.
     */
    public function withContext(EscapeContext $context): self
    {
        return new self($this->value, $context);
    }

    /**
     * Escape the value for the given context or the wrapper's context.
     */
    public function esc(?EscapeContext $context = null): string
    {
        $context ??= $this->context;

        if ($context === EscapeContext::JavaScript) {
            return Escaper::javascript($this->value);
        }

        return Escaper::escape($this->stringValue(), $context);
    }

    /**
     * Escape the value for a quoted HTML attribute.
     */
    public function attr(): string
    {
        return Escaper::attribute($this->stringValue());
    }

    /**
     * Encode the value as a JavaScript literal for a script element.
     */
    public function js(): string
    {
        return Escaper::javascript($this->value);
    }

    /**
     * Escape the value for a CSS declaration.
     */
    public function css(): string
    {
        return Escaper::css($this->stringValue());
    }

    /**
     * Percent-encode the value for use as a URL component.
     */
    public function url(): string
    {
        return Escaper::url($this->stringValue());
    }

    /**
     * Encode the value as JSON without HTML escaping.
     *
     * Use this for machine-readable payloads; use {@see self::js()} for values
     * embedded as literals in a script element.
     */
    public function json(int $flags = 0): string
    {
        try {
            return json_encode($this->value, $flags | JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new UnsupportedValueException(
                sprintf('A value of type %s cannot be encoded as JSON.', get_debug_type($this->value)),
                0,
                $exception,
            );
        }
    }

    /**
     * The unescaped string representation of the value.
     *
     * Only use this for trusted markup that must not be escaped, such as
     * already rendered template content.
     */
    public function raw(): string
    {
        return $this->stringValue();
    }

    /**
     * A whitespace-normalised, length-limited copy of the value.
     */
    public function excerpt(int $length = 150, string $suffix = '…', bool $preserveWords = true): self
    {
        if ($length < 0) {
            throw new InvalidArgumentException('The excerpt length must be zero or greater.');
        }

        $text = $this->stringValue();
        $normalised = preg_replace('/\s+/u', ' ', $text);
        if ($normalised !== null) {
            $text = $normalised;
        }
        $text = trim($text);

        if ($length === 0) {
            return new self('', $this->context);
        }

        if (mb_strlen($text, 'UTF-8') <= $length) {
            return new self($text, $this->context);
        }

        $excerpt = mb_substr($text, 0, $length, 'UTF-8');

        if ($preserveWords) {
            $lastSpace = mb_strrpos($excerpt, ' ', 0, 'UTF-8');
            if ($lastSpace !== false && $lastSpace > 0) {
                $excerpt = mb_substr($excerpt, 0, $lastSpace, 'UTF-8');
            }
        }

        $excerpt = rtrim($excerpt);
        if ($excerpt === '') {
            $excerpt = mb_substr($text, 0, $length, 'UTF-8');
        }

        return new self($excerpt . $suffix, $this->context);
    }

    /**
     * An upper-cased copy of the value.
     */
    public function upper(): self
    {
        return new self(mb_strtoupper($this->stringValue(), 'UTF-8'), $this->context);
    }

    /**
     * A lower-cased copy of the value.
     */
    public function lower(): self
    {
        return new self(mb_strtolower($this->stringValue(), 'UTF-8'), $this->context);
    }

    /**
     * A trimmed copy of the value.
     */
    public function trim(): self
    {
        return new self(trim($this->stringValue()), $this->context);
    }

    /**
     * The value itself when present, otherwise the fallback.
     */
    public function or(mixed $fallback): self
    {
        return $this->isEmpty() ? self::of($fallback, $this->context) : $this;
    }

    /**
     * The length of the string representation in UTF-8 characters.
     */
    public function length(): int
    {
        return mb_strlen($this->stringValue(), 'UTF-8');
    }

    /**
     * Whether the value is null, an empty string or an empty array.
     */
    public function isEmpty(): bool
    {
        return $this->value === null || $this->value === '' || $this->value === [];
    }

    public function isNull(): bool
    {
        return $this->value === null;
    }

    public function isTruthy(): bool
    {
        return (bool) $this->value;
    }

    /**
     * Escape the value using the wrapper's context, which defaults to HTML.
     */
    public function __toString(): string
    {
        return $this->esc();
    }

    private function stringValue(): string
    {
        $value = $this->value;

        return match (true) {
            $value === null => '',
            is_string($value) => $value,
            is_bool($value) => $value ? '1' : '',
            is_int($value) => (string) $value,
            is_float($value) => (string) $value,
            $value instanceof BackedEnum => (string) $value->value,
            $value instanceof DateTimeInterface => $value->format(DateTimeInterface::ATOM),
            $value instanceof Stringable => (string) $value,
            default => throw new UnsupportedValueException(sprintf(
                'A value of type %s cannot be rendered as a string. Access structured data with ->value() first.',
                get_debug_type($value),
            )),
        };
    }
}
