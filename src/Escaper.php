<?php

declare(strict_types=1);

namespace Point\View;

use JsonException;
use Point\View\Exception\UnsupportedValueException;

/**
 * Context-aware escaping primitives.
 *
 * Every method is pure and static: escaping never depends on mutable state, so
 * templates can rely on identical output for identical input.
 */
final class Escaper
{
    private const HTML_FLAGS = ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401;

    private const ENCODING = 'UTF-8';

    private function __construct()
    {
    }

    /**
     * Escape a value for HTML text content.
     */
    public static function html(string $value): string
    {
        return htmlspecialchars($value, self::HTML_FLAGS, self::ENCODING);
    }

    /**
     * Escape a value for a quoted HTML attribute.
     *
     * Also encodes backticks for compatibility with existing output.
     */
    public static function attribute(string $value): string
    {
        return str_replace('`', '&#96;', self::html($value));
    }

    /**
     * Percent-encode a value for use as a single URL component.
     */
    public static function url(string $value): string
    {
        return rawurlencode($value);
    }

    /**
     * Escape a value for a CSS declaration using hex escapes.
     */
    public static function css(string $value): string
    {
        if (!mb_check_encoding($value, self::ENCODING)) {
            $value = htmlspecialchars_decode(self::html($value), self::HTML_FLAGS);
        }

        $escaped = preg_replace_callback(
            '/[^a-zA-Z0-9_-]/u',
            static fn (array $match): string => '\\' . dechex($match[0] === "\0" ? 0xFFFD : (int) mb_ord($match[0], self::ENCODING)) . ' ',
            $value,
        );

        return $escaped ?? throw new UnsupportedValueException('CSS escaping failed.');
    }

    /**
     * Encode a JavaScript literal for a script element.
     *
     * The value is JSON encoded, which makes it valid JavaScript and escapes
     * the characters that could otherwise terminate the surrounding script.
     * Use attribute escaping for HTML attributes.
     */
    public static function javascript(mixed $value): string
    {
        try {
            return json_encode(
                $value,
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
            );
        } catch (JsonException $exception) {
            throw new UnsupportedValueException(
                sprintf('A value of type %s cannot be encoded as JavaScript.', get_debug_type($value)),
                0,
                $exception,
            );
        }
    }

    /**
     * Escape an already stringified value for the given context.
     */
    public static function escape(string $value, EscapeContext $context = EscapeContext::Html): string
    {
        return match ($context) {
            EscapeContext::Html => self::html($value),
            EscapeContext::Attribute => self::attribute($value),
            EscapeContext::Url => self::url($value),
            EscapeContext::Css => self::css($value),
            EscapeContext::JavaScript => self::javascript($value),
        };
    }
}
