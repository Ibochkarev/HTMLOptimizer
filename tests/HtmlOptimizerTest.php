<?php

declare(strict_types=1);

namespace HtmlOptimizer\Tests;

use HtmlOptimizer\HtmlOptimizer;
use HtmlOptimizer\HtmlParser;
use HtmlOptimizer\Tests\Stubs\FakeResource;
use MODX\Revolution\modContext;
use MODX\Revolution\modX;
use PHPUnit\Framework\TestCase;

final class HtmlOptimizerTest extends TestCase
{
    private modX $modx;

    private string $html = '<!DOCTYPE html><html><body><div class="content">'
        . '<img src="/assets/images/photo.jpg" alt="Фото"></div></body></html>';

    protected function setUp(): void
    {
        $this->modx = new modX();
        $this->modx->context = new modContext(['key' => 'web']);
        $this->modx->resource = new FakeResource(['id' => 12, 'template' => 5, 'mime_type' => 'text/html']);
        $this->modx->options = [
            'htmloptimizer_enabled' => 1,
            'htmloptimizer_debug' => 1,
            'htmloptimizer_images_enabled' => 1,
            'htmloptimizer_dimensions_enabled' => 1,
            'htmloptimizer_lazyload_enabled' => 1,
            'htmloptimizer_placeholder_enabled' => 0,
        ];
    }

    public function testProcessesHtmlThroughParserWhenEnabled(): void
    {
        $service = new HtmlOptimizer($this->modx);
        self::assertSame($this->html, $service->process($this->html));
        self::assertTrue($service->shouldProcess($this->html));
    }

    public function testEarlyExitWhenDisabled(): void
    {
        $this->modx->options['htmloptimizer_enabled'] = 0;
        $service = new HtmlOptimizer($this->modx);
        self::assertFalse($service->shouldProcess($this->html));
        self::assertSame($this->html, $service->process($this->html));
    }

    public function testEarlyExitWhenNoHandlersActive(): void
    {
        $this->modx->options['htmloptimizer_dimensions_enabled'] = 0;
        $this->modx->options['htmloptimizer_lazyload_enabled'] = 0;
        $this->modx->options['htmloptimizer_placeholder_enabled'] = 0;
        self::assertFalse((new HtmlOptimizer($this->modx))->shouldProcess($this->html));
    }

    public function testEarlyExitForManagerContext(): void
    {
        $this->modx->context = new modContext(['key' => 'mgr']);
        self::assertFalse((new HtmlOptimizer($this->modx))->shouldProcess($this->html));
    }

    public function testExcludedContexts(): void
    {
        $this->modx->options['htmloptimizer_excluded_contexts'] = 'ru, web';
        self::assertFalse((new HtmlOptimizer($this->modx))->shouldProcess($this->html));
    }

    public function testExcludedResourcesAndTemplates(): void
    {
        $this->modx->options['htmloptimizer_excluded_resources'] = '11, 12';
        self::assertFalse((new HtmlOptimizer($this->modx))->shouldProcess($this->html));

        $this->modx->options['htmloptimizer_excluded_resources'] = '';
        $this->modx->options['htmloptimizer_excluded_templates'] = '5';
        self::assertFalse((new HtmlOptimizer($this->modx))->shouldProcess($this->html));
    }

    public function testSkipsNonHtmlResponses(): void
    {
        $service = new HtmlOptimizer($this->modx);
        self::assertFalse($service->shouldProcess('{"status":"ok","html":"<img src=\"/a.jpg\">"}'));
        self::assertFalse($service->shouldProcess('<?xml version="1.0"?><rss><img src="/a.jpg"/></rss>'));
        self::assertFalse($service->shouldProcess(''));

        $this->modx->resource = new FakeResource(['id' => 12, 'template' => 5, 'mime_type' => 'application/json']);
        self::assertFalse($service->shouldProcess($this->html));
        self::assertSame($this->html, $service->process($this->html));
    }

    public function testNoImageMeansNoProcessing(): void
    {
        $html = '<!DOCTYPE html><html><body><p>Привет</p></body></html>';
        self::assertFalse((new HtmlOptimizer($this->modx))->shouldProcess($html));
    }

    public function testParserFailureFallsBackToOriginalHtmlAndLogsError(): void
    {
        $parser = new class extends HtmlParser {
            public function load(string $html): bool
            {
                return true;
            }

            public function find(string $selector): array
            {
                throw new \RuntimeException('Parser failure');
            }
        };

        $service = new HtmlOptimizer($this->modx, $parser);
        self::assertSame($this->html, $service->process($this->html));
        self::assertNotEmpty($this->modx->logs);
        self::assertStringContainsString('[HtmlOptimizer]', $this->modx->logs[0][1]);
        self::assertStringContainsString('Parser failure', $this->modx->logs[0][1]);
    }

    public function testPluginEventIsThinAdapter(): void
    {
        $this->modx->services->add('HtmlOptimizer', fn () => new HtmlOptimizer($this->modx));
        $this->modx->event = new class {
            public string $name = 'OnWebPagePrerender';
        };
        $this->modx->resource->_output = $this->html;

        $plugin = $this->getPluginCode();
        $modx = $this->modx;
        eval($plugin);

        self::assertSame($this->html, $this->modx->resource->_output);
    }

    private function getPluginCode(): string
    {
        $file = __DIR__ . '/../core/components/htmloptimizer/elements/plugins/htmloptimizer.php';
        $code = trim((string)file_get_contents($file));

        return preg_match('#<\?php(.*)#is', $code, $m) ? $m[1] : $code;
    }
}
