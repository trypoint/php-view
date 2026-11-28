<?php

declare(strict_types=1);

namespace Point\View\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Point\View\Exception\ViewException;
use Point\View\SectionRegistry;

final class SectionRegistryTest extends TestCase
{
    public function testStartAndEndCaptureContent(): void
    {
        $sections = new SectionRegistry();

        $sections->start('sidebar');
        echo '<aside>side</aside>';
        $sections->end();

        self::assertTrue($sections->has('sidebar'));
        self::assertSame('<aside>side</aside>', $sections->render('sidebar'));
    }

    public function testNestedSectionsCaptureIndependently(): void
    {
        $sections = new SectionRegistry();

        $sections->start('outer');
        echo 'a';
        $sections->start('inner');
        echo 'b';
        $sections->end();
        echo 'c';
        $sections->end();

        self::assertSame('b', $sections->render('inner'));
        self::assertSame('ac', $sections->render('outer'));
        self::assertSame([], $sections->openSections());
    }

    public function testRenderReturnsTheDefaultForUnknownSections(): void
    {
        $sections = new SectionRegistry();

        self::assertSame('<aside>empty</aside>', $sections->render('sidebar', '<aside>empty</aside>'));
        self::assertSame('', $sections->render('sidebar'));
    }

    public function testCaptureUsesACallable(): void
    {
        $sections = new SectionRegistry();

        $sections->capture('footer', static function (): void {
            echo 'foot';
        });

        self::assertSame('foot', $sections->render('footer'));
    }

    public function testSetAndClear(): void
    {
        $sections = new SectionRegistry();
        $sections->set('a', '1');
        $sections->set('b', '2');

        self::assertSame(['a' => '1', 'b' => '2'], $sections->all());

        $sections->clear();

        self::assertFalse($sections->has('a'));
        self::assertSame([], $sections->all());
    }

    public function testEndWithoutStartThrows(): void
    {
        $sections = new SectionRegistry();

        $this->expectException(ViewException::class);

        $sections->end();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidNames(): iterable
    {
        yield 'empty' => [''];
        yield 'starts with digit' => ['1sidebar'];
        yield 'space' => ['side bar'];
        yield 'traversal' => ['../side'];
        yield 'markup' => ['<b>'];
    }

    #[DataProvider('invalidNames')]
    public function testInvalidNamesAreRejected(string $name): void
    {
        $sections = new SectionRegistry();

        $this->expectException(ViewException::class);

        $sections->start($name);
    }

    public function testDotsAndDashesAreAllowedInNames(): void
    {
        $sections = new SectionRegistry();
        $sections->set('page.header-1', 'x');

        self::assertSame('x', $sections->render('page.header-1'));
    }
}
