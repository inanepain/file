<?php

declare(strict_types = 1);

namespace Inane\File\Tests;

use Inane\File\File;
use Inane\File\Mimer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function file_put_contents;
use function str_repeat;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

/**
 * Covers file removal, readable sizes and the MIME type cache.
 */
final class RegressionTest extends TestCase {
    private string $path;

    protected function setUp(): void {
        $this->path = tempnam(sys_get_temp_dir(), 'inane');
    }

    protected function tearDown(): void {
        @unlink($this->path);
    }

    public function testRemoveReportsSuccess(): void {
        $file = new File($this->path);

        self::assertTrue($file->remove());
        self::assertFileDoesNotExist($this->path);
        self::assertFalse($file->remove());
    }

    /**
     * @return array<string, array{int, int, string}>
     */
    public static function sizes(): array {
        return [
            'empty'             => [0, 2, '0 B'],
            'round hundred'     => [100, 2, '100 B'],
            'no decimals'       => [10, 0, '10 B'],
            'whole kilobytes'   => [10240, 2, '10 kB'],
            'fraction'          => [1536, 2, '1.5 kB'],
        ];
    }

    #[DataProvider('sizes')]
    public function testHumanSize(int $bytes, int $decimals, string $expected): void {
        file_put_contents($this->path, str_repeat('a', $bytes));

        self::assertSame($expected, new File($this->path)->getHumanSize($decimals));
    }

    public function testMimeTypeCacheIsBuilt(): void {
        $source = tempnam(sys_get_temp_dir(), 'mime');
        file_put_contents($source, "# comment\n\ntext/plain txt text\napplication/x-none\nimage/png png\n");
        LocalMimer::$source = $source;

        try {
            $data = LocalMimer::updateMimeTypeCache();
        } finally {
            unlink($source);
        }

        self::assertSame(['text', 'txt'], $data['mimetype']['text/plain']);
        self::assertSame(['image/png'], $data['extension']['png']);
        self::assertArrayNotHasKey('application/x-none', $data['mimetype']);
        self::assertGreaterThan(0, $data['modified']);
    }
}

/**
 * Reads the MIME types from a local file.
 */
final class LocalMimer extends Mimer {
    public static string $source = '';

    protected static function fetchMimeTypeFile(string $file): ?array {
        return parent::fetchMimeTypeFile(self::$source);
    }
}
