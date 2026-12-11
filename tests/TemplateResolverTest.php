<?php

declare(strict_types=1);

namespace Point\View\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Point\View\Exception\InvalidTemplateNameException;
use Point\View\Exception\TemplateNotFoundException;
use Point\View\TemplateResolver;
use Point\View\Tests\Support\Files;

final class TemplateResolverTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = __DIR__ . '/fixtures/templates';
    }

    public function testResolvesATemplateToItsRealPath(): void
    {
        $resolver = new TemplateResolver([$this->root]);

        self::assertSame(
            str_replace('\\', '/', (string) realpath($this->root . '/hello.php')),
            $resolver->resolve('hello'),
        );
    }

    public function testResolvesNestedNames(): void
    {
        $resolver = new TemplateResolver([$this->root]);

        self::assertStringEndsWith('/layouts/default.php', $resolver->resolve('layouts/default'));
    }

    public function testFirstConfiguredPathWins(): void
    {
        $first = Files::createDirectory();
        $second = Files::createDirectory();

        try {
            Files::write($first, 'same.php', 'first');
            Files::write($second, 'same.php', 'second');

            $resolver = new TemplateResolver([$first, $second]);
            $firstReal = str_replace('\\', '/', (string) realpath($first));
            $secondReal = str_replace('\\', '/', (string) realpath($second));

            self::assertNotSame('', $firstReal);
            self::assertNotSame('', $secondReal);
            self::assertTrue(str_starts_with($resolver->resolve('same'), $firstReal));
            self::assertFalse(str_starts_with($resolver->resolve('same'), $secondReal));
        } finally {
            Files::remove($first);
            Files::remove($second);
        }
    }

    public function testNamespacedTemplatesResolveInsideTheirOwnRoot(): void
    {
        $resolver = new TemplateResolver([$this->root], [
            'admin' => __DIR__ . '/fixtures/namespaced/admin',
        ]);

        self::assertStringEndsWith('/admin/dashboard.php', $resolver->resolve('admin::dashboard'));
    }

    public function testUnknownNamespaceIsRejected(): void
    {
        $resolver = new TemplateResolver([$this->root]);

        $this->expectException(InvalidTemplateNameException::class);
        $this->expectExceptionMessage('not registered');

        $resolver->resolve('missing::page');
    }

    public function testMissingTemplateReportsSearchedPaths(): void
    {
        $resolver = new TemplateResolver([$this->root]);

        try {
            $resolver->resolve('does-not-exist');
            self::fail('Expected a TemplateNotFoundException.');
        } catch (TemplateNotFoundException $exception) {
            self::assertSame('does-not-exist', $exception->template());
            self::assertNotEmpty($exception->searchedPaths());
            self::assertStringEndsWith('/does-not-exist.php', $exception->searchedPaths()[0]);
            self::assertStringNotContainsString($this->root, $exception->getMessage());
        }
    }

    public function testExistsReportsAvailability(): void
    {
        $resolver = new TemplateResolver([$this->root]);

        self::assertTrue($resolver->exists('hello'));
        self::assertTrue($resolver->exists('layouts/default'));
        self::assertFalse($resolver->exists('missing'));
        self::assertFalse($resolver->exists('../hello'));
    }

    public function testExtensionCanBeConfigured(): void
    {
        $directory = Files::createDirectory();

        try {
            Files::write($directory, 'page.tpl', 'body');
            $resolver = (new TemplateResolver([$directory]))->withExtension('.tpl');

            self::assertSame('tpl', $resolver->extension());
            self::assertStringEndsWith('/page.tpl', $resolver->resolve('page'));
        } finally {
            Files::remove($directory);
        }
    }

    public function testInvalidExtensionsAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new TemplateResolver([$this->root], [], 'php/../..');
    }

    public function testAtLeastOneRootIsRequired(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new TemplateResolver([]);
    }

    public function testNonExistentRootIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new TemplateResolver([$this->root . '/missing']);
    }

    public function testFileRootIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new TemplateResolver([$this->root . '/hello.php']);
    }

    public function testWithPathReturnsAnImmutableCopy(): void
    {
        $extra = Files::createDirectory();

        try {
            Files::write($extra, 'extra.php', 'x');
            $resolver = new TemplateResolver([$this->root]);
            $extended = $resolver->withPath($extra);

            self::assertFalse($resolver->exists('extra'));
            self::assertTrue($extended->exists('extra'));
            self::assertNotSame($resolver, $extended);
        } finally {
            Files::remove($extra);
        }
    }

    public function testWithNamespaceReturnsAnImmutableCopy(): void
    {
        $resolver = new TemplateResolver([$this->root]);
        $extended = $resolver->withNamespace('admin', __DIR__ . '/fixtures/namespaced/admin');

        self::assertSame([], $resolver->namespaces());
        self::assertArrayHasKey('admin', $extended->namespaces());
        self::assertTrue($extended->exists('admin::dashboard'));
    }

    public function testInvalidNamespaceConfigurationIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new TemplateResolver([], ['bad namespace' => $this->root]);
    }

    public function testRequiredRootsWouldBeEmptyWithOnlyNamespaces(): void
    {
        $resolver = new TemplateResolver([], ['admin' => __DIR__ . '/fixtures/namespaced/admin']);

        self::assertSame([], $resolver->paths());
        self::assertStringEndsWith('/admin/dashboard.php', $resolver->resolve('admin::dashboard'));
    }

    public function testUnixRootPreservesLiteralBackslashes(): void
    {
        if (DIRECTORY_SEPARATOR !== '/') {
            self::markTestSkipped('This filesystem case requires a Unix path separator.');
        }

        $parent = Files::createDirectory();
        $root = $parent . '/templates\\local';

        try {
            self::assertTrue(mkdir($root));
            Files::write($root, 'home.php', 'home');

            $resolver = new TemplateResolver([$root]);

            self::assertSame(realpath($root . '/home.php'), $resolver->resolve('home'));
        } finally {
            Files::remove($parent);
        }
    }

    public function testSymlinksEscapingTheRootAreRejected(): void
    {
        $outside = Files::createDirectory();
        $inside = Files::createDirectory();

        try {
            Files::write($outside, 'secret.php', 'top secret');
            $link = $inside . '/secret.php';

            if (!@symlink($outside . '/secret.php', $link)) {
                self::markTestSkipped('Creating symlinks requires additional privileges on this platform.');
            }

            $resolver = new TemplateResolver([$inside]);

            $this->expectException(TemplateNotFoundException::class);
            $resolver->resolve('secret');
        } finally {
            Files::remove($inside);
            Files::remove($outside);
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unsafeNames(): iterable
    {
        yield 'empty' => [''];
        yield 'parent traversal' => ['../secret'];
        yield 'nested traversal' => ['pages/../../secret'];
        yield 'absolute unix path' => ['/etc/passwd'];
        yield 'windows drive path' => ['C:/windows/win.ini'];
        yield 'stream wrapper' => ['php://filter/resource=hello'];
        yield 'null byte' => ["hello\0"];
        yield 'backslash' => ['layouts\\default'];
        yield 'empty segment' => ['layouts//default'];
        yield 'dot segment' => ['layouts/./default'];
        yield 'hidden file' => ['.env'];
        yield 'trailing dot' => ['hello.'];
        yield 'trailing slash' => ['layouts/'];
        yield 'whitespace' => ['hello world'];
        yield 'too long' => [str_repeat('a', 256)];
    }

    #[DataProvider('unsafeNames')]
    public function testUnsafeNamesAreRejected(string $name): void
    {
        $this->expectException(InvalidTemplateNameException::class);

        TemplateResolver::assertValidName($name);
    }

    public function testUnsafeNamesAreRejectedDuringResolution(): void
    {
        $resolver = new TemplateResolver([$this->root]);

        $this->expectException(InvalidTemplateNameException::class);

        $resolver->resolve('../hello');
    }

    public function testNamespacedTraversalIsRejected(): void
    {
        $resolver = new TemplateResolver([], ['admin' => __DIR__ . '/fixtures/namespaced/admin']);

        $this->expectException(InvalidTemplateNameException::class);

        $resolver->resolve('admin::../../../etc/passwd');
    }

    public function testMissingNamespacePartIsRejected(): void
    {
        $resolver = new TemplateResolver([$this->root]);

        $this->expectException(InvalidTemplateNameException::class);

        $resolver->resolve('admin::');
    }

    public function testSafeNestedNamesAreAccepted(): void
    {
        $this->expectNotToPerformAssertions();

        TemplateResolver::assertValidName('pages/about-us');
        TemplateResolver::assertValidName('partials/nav.main');
        TemplateResolver::assertValidName('admin_v2/dashboard');
    }
}
