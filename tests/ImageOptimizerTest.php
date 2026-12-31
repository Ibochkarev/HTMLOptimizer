<?php

declare(strict_types=1);

namespace HtmlOptimizer\Tests;

use HtmlOptimizer\HtmlParser;
use HtmlOptimizer\ImageDimensions;
use HtmlOptimizer\ImageOptimizer;
use HtmlOptimizer\Tests\Fixtures\ImageFixtures;
use MODX\Revolution\modX;
use PHPUnit\Framework\TestCase;

final class ImageOptimizerTest extends TestCase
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

    public function testAddsDimensionsAndPreservesAttributes(): void
    {
        $html = '<div class="content"><img src="/assets/images/photo.jpg" alt="Фото &amp; тест" '
            . 'class="my-img" style="max-width:100%" title="Заголовок"></div>';
        $result = $this->optimize($html);

        self::assertStringContainsString('width="120" height="80"', $result);
        self::assertStringContainsString('alt="Фото &amp; тест"', $result);
        self::assertStringContainsString('class="my-img"', $result);
        self::assertStringContainsString('style="max-width:100%"', $result);
        self::assertStringContainsString('title="Заголовок"', $result);
    }

    public function testDoesNotOverwriteOrGuessExistingDimensions(): void
    {
        $html = '<img src="/assets/images/photo.jpg" width="640" height="480">'
            . '<img src="/assets/images/photo.jpg" width="640">'
            . '<img src="/assets/images/photo.jpg" height="480">';
        $result = $this->optimize($html);

        self::assertSame(0, substr_count($result, 'width="120"'));
        self::assertSame(0, substr_count($result, 'height="80"'));
        self::assertStringContainsString('width="640" height="480"', $result);
    }

    public function testRespectsOptimizationExclusions(): void
    {
        $html = '<img src="/assets/images/photo.jpg" data-no-optimize>'
            . '<img src="/assets/images/photo.jpg" fetchpriority="high">';
        $result = $this->optimize($html);

        self::assertStringContainsString('<img src="/assets/images/photo.jpg" data-no-optimize>', $result);
        // Critical images are excluded from deferred loading, but still get CLS dimensions.
        self::assertStringContainsString('fetchpriority="high" width="120" height="80"', $result);
    }

    public function testSrcsetWithConsistentRatioGetsDimensions(): void
    {
        $html = '<img src="/assets/images/%D1%88%D0%B8%D1%80%D0%BE%D0%BA%D0%B8%D0%B9.jpg" '
            . 'srcset="/assets/images/variant-wide.jpg 200w, /assets/images/variant-same.jpg 400w" sizes="100vw">';
        $result = $this->optimize($html);

        self::assertStringContainsString('width="200" height="100"', $result);
    }

    public function testSrcsetWithDifferentRatiosIsSkipped(): void
    {
        $html = '<img src="/assets/images/photo.jpg" '
            . 'srcset="/assets/images/variant-wide.jpg 200w, /assets/images/variant-narrow.jpg 100w">';
        $result = $this->optimize($html);

        self::assertStringNotContainsString('width="120"', $result);
    }

    public function testSrcsetWithExternalOrUnknownCandidateIsSkipped(): void
    {
        $html = '<img src="/assets/images/photo.jpg" '
            . 'srcset="/assets/images/variant-same.jpg 400w, https://cdn.other.test/photo.jpg 800w">';
        $result = $this->optimize($html);

        self::assertStringNotContainsString('width="120"', $result);
    }

    public function testPictureWithConsistentSourcesGetsDimensions(): void
    {
        $html = '<picture>'
            . '<source srcset="/assets/images/variant-same.jpg" type="image/jpeg">'
            . '<img src="/assets/images/%D1%88%D0%B8%D1%80%D0%BE%D0%BA%D0%B8%D0%B9.jpg">'
            . '</picture>';
        $result = $this->optimize($html);

        self::assertStringContainsString('width="200" height="100"', $result);
    }

    public function testPictureWithDifferentSourceRatioIsSkipped(): void
    {
        $html = '<picture>'
            . '<source media="(min-width: 800px)" srcset="/assets/images/variant-narrow.jpg">'
            . '<img src="/assets/images/photo.jpg">'
            . '</picture>';
        $result = $this->optimize($html);

        self::assertStringNotContainsString('width="120"', $result);
    }

    public function testDisabledDimensionsLeaveHtmlUntouched(): void
    {
        $html = '<!DOCTYPE html><html><body><img src="/assets/images/photo.jpg"></body></html>';
        $result = $this->optimize($html, ['dimensions_enabled' => false]);

        self::assertSame($html, $result);
    }

    public function testManyImagesReuseCachedMetadata(): void
    {
        $imgs = str_repeat('<img src="/assets/images/photo.jpg">', 50);
        $result = $this->optimize('<div class="content">' . $imgs . '</div>');

        self::assertSame(50, substr_count($result, 'width="120" height="80"'));
        self::assertSame(1, $this->modx->getCacheManager()->sets);
    }

    private function optimize(string $html, array $overrides = []): string
    {
        $parser = new HtmlParser();
        self::assertTrue($parser->load($html));
        $config = array_merge([
            'dimensions_enabled' => true,
            'lazyload_enabled' => false,
            'placeholder_enabled' => false,
            'lazyload_exclude' => '',
        ], $overrides);
        $optimizer = new ImageOptimizer($this->modx, $parser, new ImageDimensions($this->modx), $config);
        $optimizer->process();

        return $parser->save();
    }
}
