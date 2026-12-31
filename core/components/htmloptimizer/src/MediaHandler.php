<?php

declare(strict_types=1);

namespace HtmlOptimizer;

use MODX\Revolution\modX;
use voku\helper\SimpleHtmlDomInterface;

/**
 * Independent media handler: validates video attributes without changing playback.
 */
class MediaHandler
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
        if (!$this->getBool('media_enabled', false)) {
            return;
        }

        foreach ($this->parser->find('video') as $video) {
            // Do not alter autoplay, controls, muted, preload or src.
            // Ensure width/height are present only if already valid (no guessing).
            $width = $this->parser->getAttribute($video, 'width');
            $height = $this->parser->getAttribute($video, 'height');
            $hasWidth = $width !== '' && ctype_digit($width) && (int)$width > 0;
            $hasHeight = $height !== '' && ctype_digit($height) && (int)$height > 0;

            if (!$hasWidth || !$hasHeight) {
                $this->diagnostics?->recordSkip('video_missing_dimensions');
            }

            // Poster presence is informational only.
            if (!$this->parser->hasAttribute($video, 'poster')) {
                $this->diagnostics?->recordSkip('video_no_poster');
            }
        }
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
