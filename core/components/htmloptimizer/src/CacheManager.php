<?php

declare(strict_types=1);

namespace HtmlOptimizer;

use MODX\Revolution\modX;
use xPDO\xPDO;

/**
 * Caches image metadata through the standard MODX/xPDO cache manager.
 * No custom database tables or standalone file cache are used.
 */
class CacheManager
{
    private const CACHE_PARTITION = 'htmloptimizer';

    private bool $enabled;

    private int $ttl;

    public function __construct(private modX $modx, bool $enabled = true, int $ttl = 86400)
    {
        $this->enabled = $enabled;
        $this->ttl = $ttl > 0 ? $ttl : 86400;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function get(string $key): ?array
    {
        if (!$this->enabled) {
            return null;
        }

        $cache = $this->modx->getCacheManager();
        if ($cache === null) {
            return null;
        }

        $data = $cache->get($key, [xPDO::OPT_CACHE_KEY => self::CACHE_PARTITION]);

        return is_array($data) ? $data : null;
    }

    public function set(string $key, array $data): void
    {
        if (!$this->enabled) {
            return;
        }

        $cache = $this->modx->getCacheManager();
        if ($cache === null) {
            return;
        }

        $cache->set($key, $data, $this->ttl, [xPDO::OPT_CACHE_KEY => self::CACHE_PARTITION]);
    }
}
