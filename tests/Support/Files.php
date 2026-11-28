<?php

declare(strict_types=1);

namespace Point\View\Tests\Support;

use RuntimeException;

/**
 * Filesystem helpers for tests that need disposable template roots.
 */
final class Files
{
    private function __construct()
    {
    }

    public static function createDirectory(string $prefix = 'point-php-view'): string
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $prefix . '-' . bin2hex(random_bytes(8));

        if (!mkdir($path, 0777, true) && !is_dir($path)) {
            throw new RuntimeException(sprintf('Unable to create temporary directory "%s".', $path));
        }

        return $path;
    }

    public static function write(string $directory, string $relativePath, string $contents): string
    {
        $path = $directory . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        $parent = dirname($path);

        if (!is_dir($parent) && !mkdir($parent, 0777, true) && !is_dir($parent)) {
            throw new RuntimeException(sprintf('Unable to create directory "%s".', $parent));
        }

        if (file_put_contents($path, $contents) === false) {
            throw new RuntimeException(sprintf('Unable to write file "%s".', $path));
        }

        return $path;
    }

    public static function remove(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            @unlink($path);

            return;
        }

        if (!is_dir($path)) {
            return;
        }

        $entries = scandir($path);
        if ($entries === false) {
            return;
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            self::remove($path . DIRECTORY_SEPARATOR . $entry);
        }

        @rmdir($path);
    }
}
