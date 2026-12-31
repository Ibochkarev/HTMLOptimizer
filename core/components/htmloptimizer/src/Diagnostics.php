<?php

declare(strict_types=1);

namespace HtmlOptimizer;

/**
 * Lightweight diagnostics collector. Disabled by default to avoid overhead.
 */
class Diagnostics
{
    private bool $enabled;
    private float $start;
    private int $fsCalls = 0;
    private int $cacheHits = 0;
    private int $cacheMisses = 0;

    /** @var array<string,mixed> */
    private array $metrics = [
        'images_found' => 0,
        'dimensions_added' => 0,
        'dimensions_existing' => 0,
        'external_skipped' => 0,
        'excluded' => 0,
        'srcset_processed' => 0,
        'lazyload_added' => 0,
        'placeholders_added' => 0,
        'iframes_found' => 0,
        'iframes_processed' => 0,
        'errors' => 0,
    ];

    /** @var array<string,int> */
    private array $skipped = [];

    public function __construct(bool $enabled = false)
    {
        $this->enabled = $enabled;
        $this->start = microtime(true);
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function increment(string $key, int $amount = 1): void
    {
        if (!$this->enabled) {
            return;
        }
        if (!isset($this->metrics[$key])) {
            $this->metrics[$key] = 0;
        }
        $this->metrics[$key] += $amount;
    }

    public function recordSkip(string $reason): void
    {
        if (!$this->enabled) {
            return;
        }
        if (!isset($this->skipped[$reason])) {
            $this->skipped[$reason] = 0;
        }
        $this->skipped[$reason]++;
    }

    public function fsCall(): void
    {
        if (!$this->enabled) {
            return;
        }
        $this->fsCalls++;
    }

    public function cacheHit(): void
    {
        if (!$this->enabled) {
            return;
        }
        $this->cacheHits++;
    }

    public function cacheMiss(): void
    {
        if (!$this->enabled) {
            return;
        }
        $this->cacheMisses++;
    }

    /**
     * @return array<string,mixed>
     */
    public function finish(): array
    {
        if (!$this->enabled) {
            return [];
        }

        $this->metrics['fs_calls'] = $this->fsCalls;
        $this->metrics['cache_hits'] = $this->cacheHits;
        $this->metrics['cache_misses'] = $this->cacheMisses;
        $this->metrics['processing_time_ms'] = round((microtime(true) - $this->start) * 1000, 2);
        $this->metrics['skipped'] = $this->skipped;

        return $this->metrics;
    }
}
