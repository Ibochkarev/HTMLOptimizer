<?php

declare(strict_types=1);

namespace HtmlOptimizer\Tests;

use HtmlOptimizer\HtmlOptimizer;
use HtmlOptimizer\HtmlParser;
use HtmlOptimizer\ImageDimensions;
use HtmlOptimizer\ImageOptimizer;
use HtmlOptimizer\PlaceholderGenerator;
use HtmlOptimizer\Tests\Fixtures\ImageFixtures;
use MODX\Revolution\modX;
use PHPUnit\Framework\TestCase;

final class PlaceholderTest extends TestCase
{
    private ImageFixtures $fixtures;

    private modX $modx;

    protected function setUp(): void
    {
        $this->fixtures = new ImageFixtures();
        $this->modx = new modX();
        $this->modx->context = new \MODX\Revolution\modContext(['key' => 'web']);
        $this->modx->resource = new \HtmlOptimizer\Tests\Stubs\FakeResource(['id' => 12, 'template' => 5, 'mime_type' => 'text/html']);
        $this->modx->options = [
            'htmloptimizer_enabled' => 1,
            'htmloptimizer_debug' => 0,
            'htmloptimizer_images_enabled' => 1,
            'htmloptimizer_dimensions_enabled' => 1,
            'htmloptimizer_lazyload_enabled' => 1,
            'htmloptimizer_placeholder_enabled' => 1,
            'htmloptimizer_placeholder_color' => '#cccccc',
            'htmloptimizer_lazyload_selector' => '.content img, .article-body img, .gallery img',
            'htmloptimizer_lazyload_exclude' => '.no-lazy, .hero img',
            'base_url' => '/',
            'base_path' => $this->fixtures->root,
            'site_url' => 'https://example.test/',
            'htmloptimizer_cache_enabled' => 1,
            'htmloptimizer_cache_ttl' => 3600,
            'assets_url' => '/assets/',
        ];
    }

    protected function tearDown(): void
    {
        $this->fixtures->cleanup();
    }

    public function testGeneratesPlaceholderAndInjectsScript(): void
    {
        $html = '<!DOCTYPE html><html><body><div class="content">'
            . '<img src="/assets/images/photo.jpg" alt="Фото"></div></body></html>';

        $service = new HtmlOptimizer($this->modx);
        $result = $service->process($html);

        self::assertStringContainsString('data-src="/assets/images/photo.jpg"', $result);
        self::assertStringContainsString('data-ho-placeholder="1"', $result);
        self::assertStringContainsString('src="data:image/svg+xml,', $result);
        self::assertStringContainsString('width="120" height="80"', $result);
        self::assertStringNotContainsString('loading="lazy"', $result);
        self::assertStringContainsString('components/htmloptimizer/js/placeholder.js', $result);
        self::assertSame(1, substr_count($result, 'placeholder.js'));
    }

    public function testPlaceholderSkipsPictureSrcsetUnknownLoadingAndDataSrc(): void
    {
        $html = '<div class="content">'
            . '<picture><source srcset="/assets/images/variant-same.jpg"><img src="/assets/images/photo.jpg"></picture>'
            . '<img src="/assets/images/photo.png" srcset="/assets/images/variant-same.jpg 2x">'
            . '<img src="/assets/images/photo.webp" loading="lazy">'
            . '<img src="/assets/images/photo.gif" data-src="/x.jpg">'
            . '<img src="/assets/images/missing.jpg">'
            . '</div>';

        $result = $this->optimize($html);

        self::assertSame(0, substr_count($result, 'data-ho-placeholder="1"'));
        self::assertStringNotContainsString('placeholder.js', $result);
    }

    public function testPlaceholderSkipsExcludedImages(): void
    {
        $html = '<div class="content">'
            . '<img src="/assets/images/photo.jpg" data-no-optimize>'
            . '<img src="/assets/images/photo.png" class="no-lazy">'
            . '<img src="/assets/images/photo.webp" fetchpriority="high">'
            . '</div>';

        $result = $this->optimize($html);

        self::assertSame(0, substr_count($result, 'data-ho-placeholder="1"'));
    }

    public function testPlaceholderUsesExistingDimensions(): void
    {
        $html = '<div class="content"><img src="/assets/images/photo.jpg" width="10" height="10"></div>';
        $result = $this->optimize($html);

        // Existing dimensions are preserved and placeholder aspect ratio uses them.
        self::assertStringContainsString('data-ho-placeholder="1"', $result);
        self::assertStringContainsString('width="10" height="10"', $result);
        $svg = rawurldecode($this->extractSvg($result));
        self::assertStringContainsString('width="10" height="10"', $svg);
    }

    public function testPlaceholderGenerator(): void
    {
        self::assertSame(
            'data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%224%22%20height%3D%222%22%20viewBox%3D%220%200%204%202%22%3E%3Crect%20width%3D%22100%25%22%20height%3D%22100%25%22%20fill%3D%22%23cccccc%22%2F%3E%3C%2Fsvg%3E',
            PlaceholderGenerator::dataUri(4, 2, '#cccccc')
        );
        self::assertSame('#eeeeee', PlaceholderGenerator::sanitizeColor('foo"bar'));
    }

    private function optimize(string $html): string
    {
        $parser = new HtmlParser();
        self::assertTrue($parser->load($html));
        $config = [
            'dimensions_enabled' => true,
            'lazyload_enabled' => true,
            'lazyload_selector' => '.content img',
            'lazyload_exclude' => '.no-lazy, .hero img',
            'placeholder_enabled' => true,
            'placeholder_color' => '#cccccc',
        ];
        (new ImageOptimizer($this->modx, $parser, new ImageDimensions($this->modx), $config))->process();

        return $parser->save();
    }

    private function extractSvg(string $html): string
    {
        if (preg_match('/src="(data:image\/svg\+xml,[^"]+)"/', $html, $m)) {
            return $m[1];
        }

        return '';
    }
}
