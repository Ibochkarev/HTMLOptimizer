<?php

declare(strict_types=1);

namespace HtmlOptimizer;

/**
 * Optional Speculation Rules API injection (opt-in).
 */
class SpeculationRulesHandler
{
    public function __construct(
        private HtmlParser $parser,
        private array $config = []
    ) {
    }

    public function process(): ?string
    {
        if (!$this->getBool('speculation_rules_enabled', false)) {
            return null;
        }

        $raw = trim((string)($this->config['speculation_rules'] ?? ''));
        if ($raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return null;
        }

        return '<script type="speculationrules">' . $raw . '</script>';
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
