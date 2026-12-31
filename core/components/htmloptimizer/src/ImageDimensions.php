<?php

declare(strict_types=1);

namespace HtmlOptimizer;

use MODX\Revolution\modX;

/**
 * Safely maps local image URLs to files and reads dimensions/MIME.
 *
 * Only raster files inside the site root are inspected; external URLs,
 * SVG and data URIs are ignored. No network requests are performed.
 */
class ImageDimensions
{
    private const ALLOWED_MIME = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/bmp',
        'image/x-ms-bmp',
        'image/avif',
        // (icon types intentionally excluded: not in the documented supported set)
    ];

    /** @var array<string, array|null> Per-request memoization by resolved path. */
    private array $memo = [];

    private string $baseUrl;

    private string $basePath;

    private string $siteHost;

    private CacheManager $cache;

    private ?Diagnostics $diagnostics;

    public function __construct(
        private modX $modx,
        ?CacheManager $cache = null,
        ?Diagnostics $diagnostics = null
    ) {
        $this->diagnostics = $diagnostics;
        $baseUrl = (string)$modx->getOption('base_url', null, '/');
        $this->baseUrl = '/' . trim($baseUrl, '/') . '/';
        if ($this->baseUrl === '//') {
            $this->baseUrl = '/';
        }

        $configuredBasePath = (string)$modx->getOption('base_path', null, '');
        if ($configuredBasePath === '' && defined('MODX_BASE_PATH')) {
            $configuredBasePath = MODX_BASE_PATH;
        }
        if ($configuredBasePath === '') {
            $configuredBasePath = dirname(__DIR__, 4) . '/';
        }
        $this->basePath = rtrim($configuredBasePath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        $siteUrl = (string)$modx->getOption('site_url', null, '');
        $host = $siteUrl !== '' ? parse_url($siteUrl, PHP_URL_HOST) : null;
        if (!is_string($host) || $host === '') {
            $host = isset($_SERVER['HTTP_HOST']) ? (string)$_SERVER['HTTP_HOST'] : '';
        }
        $this->siteHost = strtolower(preg_replace('/:\d+$/', '', $host) ?? '');

        $cacheEnabled = $this->modx->getOption('htmloptimizer_cache_enabled', null, 1);
        if (is_string($cacheEnabled)) {
            $normalized = strtolower(trim($cacheEnabled));
            $cacheEnabled = in_array($normalized, ['1', 'true', 'yes', 'on'], true);
        }
        $this->cache = $cache ?? new CacheManager(
            $this->modx,
            (bool)$cacheEnabled,
            (int)$this->modx->getOption('htmloptimizer_cache_ttl', null, 86400)
        );
    }

    /**
     * Resolve a URL to a real file inside the allowed site root, or null.
     */
    public function resolveLocalFile(string $url): ?string
    {
        $url = trim($url);
        if ($url === '' || str_contains($url, "\0") || str_contains($url, '\\')) {
            return null;
        }

        $path = $this->extractPath($url);
        if ($path === null) {
            return null;
        }

        $path = rawurldecode($path);
        if ($path === '' || str_contains($path, "\0") || str_contains($path, '\\')) {
            return null;
        }

        if (!str_starts_with($path, '/')) {
            $path = $this->resolveRelativePath($path);
        }

        $path = $this->normalizeAbsolutePath($path);
        if ($path === null || !str_starts_with($path, $this->baseUrl)) {
            return null;
        }

        $relative = substr($path, strlen($this->baseUrl));
        if ($relative === '') {
            return null;
        }

        $root = realpath($this->basePath);
        if ($root === false) {
            return null;
        }
        $root = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        $candidate = realpath($root . str_replace('/', DIRECTORY_SEPARATOR, $relative));
        if ($candidate === false || !str_starts_with($candidate, $root) || !is_file($candidate)) {
            return null;
        }

        $this->diagnostics?->fsCall();

        return $candidate;
    }

    /**
     * Return ['width' => int, 'height' => int, 'mime' => string, 'type' => string] or null.
     */
    public function getDimensions(string $url): ?array
    {
        $file = $this->resolveLocalFile($url);
        if ($file === null) {
            return null;
        }

        $size = @filesize($file);
        $mtime = @filemtime($file);
        if ($size === false || $mtime === false) {
            $memoKey = $file . '|missing';
            if (array_key_exists($memoKey, $this->memo)) {
                return $this->memo[$memoKey];
            }
            return $this->memo[$memoKey] = null;
        }

        $memoKey = $file . '|' . $size . '|' . $mtime;
        if (array_key_exists($memoKey, $this->memo)) {
            return $this->memo[$memoKey];
        }

        $key = 'dimensions/' . md5($memoKey);
        $cached = $this->cache->get($key);
        if (is_array($cached)) {
            if (!empty($cached['missing'])) {
                $this->diagnostics?->cacheHit();
                return $this->memo[$memoKey] = null;
            }
            if (isset($cached['width'], $cached['height'])) {
                $this->diagnostics?->cacheHit();
                return $this->memo[$memoKey] = $cached;
            }
        }
        $this->diagnostics?->cacheMiss();

        $result = $this->readFile($file);
        if ($result === null) {
            $this->cache->set($key, ['missing' => true]);
        } else {
            $this->cache->set($key, $result);
        }

        return $this->memo[$memoKey] = $result;
    }

    /**
     * @return array{width:int,height:int,mime:string,type:string}|null
     */
    private function readFile(string $file): ?array
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($file);
        if (!in_array(strtolower($mime), self::ALLOWED_MIME, true)) {
            return null;
        }

        $info = @getimagesize($file);
        if (!is_array($info) || empty($info[0]) || empty($info[1])) {
            return null;
        }

        $type = isset($info['mime']) ? strtolower((string)$info['mime']) : $mime;
        if (!in_array($type, self::ALLOWED_MIME, true)) {
            return null;
        }

        return [
            'width' => (int)$info[0],
            'height' => (int)$info[1],
            'mime' => $mime,
            'type' => $type,
        ];
    }

    private function extractPath(string $url): ?string
    {
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $url)) {
            if (!preg_match('#^https?://#i', $url)) {
                return null;
            }
            $parts = parse_url($url);
            if (!is_array($parts) || empty($parts['host'])) {
                return null;
            }
            $host = strtolower(preg_replace('/:\d+$/', '', (string)$parts['host']) ?? '');
            if ($this->siteHost === '' || $host !== $this->siteHost) {
                return null;
            }

            return $parts['path'] ?? null;
        }

        if (str_starts_with($url, '//')) {
            $parts = parse_url('http:' . $url);
            if (!is_array($parts) || empty($parts['host'])) {
                return null;
            }
            $host = strtolower(preg_replace('/:\d+$/', '', (string)$parts['host']) ?? '');
            if ($this->siteHost === '' || $host !== $this->siteHost) {
                return null;
            }

            return $parts['path'] ?? null;
        }

        $cut = strcspn($url, '?#');

        return substr($url, 0, $cut);
    }

    private function resolveRelativePath(string $relative): string
    {
        $uri = '';
        $resource = $this->modx->resource;
        if (is_object($resource) && method_exists($resource, 'get')) {
            $uri = (string)($resource->get('uri') ?? '');
            if ($uri === '' && isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])) {
                $uri = (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
            }
        } elseif (isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])) {
            $uri = (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        }

        if ($uri === '' || !is_string($uri)) {
            return $this->baseUrl . $relative;
        }

        if (!str_starts_with($uri, '/')) {
            $uri = $this->baseUrl . $uri;
        }

        $dir = rtrim(dirname($uri), '/');

        return ($dir !== '' ? $dir : '') . '/' . $relative;
    }

    /**
     * Collapse '.' and '..' segments; reject attempts to escape the web root.
     */
    private function normalizeAbsolutePath(string $path): ?string
    {
        $stack = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                if ($stack === []) {
                    return null;
                }
                array_pop($stack);
                continue;
            }
            $stack[] = $segment;
        }

        return '/' . implode('/', $stack);
    }
}
