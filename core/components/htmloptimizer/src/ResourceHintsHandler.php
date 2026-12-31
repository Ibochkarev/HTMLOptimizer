<?php

declare(strict_types=1);

namespace HtmlOptimizer;

use MODX\Revolution\modX;

/**
 * Managed Resource Hints generation (no auto-scanning).
 */
class ResourceHintsHandler
{
    private const ALLOWED_RELS = ['preconnect', 'dns-prefetch', 'preload', 'prefetch', 'modulepreload'];

    /** @var string[] */
    private array $tags = [];

    public function __construct(
        private modX $modx,
        private HtmlParser $parser,
        private array $config = [],
        private ?Diagnostics $diagnostics = null
    ) {
    }

    public function process(): void
    {
        if (!$this->getBool('resource_hints_enabled', false)) {
            return;
        }

        $raw = (string)($this->config['resource_hints'] ?? '');
        $raw = trim($raw);
        if ($raw === '') {
            return;
        }

        $hints = json_decode($raw, true);
        if (!is_array($hints)) {
            return;
        }

        // Collect existing hints to avoid duplicates.
        $existing = [];
        foreach ($this->parser->find('link') as $link) {
            $rel = strtolower($this->parser->getAttribute($link, 'rel'));
            $href = $this->parser->getAttribute($link, 'href');
            if ($rel !== '' && $href !== '') {
                $existing[$rel . '|' . $href] = true;
            }
        }

        $this->tags = [];

        foreach ($hints as $hint) {
            if (!is_array($hint)) {
                continue;
            }
            $rel = strtolower((string)($hint['rel'] ?? ''));
            $href = (string)($hint['href'] ?? '');
            if ($rel === '' || $href === '' || !in_array($rel, self::ALLOWED_RELS, true)) {
                continue;
            }
            if (isset($existing[$rel . '|' . $href])) {
                continue;
            }

            $parts = ['rel="' . htmlspecialchars($rel, ENT_QUOTES) . '"', 'href="' . htmlspecialchars($href, ENT_QUOTES) . '"'];
            if (isset($hint['as'])) {
                $parts[] = 'as="' . htmlspecialchars((string)$hint['as'], ENT_QUOTES) . '"';
            }
            if (isset($hint['type'])) {
                $parts[] = 'type="' . htmlspecialchars((string)$hint['type'], ENT_QUOTES) . '"';
            }
            if (isset($hint['crossorigin'])) {
                $parts[] = 'crossorigin="' . htmlspecialchars((string)$hint['crossorigin'], ENT_QUOTES) . '"';
            }
            if (isset($hint['media'])) {
                $parts[] = 'media="' . htmlspecialchars((string)$hint['media'], ENT_QUOTES) . '"';
            }

            $this->tags[] = '<link ' . implode(' ', $parts) . '>';
        }
    }

    /**
     * @return string[]
     */
    public function getTags(): array
    {
        return $this->tags ?? [];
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
