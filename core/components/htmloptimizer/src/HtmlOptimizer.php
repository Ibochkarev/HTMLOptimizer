<?php

declare(strict_types=1);

namespace HtmlOptimizer;

use MODX\Revolution\modX;

/**
 * Main HTML Optimizer service.
 *
 * Reads system settings, performs early-exit checks and coordinates
 * HTML handlers. Registered in the MODX service container by bootstrap.php.
 */
class HtmlOptimizer
{
    public const NAMESPACE = 'htmloptimizer';

    private const CONTENT_TYPE_PREFIX_LENGTH = 32;

    private bool $debug;

    public function __construct(
        private modX $modx,
        private ?HtmlParser $parser = null
    ) {
        $this->debug = (bool)(int)$modx->getOption('htmloptimizer_debug', null, 0);
    }

    /**
     * Process finished HTML output. Always returns original HTML on failure.
     */
    public function process(string $html): string
    {
        $originalHtml = $html;

        try {
            if (!$this->shouldProcess($html)) {
                return $originalHtml;
            }

            $dryRun = $this->getBoolOption('htmloptimizer_dry_run', false);

            $baseParser = $this->parser ?? new HtmlParser();
            if (!$baseParser->load($html)) {
                return $originalHtml;
            }

            // In dry-run mode, process a disposable parser so the caller's DOM
            // (and its modified flag) stays untouched.
            $parser = $dryRun ? new HtmlParser() : $baseParser;
            if ($dryRun && !$parser->load($html)) {
                return $originalHtml;
            }

            $images = $parser->find('img');
            if ($images === []) {
                return $originalHtml;
            }

            $diagnosticsEnabled = $this->getBoolOption('htmloptimizer_diagnostics_enabled', false) || $dryRun;
            $diagnostics = new Diagnostics($diagnosticsEnabled);
            $diagnostics->increment('images_found', count($images));

            $config = [
                'dimensions_enabled' => $this->getBoolOption('htmloptimizer_dimensions_enabled', true),
                'lazyload_enabled' => $this->getBoolOption('htmloptimizer_lazyload_enabled', true),
                'lazyload_selector' => (string)$this->modx->getOption('htmloptimizer_lazyload_selector', null, ''),
                'lazyload_exclude' => (string)$this->modx->getOption('htmloptimizer_lazyload_exclude', null, ''),
                'placeholder_enabled' => $this->getBoolOption('htmloptimizer_placeholder_enabled', false),
                'placeholder_color' => (string)$this->modx->getOption('htmloptimizer_placeholder_color', null, '#eeeeee'),
                'priority_enabled' => $this->getBoolOption('htmloptimizer_priority_enabled', false),
                'priority_selector' => (string)$this->modx->getOption('htmloptimizer_priority_selector', null, ''),
                'eager_selector' => (string)$this->modx->getOption('htmloptimizer_eager_selector', null, ''),
                'low_priority_selector' => (string)$this->modx->getOption('htmloptimizer_low_priority_selector', null, ''),
                'iframe_enabled' => $this->getBoolOption('htmloptimizer_iframe_enabled', false),
                'iframe_lazyload_enabled' => $this->getBoolOption('htmloptimizer_iframe_lazyload_enabled', true),
                'iframe_lazyload_selector' => (string)$this->modx->getOption('htmloptimizer_iframe_lazyload_selector', null, 'iframe'),
                'iframe_lazyload_exclude' => (string)$this->modx->getOption('htmloptimizer_iframe_lazyload_exclude', null, ''),
                'media_enabled' => $this->getBoolOption('htmloptimizer_media_enabled', false),
                'resource_hints_enabled' => $this->getBoolOption('htmloptimizer_resource_hints_enabled', false),
                'resource_hints' => (string)$this->modx->getOption('htmloptimizer_resource_hints', null, ''),
                'dynamic_enabled' => $this->getBoolOption('htmloptimizer_dynamic_enabled', false),
                'blur_placeholder_enabled' => $this->getBoolOption('htmloptimizer_blur_placeholder_enabled', false),
                'blur_placeholder_size' => (int)$this->modx->getOption('htmloptimizer_blur_placeholder_size', null, 16),
                'content_visibility_enabled' => $this->getBoolOption('htmloptimizer_content_visibility_enabled', false),
                'content_visibility_selector' => (string)$this->modx->getOption('htmloptimizer_content_visibility_selector', null, ''),
                'content_visibility_intrinsic_size' => (string)$this->modx->getOption('htmloptimizer_content_visibility_intrinsic_size', null, '0 500px'),
                'speculation_rules_enabled' => $this->getBoolOption('htmloptimizer_speculation_rules_enabled', false),
                'speculation_rules' => (string)$this->modx->getOption('htmloptimizer_speculation_rules', null, ''),
                'assets_url' => rtrim((string)$this->modx->getOption('assets_url', null, defined('MODX_ASSETS_URL') ? MODX_ASSETS_URL : '/assets/'), '/') . '/',
                'dry_run' => $dryRun,
            ];

            $dimensions = new ImageDimensions($this->modx, null, $diagnostics);
            $imageOptimizer = new ImageOptimizer($this->modx, $parser, $dimensions, $config, $diagnostics);
            $imageOptimizer->process();

            $iframeHandler = new IframeHandler($parser, $config, $diagnostics);
            $iframeHandler->process();

            $mediaHandler = new MediaHandler($parser, $config, $diagnostics);
            $mediaHandler->process();

            $resourceHintsHandler = new ResourceHintsHandler($parser, $config);
            $resourceHintsHandler->process();
            $resourceHintTags = $resourceHintsHandler->getTags();

            $contentVisibilityHandler = new ContentVisibilityHandler($parser, $config);
            $contentVisibilityTag = $contentVisibilityHandler->process();

            $speculationRulesHandler = new SpeculationRulesHandler($parser, $config);
            $speculationRulesTag = $speculationRulesHandler->process();

            if ($config['dry_run']) {
                if ($diagnosticsEnabled) {
                    $this->modx->log(
                        \MODX\Revolution\modX::LOG_LEVEL_INFO,
                        '[HtmlOptimizer] Dry run metrics: ' . json_encode($diagnostics->finish())
                    );
                }
                return $originalHtml;
            }

            $result = $parser->save();
            if (!empty($resourceHintTags)) {
                $result = $this->injectResourceHints($result, $resourceHintTags);
            }
            if ($contentVisibilityTag !== null) {
                $result = $this->injectHeadTag($result, $contentVisibilityTag);
            }
            if ($speculationRulesTag !== null) {
                $result = $this->injectHeadTag($result, $speculationRulesTag);
            }
            if ($imageOptimizer->getPlaceholderCount() > 0) {
                $result = $this->injectPlaceholderScript($result, $config['assets_url']);
            }
            if ($this->getBoolOption('htmloptimizer_dynamic_enabled', false)) {
                $result = $this->injectDynamicScript($result, $config['assets_url']);
            }

            if ($diagnosticsEnabled) {
                $this->modx->log(
                    \MODX\Revolution\modX::LOG_LEVEL_INFO,
                    '[HtmlOptimizer] ' . json_encode($diagnostics->finish())
                );
            }

            return $result;
        } catch (\Throwable $e) {
            $this->logError('HTML processing failed: ' . $e->getMessage());
            return $originalHtml;
        }
    }

    /**
     * Early-exit checks before creating any DOM.
     */
    public function shouldProcess(string $html): bool
    {
        if (!$this->getBoolOption('htmloptimizer_enabled', true)) {
            return false;
        }

        if ($html === '' || !preg_match('/<\s*img\b/i', $html)) {
            return false;
        }

        if ($this->isManagerOrConnector()) {
            return false;
        }

        $contextKey = $this->modx->context instanceof \MODX\Revolution\modContext
            ? (string)$this->modx->context->get('key')
            : '';
        if ($contextKey === 'mgr' || $this->isExcludedList('htmloptimizer_excluded_contexts', $contextKey)) {
            return false;
        }

        $resource = $this->modx->resource;
        if (!is_object($resource) || !method_exists($resource, 'get')) {
            return false;
        }

        $resourceId = (string)$resource->get('id');
        if ($resourceId !== '' && $this->isExcludedList('htmloptimizer_excluded_resources', $resourceId)) {
            return false;
        }

        $templateId = (string)$resource->get('template');
        if ($templateId !== '' && $this->isExcludedList('htmloptimizer_excluded_templates', $templateId)) {
            return false;
        }

        if (!$this->isHtmlContentType($resource, $html)) {
            return false;
        }

        if (!$this->getBoolOption('htmloptimizer_images_enabled', true)) {
            return false;
        }

        return $this->hasActiveHandlers();
    }

    private function hasActiveHandlers(): bool
    {
        return $this->getBoolOption('htmloptimizer_dimensions_enabled', true)
            || $this->getBoolOption('htmloptimizer_lazyload_enabled', true)
            || $this->getBoolOption('htmloptimizer_placeholder_enabled', false);
    }

    private function isManagerOrConnector(): bool
    {
        $requestUri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])
            ? (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)
            : '';
        if ($requestUri !== '' && (str_contains($requestUri, '/manager/') || str_contains($requestUri, '/connectors/'))) {
            return true;
        }

        $script = isset($_SERVER['SCRIPT_FILENAME']) ? realpath($_SERVER['SCRIPT_FILENAME']) : false;
        if ($script === false) {
            return false;
        }

        $paths = [
            defined('MODX_MANAGER_PATH') ? MODX_MANAGER_PATH : null,
            defined('MODX_CONNECTORS_PATH') ? MODX_CONNECTORS_PATH : null,
        ];
        foreach ($paths as $path) {
            if (!is_string($path) || $path === '') {
                continue;
            }
            $real = realpath($path);
            if ($real !== false && str_starts_with($script, rtrim($real, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
                return true;
            }
        }

        return false;
    }

    private function isHtmlContentType($resource, string $html): bool
    {
        if (method_exists($resource, 'getOne')) {
            $contentType = $resource->getOne('ContentType');
            if (is_object($contentType) && method_exists($contentType, 'get')) {
                $mime = (string)$contentType->get('mime_type');
                if ($mime !== '' && !str_contains(strtolower($mime), 'html')) {
                    return false;
                }
            }
        }

        $trimmed = ltrim($html);
        if ($trimmed === '') {
            return false;
        }
        $prefix = substr($trimmed, 0, self::CONTENT_TYPE_PREFIX_LENGTH);
        foreach (['{', '[', '<?xml', '<rss', '<feed', '<svg'] as $nonHtml) {
            if (str_starts_with($prefix, $nonHtml)) {
                return false;
            }
        }

        return true;
    }

    private function isExcludedList(string $key, string $value): bool
    {
        $raw = (string)$this->modx->getOption($key, null, '');
        if (trim($raw) === '') {
            return false;
        }
        $items = array_filter(array_map('trim', explode(',', $raw)), static fn ($item) => $item !== '');

        return in_array($value, $items, true);
    }

    private function getBoolOption(string $key, bool $default): bool
    {
        $value = $this->modx->getOption($key, null, $default ? 1 : 0);
        if (is_bool($value)) {
            return $value;
        }
        if (is_string($value)) {
            $normalized = strtolower(trim($value));
            if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) {
                return true;
            }
            if (in_array($normalized, ['0', 'false', 'no', 'off', ''], true)) {
                return false;
            }
        }

        return (bool)(int)$value;
    }

    public function logError(string $message): void
    {
        if ($this->debug) {
            $this->modx->log(modX::LOG_LEVEL_ERROR, '[HtmlOptimizer] ' . $message);
        }
    }

    private function injectPlaceholderScript(string $html, string $assetsUrl): string
    {
        if (str_contains($html, 'components/htmloptimizer/js/placeholder.js')) {
            return $html;
        }

        $script = '<script src="' . htmlspecialchars($assetsUrl . 'components/htmloptimizer/js/placeholder.js', ENT_QUOTES | ENT_HTML5) . '" defer></script>';

        if (stripos($html, '</body>') !== false) {
            return (string)preg_replace('#</body>#i', $script . '</body>', $html, 1);
        }
        if (stripos($html, '</head>') !== false) {
            return (string)preg_replace('#</head>#i', $script . '</head>', $html, 1);
        }

        return $html . $script;
    }

    private function injectDynamicScript(string $html, string $assetsUrl): string
    {
        if (str_contains($html, 'components/htmloptimizer/js/dynamic.js')) {
            return $html;
        }
        $script = '<script src="' . htmlspecialchars($assetsUrl . 'components/htmloptimizer/js/dynamic.js', ENT_QUOTES | ENT_HTML5) . '" defer></script>';
        if (stripos($html, '</body>') !== false) {
            return (string)preg_replace('#</body>#i', $script . '</body>', $html, 1);
        }
        return $html . $script;
    }

    private function injectHeadTag(string $html, string $tag): string
    {
        if (stripos($html, '</head>') === false) {
            return $html;
        }
        return (string)preg_replace('#</head>#i', $tag . "\n</head>", $html, 1);
    }

    private function injectResourceHints(string $html, array $tags): string
    {
        if ($tags === [] || stripos($html, '</head>') === false) {
            return $html;
        }
        $injected = implode("\n", $tags);
        return (string)preg_replace('#</head>#i', $injected . "\n</head>", $html, 1);
    }
}
