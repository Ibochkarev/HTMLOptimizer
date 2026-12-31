<?php

declare(strict_types=1);

namespace HtmlOptimizer;

use MODX\Revolution\modX;
use voku\helper\SimpleHtmlDomInterface;

/**
 * Image handler: dimensions, native lazy load and SVG placeholders.
 */
class ImageOptimizer
{
    private const RATIO_TOLERANCE = 0.001;
    private const RATIO_FLOOR = 0.0001;

    private int $placeholderCount = 0;

    /** @var array<string, true> Hard-skip: no processing at all (e.g. data-no-optimize). */
    private array $hardSkipNodeIds = [];

    /** @var array<string, true> Deferred-loading exclusions: no lazy/placeholder, dimensions still apply. */
    private array $excludedNodeIds = [];

    /** @var array<string, true> */
    private array $lazyloadCandidateIds = [];

    /** @var array<string, true> */
    private array $placeholderNodeIds = [];

    /** @var array<string, true> */
    private array $priorityNodeIds = [];

    /** @var array<string, true> */
    private array $eagerNodeIds = [];

    /** @var array<string, true> */
    private array $lowPriorityNodeIds = [];

    private ?Diagnostics $diagnostics;

    public function __construct(
        private modX $modx,
        private HtmlParser $parser,
        private ImageDimensions $dimensions,
        private array $config = [],
        ?Diagnostics $diagnostics = null
    ) {
        $this->diagnostics = $diagnostics;
    }

    /**
     * Apply enabled handlers to all <img> elements.
     */
    public function process(): void
    {
        $this->placeholderCount = 0;
        $this->placeholderNodeIds = [];
        $this->buildExclusionSets();

        foreach ($this->parser->find('img') as $img) {
            $this->processImage($img);
        }
    }

    public function getPlaceholderCount(): int
    {
        return $this->placeholderCount;
    }

    private function processImage(SimpleHtmlDomInterface $img): void
    {
        $id = $this->parser->getNodeKey($img);

        if (isset($this->hardSkipNodeIds[$id])) {
            $this->diagnostics?->recordSkip('hard_skip');
            $this->diagnostics?->increment('excluded');
            return;
        }

        if ($this->getConfig('dimensions_enabled', true)) {
            $this->addDimensions($img, $id);
        }

        if ($this->getConfig('priority_enabled', false)) {
            $this->applyPriority($img, $id);
        }

        $placeholderEnabled = (bool)$this->getConfig('placeholder_enabled', false);
        $blurEnabled = (bool)$this->getConfig('blur_placeholder_enabled', false);
        if (($placeholderEnabled || $blurEnabled) && !isset($this->excludedNodeIds[$id])) {
            $this->addPlaceholder($img, $id);
        }

        if (isset($this->excludedNodeIds[$id])) {
            $this->diagnostics?->recordSkip('excluded_selector');
            $this->diagnostics?->increment('excluded');
            return;
        }

        if ($this->getConfig('lazyload_enabled', true)
            && $this->getConfig('lazyload_selector', '') !== ''
            && !isset($this->placeholderNodeIds[$id])
        ) {
            $this->addLazyLoad($img, $id);
        }
    }

    private function buildExclusionSets(): void
    {
        $configured = trim((string)$this->getConfig('lazyload_exclude', ''));

        // Hard-skip for explicit opt-out attribute and any img inside such a container.
        $this->hardSkipNodeIds = $this->collectNodeIds(['img[data-no-optimize]', '[data-no-optimize]']);

        // Deferred-loading exclusions: block lazy/placeholder but keep dimensions.
        $deferredSelectors = array_merge(
            ['.no-lazy', '.hero img', 'img[fetchpriority="high"]'],
            $configured !== '' ? array_map('trim', explode(',', $configured)) : []
        );
        $this->excludedNodeIds = $this->collectNodeIds($deferredSelectors);

        $include = trim((string)$this->getConfig('lazyload_selector', ''));
        $this->lazyloadCandidateIds = $include === '' ? [] : $this->collectNodeIds(explode(',', $include));

        if ($this->getConfig('priority_enabled', false)) {
            $this->priorityNodeIds = $this->collectNodeIds(explode(',', (string)$this->getConfig('priority_selector', '')));
            $this->eagerNodeIds = $this->collectNodeIds(explode(',', (string)$this->getConfig('eager_selector', '')));
            $this->lowPriorityNodeIds = $this->collectNodeIds(explode(',', (string)$this->getConfig('low_priority_selector', '')));
        }
    }

    private function addPlaceholder(SimpleHtmlDomInterface $img, string $id): void
    {
        $src = $this->parser->getAttribute($img, 'src');
        if ($src === '' || str_starts_with(strtolower($src), 'data:')) {
            return;
        }

        $blurEnabled = (bool)$this->getConfig('blur_placeholder_enabled', false);
        $svgEnabled = (bool)$this->getConfig('placeholder_enabled', false);
        if ($blurEnabled && !$svgEnabled) {
            $this->addBlurPlaceholder($img, $id, $src);
            return;
        }

        // Skip custom loaders and responsive/art-directed sources.
        if ($this->parser->hasAttribute($img, 'data-src')
            || $this->parser->getAttribute($img, 'srcset') !== ''
            || $this->parser->getAttribute($img, 'sizes') !== ''
        ) {
            return;
        }

        $parent = $img->parentNode();
        if ($parent !== null && strtolower($parent->getTag()) === 'picture') {
            return;
        }

        // Already processed (idempotency).
        if ($this->parser->hasAttribute($img, 'data-ho-placeholder')) {
            return;
        }

        // Existing loading attribute means a user-managed loading strategy.
        if ($this->parser->hasAttribute($img, 'loading')) {
            return;
        }

        $width = 0;
        $height = 0;
        $existingWidth = $this->parser->getAttribute($img, 'width');
        $existingHeight = $this->parser->getAttribute($img, 'height');
        $dimensionsEnabled = (bool)$this->getConfig('dimensions_enabled', true);

        $hasBoth = $existingWidth !== '' && ctype_digit($existingWidth) && (int)$existingWidth > 0
            && $existingHeight !== '' && ctype_digit($existingHeight) && (int)$existingHeight > 0;

        if ($hasBoth) {
            $width = (int)$existingWidth;
            $height = (int)$existingHeight;
        } elseif ($dimensionsEnabled) {
            $info = $this->dimensions->getDimensions($src);
            if ($info === null) {
                return;
            }
            $width = $info['width'];
            $height = $info['height'];
            // Use intrinsic dimensions consistently (do not mix with a partial user value).
            $this->parser->setAttribute($img, 'width', (string)$width);
            $this->parser->setAttribute($img, 'height', (string)$height);
        } else {
            return;
        }

        if ($width <= 0 || $height <= 0) {
            return;
        }

        $color = (string)$this->getConfig('placeholder_color', '#eeeeee');
        $placeholder = PlaceholderGenerator::dataUri($width, $height, $color);

        $this->parser->setAttribute($img, 'data-src', $src);
        $this->parser->setAttribute($img, 'src', $placeholder);
        $this->parser->setAttribute($img, 'data-ho-placeholder', '1');

        $this->placeholderNodeIds[$id] = true;
        $this->placeholderCount++;
        $this->diagnostics?->increment('placeholders_added');
    }

    private function applyPriority(SimpleHtmlDomInterface $img, string $id): void
    {
        $existingFetch = $this->parser->getAttribute($img, 'fetchpriority');
        $existingLoading = $this->parser->getAttribute($img, 'loading');

        if (isset($this->priorityNodeIds[$id]) && $existingFetch === '') {
            // Do not combine lazy with high priority.
            if ($existingLoading !== 'lazy') {
                $this->parser->setAttribute($img, 'fetchpriority', 'high');
            }
        }

        if (isset($this->eagerNodeIds[$id]) && $existingLoading === '') {
            $this->parser->setAttribute($img, 'loading', 'eager');
        }

        if (isset($this->lowPriorityNodeIds[$id]) && $existingFetch === '') {
            $this->parser->setAttribute($img, 'fetchpriority', 'low');
        }
    }

    private function addBlurPlaceholder(SimpleHtmlDomInterface $img, string $id, string $src): void
    {
        if ($this->parser->hasAttribute($img, 'data-src')
            || $this->parser->getAttribute($img, 'srcset') !== ''
            || $this->parser->getAttribute($img, 'sizes') !== ''
            || $this->parser->hasAttribute($img, 'loading')
        ) {
            return;
        }

        $parent = $img->parentNode();
        if ($parent !== null && strtolower($parent->getTag()) === 'picture') {
            return;
        }

        $file = $this->dimensions->resolveLocalFile($src);
        if ($file === null) {
            return;
        }

        $size = (int)$this->getConfig('blur_placeholder_size', 16);
        $blur = PlaceholderGenerator::blurDataUri($file, $size);
        if ($blur === null) {
            return;
        }

        $this->parser->setAttribute($img, 'data-src', $src);
        $this->parser->setAttribute($img, 'src', $blur);
        $this->parser->setAttribute($img, 'data-ho-placeholder', '1');
        $this->parser->setAttribute($img, 'data-ho-blur', '1');

        $this->placeholderNodeIds[$id] = true;
        $this->placeholderCount++;
        $this->diagnostics?->increment('placeholders_added');
    }

    private function addLazyLoad(SimpleHtmlDomInterface $img, string $id): void
    {
        if (!isset($this->lazyloadCandidateIds[$id]) || isset($this->excludedNodeIds[$id])) {
            return;
        }

        // Never lazy-load high-priority images.
        if ($this->parser->getAttribute($img, 'fetchpriority') === 'high') {
            return;
        }

        if ($this->parser->hasAttribute($img, 'loading')) {
            return;
        }

        if ($this->parser->getAttribute($img, 'src') === '') {
            return;
        }

        // Avoid lazy-loading images without explicit dimensions (CLS risk).
        $w = $this->parser->getAttribute($img, 'width');
        $h = $this->parser->getAttribute($img, 'height');
        if (!($w !== '' && ctype_digit($w) && (int)$w > 0 && $h !== '' && ctype_digit($h) && (int)$h > 0)) {
            return;
        }

        $this->parser->setAttribute($img, 'loading', 'lazy');
        $this->diagnostics?->increment('lazyload_added');
    }

    /**
     * @param string[] $selectors
     * @return array<string, true>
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
                    if ($tag === 'img') {
                        $ids[$this->parser->getNodeKey($node)] = true;
                        continue;
                    }
                    // Container selector: exclude every img inside the matched node.
                    foreach ($node->find('img') as $descendant) {
                        $ids[$this->parser->getNodeKey($descendant)] = true;
                    }
                }
            } catch (\Throwable $e) {
                if ((bool)(int)$this->modx->getOption('htmloptimizer_debug', null, 0)) {
                    $this->modx->log(\MODX\Revolution\modX::LOG_LEVEL_ERROR, '[HtmlOptimizer] Invalid CSS selector "' . $selector . '": ' . $e->getMessage());
                }
            }
        }

        return $ids;
    }

    private function addDimensions(SimpleHtmlDomInterface $img, string $id): void
    {
        $existingWidth = $this->parser->getAttribute($img, 'width');
        $existingHeight = $this->parser->getAttribute($img, 'height');
        $hasValidWidth = $existingWidth !== '' && ctype_digit($existingWidth) && (int)$existingWidth > 0;
        $hasValidHeight = $existingHeight !== '' && ctype_digit($existingHeight) && (int)$existingHeight > 0;

        if ($hasValidWidth && $hasValidHeight) {
            $this->diagnostics?->increment('dimensions_existing');
            return;
        }

        // Never overwrite a correct dimension or guess the missing one.
        if ($hasValidWidth || $hasValidHeight) {
            $this->diagnostics?->recordSkip('partial_dimensions');
            return;
        }

        $src = $this->parser->getAttribute($img, 'src');
        if ($src === '') {
            return;
        }

        $srcInfo = $this->dimensions->getDimensions($src);
        if ($srcInfo === null) {
            return;
        }

        $candidates = $this->collectCandidateUrls($img);
        if ($candidates !== null && !$this->haveConsistentRatio($candidates)) {
            return;
        }

        $this->parser->setAttribute($img, 'width', (string)$srcInfo['width']);
        $this->parser->setAttribute($img, 'height', (string)$srcInfo['height']);
        $this->diagnostics?->increment('dimensions_added');
    }

    /**
     * Collect all image source candidates, or null when there are none besides src.
     *
     * @return string[]|null
     */
    private function collectCandidateUrls(SimpleHtmlDomInterface $img): ?array
    {
        $srcset = $this->parser->getAttribute($img, 'srcset');
        $sizes = $this->parser->getAttribute($img, 'sizes');
        $parent = $img->parentNode();
        $inPicture = $parent !== null && strtolower($parent->getTag()) === 'picture';

        if ($srcset === '' && $sizes === '' && !$inPicture) {
            return null;
        }

        $urls = [];
        if ($srcset !== '') {
            $urls = array_merge($urls, $this->parseSrcsetUrls($srcset));
        }

        if ($inPicture) {
            foreach ($this->parser->find('source') as $source) {
                $sourceParent = $source->parentNode();
                if ($sourceParent !== null && $sourceParent->getNode()->isSameNode($parent->getNode())) {
                    $urls = array_merge($urls, $this->parseSrcsetUrls($this->parser->getAttribute($source, 'srcset')));
                }
            }
        }

        $src = $this->parser->getAttribute($img, 'src');
        if ($src !== '') {
            $urls[] = $src;
        }

        return array_values(array_unique($urls));
    }

    /**
     * @return string[]
     */
    private function parseSrcsetUrls(string $srcset): array
    {
        $urls = [];
        $srcset = trim($srcset);
        if ($srcset === '') {
            return $urls;
        }

        // Handle data: URIs, which may contain commas, by rejoining fragments
        // that belong to an unfinished data: candidate.
        $fragments = preg_split('/\s*,\s*/', $srcset) ?: [];
        $candidates = [];
        $buffer = '';
        foreach ($fragments as $fragment) {
            $fragment = trim($fragment);
            if ($fragment === '') {
                continue;
            }
            if ($buffer !== '') {
                $buffer .= ', ' . $fragment;
            } else {
                $buffer = $fragment;
            }
            $isDataUri = str_starts_with(strtolower($buffer), 'data:');
            $hasDescriptor = (bool)preg_match('/\d+(?:\.\d+)?[wx]\s*$/', $buffer);
            $bareUrl = !str_contains(trim($buffer), ' ');
            if (!$isDataUri || $hasDescriptor || $bareUrl) {
                $candidates[] = $buffer;
                $buffer = '';
            }
        }
        if ($buffer !== '') {
            $candidates[] = $buffer;
        }

        foreach ($candidates as $candidate) {
            $parts = preg_split('/\s+/', trim($candidate));
            if (!empty($parts[0])) {
                $urls[] = $parts[0];
            }
        }

        return $urls;
    }

    /**
     * @param string[] $urls
     */
    private function haveConsistentRatio(array $urls): bool
    {
        $ratio = null;
        foreach ($urls as $url) {
            $info = $this->dimensions->getDimensions($url);
            if ($info === null || $info['height'] <= 0) {
                return false;
            }
            $current = $info['width'] / $info['height'];
            if ($ratio === null) {
                $ratio = $current;
                continue;
            }
            if (abs($current - $ratio) / max($ratio, self::RATIO_FLOOR) > self::RATIO_TOLERANCE) {
                return false;
            }
        }

        return $ratio !== null;
    }

    private function getConfig(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? $default;
    }
}
