<?php

declare(strict_types=1);

namespace HtmlOptimizer\Tests;

use HtmlOptimizer\HtmlParser;
use HtmlOptimizer\ImageDimensions;
use HtmlOptimizer\ImageOptimizer;
use HtmlOptimizer\Tests\Fixtures\ImageFixtures;
use MODX\Revolution\modX;
use PHPUnit\Framework\TestCase;

final class LazyLoadTest extends TestCase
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

    public function testAddsLazyLoadByConfiguredSelectors(): void
    {
        $html = '<div class="content"><img src="/assets/images/photo.jpg" alt="Фото"></div>'
            . '<article class="article-body"><img src="/assets/images/photo.png"></article>'
            . '<div class="gallery"><img src="/assets/images/photo.webp"></div>'
            . '<aside><img src="/assets/images/photo.gif"></aside>';

        $result = $this->optimize($html);

        self::assertSame(3, substr_count($result, 'loading="lazy"'));
        self::assertStringNotContainsString('<aside><img src="/assets/images/photo.gif" loading="lazy">', $result);
        self::assertStringContainsString('alt="Фото"', $result);
    }

    public function testPreservesExistingLoadingAttribute(): void
    {
        $html = '<div class="content">'
            . '<img src="/assets/images/photo.jpg" loading="eager">'
            . '<img src="/assets/images/photo.png" loading="lazy">'
            . '</div>';

        $result = $this->optimize($html);

        self::assertStringContainsString('loading="eager"', $result);
        self::assertSame(1, substr_count($result, 'loading="lazy"'));
    }

    public function testRespectsBaseAndConfiguredExclusions(): void
    {
        $html = '<div class="content">'
            . '<img src="/assets/images/photo.jpg">'
            . '<img src="/assets/images/photo.png" class="no-lazy">'
            . '</div>'
            . '<div class="hero"><img src="/assets/images/photo.webp"></div>'
            . '<div class="content"><img src="/assets/images/photo.gif" data-no-optimize>'
            . '<img src="/assets/images/photo.bmp" fetchpriority="high">'
            . '<img src="/assets/images/photo.jpg" class="custom-exclude">'
            . '</div>';

        $result = $this->optimize($html, ['lazyload_exclude' => '.custom-exclude']);

        self::assertSame(1, substr_count($result, 'loading="lazy"'));
        self::assertStringContainsString('class="no-lazy"', $result);
        self::assertStringContainsString('data-no-optimize', $result);
        self::assertStringContainsString('class="custom-exclude" width="120" height="80"', $result);
        self::assertStringNotContainsString('class="custom-exclude" loading="lazy"', $result);
        // Critical images still receive CLS dimensions.
        self::assertStringContainsString('fetchpriority="high" width="30" height="15"', $result);
    }

    public function testEmptyIncludeSelectorLeavesHtmlUntouched(): void
    {
        $html = '<div class="content"><img src="/assets/images/photo.jpg"></div>';
        $result = $this->optimize($html, ['lazyload_selector' => '', 'dimensions_enabled' => false]);

        self::assertSame($html, $result);
    }

    public function testDisabledLazyLoadLeavesHtmlUntouched(): void
    {
        $html = '<div class="content"><img src="/assets/images/photo.jpg"></div>';
        $result = $this->optimize($html, ['lazyload_enabled' => false, 'dimensions_enabled' => false]);

        self::assertSame($html, $result);
    }

    public function testInvalidSelectorDoesNotBreakOtherSelectors(): void
    {
        $html = '<div class="content"><img src="/assets/images/photo.jpg"></div>'
            . '<div class="gallery"><img src="/assets/images/photo.png"></div>';

        $result = $this->optimize($html, [
            'lazyload_selector' => '.content img, :invalid-selector-, .gallery img',
            'lazyload_exclude' => ':broken-exclude-',
        ]);

        self::assertSame(2, substr_count($result, 'loading="lazy"'));
    }

    public function testDoesNotAddFetchPriorityAutomatically(): void
    {
        $html = '<div class="content"><img src="/assets/images/photo.jpg"></div>';
        $result = $this->optimize($html);

        self::assertStringNotContainsString('fetchpriority=', $result);
    }

    private function optimize(string $html, array $overrides = []): string
    {
        $parser = new HtmlParser();
        self::assertTrue($parser->load($html));
        $config = array_merge([
            'dimensions_enabled' => true,
            'lazyload_enabled' => true,
            'lazyload_selector' => '.content img, .article-body img, .gallery img',
            'lazyload_exclude' => '.no-lazy, .hero img',
            'placeholder_enabled' => false,
        ], $overrides);
        (new ImageOptimizer($this->modx, $parser, new ImageDimensions($this->modx), $config))->process();

        return $parser->save();
    }
}
