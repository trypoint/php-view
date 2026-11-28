<?php

declare(strict_types=1);

namespace Point\View\Tests;

use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Point\View\EscapeContext;
use Point\View\Exception\UnsupportedValueException;
use Point\View\Tests\Support\Suit;
use Point\View\ViewValue;

final class ViewValueTest extends TestCase
{
    public function testOfWrapsScalars(): void
    {
        $value = ViewValue::of('hello');

        self::assertSame('hello', $value->value());
        self::assertSame(EscapeContext::Html, $value->context());
    }

    public function testOfReturnsExistingInstancesUnchanged(): void
    {
        $value = ViewValue::of('hello', EscapeContext::Url);

        self::assertSame($value, ViewValue::of($value));
    }

    public function testEscEscapesForHtmlByDefault(): void
    {
        self::assertSame('&lt;b&gt;', ViewValue::of('<b>')->esc());
    }

    public function testEscAcceptsAnExplicitContext(): void
    {
        self::assertSame('a%20b', ViewValue::of('a b')->esc(EscapeContext::Url));
    }

    public function testWithContextChangesTheDefaultContext(): void
    {
        $value = ViewValue::of('a b')->withContext(EscapeContext::Url);

        self::assertSame(EscapeContext::Url, $value->context());
        self::assertSame('a%20b', $value->esc());
        self::assertSame('a b', (string) $value->value());
    }

    public function testRawReturnsUnescapedMarkup(): void
    {
        self::assertSame('<b>trusted</b>', ViewValue::of('<b>trusted</b>')->raw());
    }

    public function testAttributeEscaping(): void
    {
        self::assertSame('&quot;x&quot;&#96;', ViewValue::of('"x"`')->attr());
    }

    public function testUrlEncoding(): void
    {
        self::assertSame('a%2Fb%3Fc', ViewValue::of('a/b?c')->url());
    }

    public function testCssEscaping(): void
    {
        self::assertSame('red\\3b ', ViewValue::of('red;')->css());
    }

    public function testJavascriptEscaping(): void
    {
        self::assertSame('"\u003Cb\u003E"', ViewValue::of('<b>')->js());
    }

    public function testJsonEncoding(): void
    {
        self::assertSame('["<b>","café"]', ViewValue::of(['<b>', 'café'])->json(JSON_UNESCAPED_UNICODE));
    }

    public function testJsonEncodingFailureIsWrapped(): void
    {
        $this->expectException(UnsupportedValueException::class);

        ViewValue::of("\xB1\x31")->json();
    }

    public function testExcerptPreservesWordsByDefault(): void
    {
        self::assertSame('The quick…', ViewValue::of('The quick brown fox')->excerpt(12)->raw());
    }

    public function testExcerptCanCutMidWord(): void
    {
        self::assertSame('abcdef...', ViewValue::of('abcdefghij')->excerpt(6, '...', false)->raw());
    }

    public function testExcerptKeepsShortTextUnchanged(): void
    {
        self::assertSame('short', ViewValue::of('short')->excerpt(150)->raw());
    }

    public function testExcerptNormalisesWhitespace(): void
    {
        self::assertSame('a b c', ViewValue::of("  a\n\tb   c  ")->excerpt(150)->raw());
    }

    public function testExcerptWithZeroLengthIsEmpty(): void
    {
        self::assertSame('', ViewValue::of('anything')->excerpt(0)->raw());
    }

    public function testExcerptRejectsNegativeLength(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ViewValue::of('anything')->excerpt(-1);
    }

    public function testExcerptKeepsTheEscapingContext(): void
    {
        $value = ViewValue::of('a b c', EscapeContext::Url)->excerpt(5);

        self::assertSame(EscapeContext::Url, $value->context());
        self::assertSame('a%20b%20c', $value->esc());
    }

    public function testUpperAndLowerUseMultibyteCaseMapping(): void
    {
        self::assertSame('ÉCOLE', ViewValue::of('école')->upper()->raw());
        self::assertSame('école', ViewValue::of('ÉCOLE')->lower()->raw());
    }

    public function testTrim(): void
    {
        self::assertSame('x', ViewValue::of('  x  ')->trim()->raw());
    }

    public function testTransformationsAreImmutable(): void
    {
        $original = ViewValue::of('  hello  ');
        $trimmed = $original->trim();

        self::assertSame('  hello  ', $original->raw());
        self::assertSame('hello', $trimmed->raw());
        self::assertNotSame($original, $trimmed);
    }

    public function testOrUsesFallbackForEmptyValues(): void
    {
        self::assertSame('fallback', ViewValue::of(null)->or('fallback')->raw());
        self::assertSame('fallback', ViewValue::of('')->or('fallback')->raw());
        self::assertSame('kept', ViewValue::of('kept')->or('fallback')->raw());
    }

    public function testLengthCountsCharacters(): void
    {
        self::assertSame(5, ViewValue::of('héllo')->length());
    }

    public function testEmptinessChecks(): void
    {
        self::assertTrue(ViewValue::of(null)->isEmpty());
        self::assertTrue(ViewValue::of('')->isEmpty());
        self::assertTrue(ViewValue::of([])->isEmpty());
        self::assertFalse(ViewValue::of('0')->isEmpty());
        self::assertTrue(ViewValue::of(null)->isNull());
        self::assertFalse(ViewValue::of('')->isNull());
        self::assertFalse(ViewValue::of('0')->isTruthy());
        self::assertTrue(ViewValue::of('1')->isTruthy());
    }

    public function testImplicitStringConversionEscapes(): void
    {
        self::assertSame('&lt;script&gt;', (string) ViewValue::of('<script>'));
        self::assertSame('&lt;script&gt;', ViewValue::of('<script>') . '');
    }

    public function testNullAndBooleansStringify(): void
    {
        self::assertSame('', ViewValue::of(null)->raw());
        self::assertSame('1', ViewValue::of(true)->raw());
        self::assertSame('', ViewValue::of(false)->raw());
    }

    public function testNumbersStringify(): void
    {
        self::assertSame('42', ViewValue::of(42)->raw());
        self::assertSame('1.5', ViewValue::of(1.5)->raw());
    }

    public function testBackedEnumsStringify(): void
    {
        self::assertSame('hearts', ViewValue::of(Suit::Hearts)->raw());
        self::assertSame('spades', ViewValue::of(Suit::Spades)->esc());
    }

    public function testDatesUseAtomFormat(): void
    {
        $date = new DateTimeImmutable('2026-11-27 10:00:00+00:00');

        self::assertSame('2026-11-27T10:00:00+00:00', ViewValue::of($date)->raw());
    }

    public function testStringableObjectsAreSupported(): void
    {
        $stringable = new class () implements \Stringable {
            public function __toString(): string
            {
                return '<ok>';
            }
        };

        self::assertSame('&lt;ok&gt;', ViewValue::of($stringable)->esc());
    }

    public function testArraysCannotBeRenderedAsStrings(): void
    {
        $this->expectException(UnsupportedValueException::class);
        $this->expectExceptionMessage('array');

        ViewValue::of(['a' => 1])->raw();
    }

    public function testObjectsCannotBeRenderedAsStrings(): void
    {
        $this->expectException(UnsupportedValueException::class);

        ViewValue::of(new \stdClass())->esc();
    }
}
