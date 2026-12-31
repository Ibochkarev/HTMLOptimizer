<?php

declare(strict_types=1);

namespace HtmlOptimizer;

use MODX\Revolution\modX;
use voku\helper\SimpleHtmlDomInterface;

/**
 * Independent iframe handler: Native Lazy Load only.
 */
class IframeHandler
{
    public function __construct(
        private modX $modx,
        private HtmlParser $parser,
        private array $config = [],
        private ?Diagnostics $diagnostics = null
    ) {
    }

    public function process(): void
    {
        if (!$this->getBool('iframe_enabled', false)) {
            return;
        }

        $selector = trim((string)($this->config['iframe_lazyload_selector'] ?? 'iframe'));
        $exclude = trim((string)($this->config['iframe_lazyload_exclude'] ?? ''));
        $includeIds = $selector === '' ? [] : $this->collectNodeIds(explode(',', $selector));
        $excludeIds = $exclude === '' ? [] : $this->collectNodeIds(explode(',', $exclude));

        foreach ($this->parser->find('iframe') as $iframe) {
            $this->diagnostics?->increment('iframes_found');
            $id = $this->parser->getNodeKey($iframe);

            if (isset($excludeIds[$id])) {
                $this->diagnostics?->recordSkip('iframe_excluded');
                continue;
            }
            if (!isset($includeIds[$id])) {
                continue;
            }
            if ($this->parser->hasAttribute($iframe, 'data-no-optimize')) {
                continue;
            }
            if ($this->parser->hasAttribute($iframe, 'loading')) {
                continue;
            }
            if (!$this->getBool('iframe_lazyload_enabled', true)) {
                continue;
            }

            $this->parser->setAttribute($iframe, 'loading', 'lazy');
            $this->diagnostics?->increment('iframes_processed');
        }
    }

    /**
     * @param string[] $selectors
     * @return array<string,true>
     */
    private function collectNodeIds(array $selectors): array
    {
        $ids = [];
        foreach ($selectors as $selector) {
            $selector = trim($selector);
            if ($selector === '') {
                continue;
            }
            try {
                foreach ($this->parser->find($selector) as $node) {
                    $tag = strtolower($node->getTag());
                    if ($tag === 'iframe') {
                        $ids[$this->parser->getNodeKey($node)] = true;
                        continue;
                    }
                    foreach ($node->find('iframe') as $descendant) {
                        $ids[$this->parser->getNodeKey($descendant)] = true;
                    }
                }
            } catch (\Throwable $e) {
                // ignore invalid selectors
            }
        }

        return $ids;
    }

    private function getBool(string $key, bool $default): bool
    {
        $value = $this->config[$key] ?? $default;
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
}
