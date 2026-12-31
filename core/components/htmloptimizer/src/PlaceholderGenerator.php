<?php

declare(strict_types=1);

namespace HtmlOptimizer;

/**
 * Generates compact inline SVG placeholders and their data: URIs.
 */
class PlaceholderGenerator
{
    public static function sanitizeColor(string $color): string
    {
        $color = trim($color);
        if ($color === '') {
            return '#eeeeee';
        }
        // Allow only safe CSS color tokens.
        if (preg_match('/[^a-zA-Z0-9#(),.\s%-]/', $color)) {
            return '#eeeeee';
        }

        return $color;
    }

    public static function svg(int $width, int $height, string $color = '#eeeeee'): string
    {
        $color = self::sanitizeColor($color);
        $width = max(1, $width);
        $height = max(1, $height);

        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height
            . '" viewBox="0 0 ' . $width . ' ' . $height . '">'
            . '<rect width="100%" height="100%" fill="' . $color . '"/></svg>';
    }

    public static function dataUri(int $width, int $height, string $color = '#eeeeee'): string
    {
        return 'data:image/svg+xml,' . rawurlencode(self::svg($width, $height, $color));
    }
}
