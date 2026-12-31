<?php

declare(strict_types=1);

namespace HtmlOptimizer\Tests;

use HtmlOptimizer\CacheManager;
use HtmlOptimizer\ImageDimensions;
use HtmlOptimizer\Tests\Fixtures\ImageFixtures;
use MODX\Revolution\modX;
use PHPUnit\Framework\TestCase;

final class ImageDimensionsTest extends TestCase
{
    private ImageFixtures $fixtures;

    private modX $modx;

    protected function setUp(): void
    {
        $this->fixtures = new ImageFixtures();
        $this->modx = new modX();
        $this->modx->options = [
            'base_url' => '/',
            'base_path' => $this->fixtures->root,
            'site_url' => 'https://example.test/',
            'htmloptimizer_cache_enabled' => 1,
            'htmloptimizer_cache_ttl' => 3600,
        ];
    }

    protected function tearDown(): void
    {
        $this->fixtures->cleanup();
    }

    public function testReadsRasterFormats(): void
    {
        $dims = new ImageDimensions($this->modx);

        $expected = [
            'photo.jpg' => [120, 80],
            'photo.png' => [64, 32],
            'photo.webp' => [40, 20],
            'photo.gif' => [10, 10],
            'photo.bmp' => [30, 15],
            'широкий.jpg' => [200, 100],
        ];

        foreach ($expected as $name => [$w, $h]) {
            $info = $dims->getDimensions('/assets/images/' . $name);
            self::assertNotNull($info, $name);
            self::assertSame($w, $info['width'], $name);
            self::assertSame($h, $info['height'], $name);
            self::assertStringStartsWith('image/', $info['mime']);
            self::assertNotEmpty($info['type']);
        }
    }

    public function testReadsAvifWhenEnvironmentSupportsIt(): void
    {
        if (!$this->fixtures->exists('assets/images/photo.avif')) {
            self::markTestSkipped('AVIF encoder is not available in this environment');
        }

        $info = (new ImageDimensions($this->modx))->getDimensions('/assets/images/photo.avif');
        self::assertNotNull($info);
        self::assertSame(16, $info['width']);
        self::assertSame(9, $info['height']);
        self::assertSame('image/avif', $info['mime']);
    }

    public function testSkipsSvgBrokenAndMissingFiles(): void
    {
        $dims = new ImageDimensions($this->modx);
        self::assertNull($dims->getDimensions('/assets/images/icon.svg'));
        self::assertNull($dims->getDimensions('/assets/images/broken.jpg'));
        self::assertNull($dims->getDimensions('/assets/images/missing.jpg'));
    }

    public function testSkipsExternalUrlsSchemesAndProtocolRelativeHosts(): void
    {
        $dims = new ImageDimensions($this->modx);
        self::assertNull($dims->getDimensions('https://cdn.other.test/assets/images/photo.jpg'));
        self::assertNull($dims->getDimensions('//cdn.other.test/assets/images/photo.jpg'));
        self::assertNull($dims->getDimensions('data:image/svg+xml,<svg></svg>'));
        self::assertNull($dims->getDimensions('javascript:alert(1)'));
        self::assertSame(
            $this->fixtures->path('assets/images/photo.jpg'),
            $dims->resolveLocalFile('https://example.test/assets/images/photo.jpg')
        );
        self::assertSame(
            $this->fixtures->path('assets/images/photo.jpg'),
            $dims->resolveLocalFile('//example.test/assets/images/photo.jpg')
        );
    }

    public function testHandlesQueryFragmentAndUrlEncoding(): void
    {
        $dims = new ImageDimensions($this->modx);
        $info = $dims->getDimensions('/assets/images/%D1%88%D0%B8%D1%80%D0%BE%D0%BA%D0%B8%D0%B9.jpg?v=123#top');
        self::assertNotNull($info);
        self::assertSame(200, $info['width']);
        self::assertSame(100, $info['height']);
    }

    public function testBlocksDirectoryTraversalAndSymlinkEscape(): void
    {
        $dims = new ImageDimensions($this->modx);
        self::assertNull($dims->resolveLocalFile('/assets/images/../../config.inc.php'));
        self::assertNull($dims->resolveLocalFile('/assets/images/%2e%2e/%2e%2e/config.inc.php'));
        self::assertNull($dims->resolveLocalFile('/../config.inc.php'));
        self::assertNull($dims->resolveLocalFile('/assets/images\\..\\..\\config.inc.php'));

        symlink('/etc/hosts', $this->fixtures->path('assets/images/escape.jpg'));
        self::assertNull($dims->resolveLocalFile('/assets/images/escape.jpg'));
    }

    public function testResolvesRelativeUrlsAgainstResourceUri(): void
    {
        $this->modx->resource = new class {
            public function get(string $key)
            {
                return $key === 'uri' ? 'blog/article.html' : null;
            }
        };
        $dims = new ImageDimensions($this->modx);
        self::assertSame(
            $this->fixtures->path('assets/images/photo.jpg'),
            $dims->resolveLocalFile('../assets/images/photo.jpg')
        );
    }

    public function testRespectsBaseUrlSubfolder(): void
    {
        $this->modx->options['base_url'] = '/site/';
        $dims = new ImageDimensions($this->modx);
        self::assertNotNull($dims->getDimensions('/site/assets/images/photo.jpg'));
        self::assertNull($dims->resolveLocalFile('/assets/images/photo.jpg'));
    }

    public function testUsesCacheAndInvalidatesOnFileChange(): void
    {
        $cache = new CacheManager($this->modx, true, 3600);
        $dims = new ImageDimensions($this->modx, $cache);
        $file = $this->fixtures->path('assets/images/photo.jpg');

        $first = $dims->getDimensions('/assets/images/photo.jpg');
        self::assertSame(120, $first['width']);
        self::assertSame(1, $this->modx->getCacheManager()->sets);

        // Second instance proves the cache is hit rather than in-request memoization.
        $second = (new ImageDimensions($this->modx, $cache))->getDimensions('/assets/images/photo.jpg');
        self::assertSame($first, $second);
        self::assertSame(1, $this->modx->getCacheManager()->sets);

        // Overwriting the file changes size/mtime and must produce a cache miss.
        $this->createImage($file, 321, 123);
        $updated = (new ImageDimensions($this->modx, $cache))->getDimensions('/assets/images/photo.jpg');
        self::assertSame(321, $updated['width']);
        self::assertSame(123, $updated['height']);
        self::assertSame(2, $this->modx->getCacheManager()->sets);
    }

    public function testCacheCanBeDisabled(): void
    {
        $this->modx->options['htmloptimizer_cache_enabled'] = 0;
        $dims = new ImageDimensions($this->modx, new CacheManager($this->modx, false, 3600));
        self::assertSame(120, $dims->getDimensions('/assets/images/photo.jpg')['width']);
        self::assertSame(0, $this->modx->getCacheManager()->sets);
    }

    private function createImage(string $file, int $width, int $height): void
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 10, 20, 30));
        imagejpeg($image, $file, 85);
        clearstatcache(true, $file);
    }
}
