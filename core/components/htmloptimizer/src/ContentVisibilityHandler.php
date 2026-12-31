<?php

declare(strict_types=1);

namespace HtmlOptimizer;

/**
 * Optional Content Visibility CSS generation (opt-in).
 */
class ContentVisibilityHandler
{
    public function __construct(
        private HtmlParser $parser,
        private array $config = []
    ) {
    }

    public function process(): ?string
    {
        if (!$this->getBool('content_visibility_enabled', false)) {
            return null;
        }

        $selector = trim((string)($this->config['content_visibility_selector'] ?? ''));
        if ($selector === '') {
            return null;
        }
        $intrinsic = trim((string)($this->config['content_visibility_intrinsic_size'] ?? '0 500px'));
        if ($intrinsic === '') {
            $intrinsic = '0 500px';
        }

        return '<style>' . $selector . '{content-visibility:auto;contain-intrinsic-size:' . $intrinsic . ';}</style>';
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
