<?php

declare(strict_types=1);

namespace Point\View\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Point\View\EscapeContext;
use Point\View\Escaper;

final class EscaperTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function xssPayloads(): iterable
    {
        yield 'script tag' => ['<script>alert(1)</script>', '&lt;script&gt;alert(1)&lt;/script&gt;'];
        yield 'attribute break out' => ['"><img src=x onerror=alert(1)>', '&quot;&gt;&lt;img src=x onerror=alert(1)&gt;'];
        yield 'single quote' => ["' onmouseover='alert(1)", '&#039; onmouseover=&#039;alert(1)'];
        yield 'ampersand' => ['a & b', 'a &amp; b'];
        yield 'already encoded' => ['&lt;b&gt;', '&amp;lt;b&amp;gt;'];
        yield 'null byte' => ["a\0b", "a\0b"];
    }

    #[DataProvider('xssPayloads')]
    public function testHtmlEscapingNeutralisesPayloads(string $input, string $expected): void
    {
        self::assertSame($expected, Escaper::html($input));
    }

    public function testHtmlEscapingUsesHtml5EntitiesAndUtf8(): void
    {
        self::assertSame('café &#039;quoted&#039;', Escaper::html("café 'quoted'"));
    }

    public function testHtmlEscapingSubstitutesInvalidUtf8(): void
    {
        $escaped = Escaper::html("valid \xC3\x28 invalid");

        self::assertStringContainsString('valid', $escaped);
        self::assertStringContainsString('invalid', $escaped);
        self::assertStringNotContainsString("\xC3", $escaped);
    }

    public function testAttributeEscapingAlsoEncodesBackticks(): void
    {
        self::assertSame('&#96; onload=&#96;x&#96;', Escaper::attribute('` onload=`x`'));
    }

    public function testUrlEncodingEncodesReservedCharacters(): void
    {
        self::assertSame('a%20b%2Fc%3Fd%3De', Escaper::url('a b/c?d=e'));
    }

    public function testUrlEncodingEncodesUtf8Bytes(): void
    {
        self::assertSame('caf%C3%A9', Escaper::url('café'));
    }

    public function testCssEscapingHexEscapesUnsafeCharacters(): void
    {
        self::assertSame('red\\3b \\20 background\\3a \\20 url\\28 x\\29 ', Escaper::css('red; background: url(x)'));
    }

    public function testCssEscapingKeepsSafeCharacters(): void
    {
        self::assertSame('grid-template_1', Escaper::css('grid-template_1'));
    }

    public function testJavascriptEncodesScriptBreakingCharacters(): void
    {
        self::assertSame(
            '"\u003C\/script\u003E\u0027\u0022\u0026"',
            Escaper::javascript('</script>\'"&'),
        );
    }

    public function testJavascriptEncodesStructuredData(): void
    {
        self::assertSame('{"id":7,"name":"Ada"}', Escaper::javascript(['id' => 7, 'name' => 'Ada']));
    }

    public function testEscapeDispatchesOnContext(): void
    {
        self::assertSame('&lt;b&gt;', Escaper::escape('<b>', EscapeContext::Html));
        self::assertSame('&#96;', Escaper::escape('`', EscapeContext::Attribute));
        self::assertSame('a%20b', Escaper::escape('a b', EscapeContext::Url));
        self::assertSame('a\\20 b', Escaper::escape('a b', EscapeContext::Css));
        self::assertSame('"x"', Escaper::escape('x', EscapeContext::JavaScript));
    }

    public function testEscapeDefaultsToHtml(): void
    {
        self::assertSame('&lt;i&gt;', Escaper::escape('<i>'));
    }
    public function testCssEscapesUnicodeCodePointsAndReplacesInvalidInput(): void
    {
        self::assertSame('\e9 \20 \219 \1f642 ', Escaper::css("é ș🙂"));
        self::assertSame('A\fffd \fffd Z', Escaper::css("A\xFF\0Z"));
    }

}
