<?php

declare(strict_types=1);

namespace HtmlOptimizer\Tests;

use HtmlOptimizer\HtmlParser;
use PHPUnit\Framework\TestCase;
use Symfony\Component\CssSelector\Exception\SyntaxErrorException;

final class HtmlParserTest extends TestCase
{
    public function testLoadsHtmlWithCyrillicAndPreservesDocument(): void
    {
        $html = "<!DOCTYPE html>\n<html lang=\"ru\">\n<head><meta charset=\"utf-8\"><title>Привет, мир!</title></head>\n"
            . "<body><!-- комментарий -->\n  <div class=\"content\"><img src=\"/assets/фото.jpg\" alt=\"Кот &amp; собака\"></div>\n"
            . "  <style>body { color: red; }</style>\n  <script>if (a < b && c > d) {}</script>\n</body>\n</html>\n";

        $parser = new HtmlParser();
        self::assertTrue($parser->load($html));
        self::assertCount(1, $parser->find('.content img'));
        self::assertSame('/assets/фото.jpg', $parser->getAttribute($parser->find('img')[0], 'src'));
        self::assertSame('Кот &amp; собака', $parser->getAttribute($parser->find('img')[0], 'alt'));
        self::assertStringContainsString('<!-- комментарий -->', $parser->save());
        self::assertStringContainsString('if (a < b && c > d) {}', $parser->save());
        self::assertStringContainsString('Привет, мир!', $parser->save());
    }

    public function testCssSelectorsAndAttributeChanges(): void
    {
        $html = '<div class="content"><img src="/1.jpg"><img class="no-lazy" src="/2.jpg" data-no-optimize></div>'
            . '<div class="hero"><img src="/3.jpg" fetchpriority="high"></div>';
        $parser = new HtmlParser();
        self::assertTrue($parser->load($html));

        self::assertCount(3, $parser->find('img'));
        self::assertCount(2, $parser->find('.content img'));
        self::assertCount(1, $parser->find('img[data-no-optimize]'));
        self::assertCount(1, $parser->find('img[fetchpriority="high"]'));
        self::assertCount(1, $parser->find('.hero img'));
        self::assertNull($parser->findOne('picture img'));

        $first = $parser->findOne('img');
        self::assertNotNull($first);
        self::assertFalse($parser->hasAttribute($first, 'width'));
        $parser->setAttribute($first, 'width', '800');
        $parser->setAttribute($first, 'height', '600');
        self::assertTrue($parser->hasAttribute($first, 'width'));
        self::assertSame('800', $parser->getAttribute($first, 'width'));

        $second = $parser->findOne('img[data-no-optimize]');
        self::assertNotNull($second);
        $parser->deleteAttribute($second, 'data-no-optimize');
        self::assertFalse($parser->hasAttribute($second, 'data-no-optimize'));
        self::assertStringContainsString('width="800" height="600"', $parser->save());
    }

    public function testMalformedMarkupIsRepairedWithoutLosingContent(): void
    {
        $parser = new HtmlParser();
        self::assertTrue($parser->load('<div><p>Незакрытый <img src="/a.jpg"> и <span>текст'));
        $saved = $parser->save();
        self::assertStringContainsString('<img src="/a.jpg">', $saved);
        self::assertStringContainsString('текст', $saved);
        self::assertCount(1, $parser->find('img'));
    }

    public function testEmptyInputDoesNotCreateDom(): void
    {
        $parser = new HtmlParser();
        self::assertFalse($parser->load(''));
        self::assertSame('', $parser->save());
        self::assertSame([], $parser->find('img'));
        self::assertFalse($parser->load("   \n "));
    }

    public function testInvalidSelectorThrowsSoCallerCanFallback(): void
    {
        $parser = new HtmlParser();
        self::assertTrue($parser->load('<img src="/a.jpg">'));
        $this->expectException(SyntaxErrorException::class);
        $parser->find('img[');
    }

    public function testSaveReturnsOriginalWhitespaceWhenLoadRejected(): void
    {
        $parser = new HtmlParser();
        $raw = "   \n ";
        self::assertFalse($parser->load($raw));
        self::assertSame($raw, $parser->save());
    }
}
