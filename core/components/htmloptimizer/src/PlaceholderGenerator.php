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

    /**
     * Generate a tiny blurred JPEG placeholder as a data URI using GD.
     * Returns null when GD or the source format is unsupported.
     */
    public static function blurDataUri(string $file, int $size = 16): ?string
    {
        if (!function_exists('imagecreatetruecolor') || !is_file($file)) {
            return null;
        }

        $info = @getimagesize($file);
        if (!is_array($info) || empty($info[0]) || empty($info[1])) {
            return null;
        }

        $srcW = (int)$info[0];
        $srcH = (int)$info[1];
        $mime = (string)($info['mime'] ?? '');

        $source = null;
        if ($mime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
            $source = @imagecreatefromjpeg($file);
        } elseif ($mime === 'image/png' && function_exists('imagecreatefrompng')) {
            $source = @imagecreatefrompng($file);
        } elseif ($mime === 'image/gif' && function_exists('imagecreatefromgif')) {
            $source = @imagecreatefromgif($file);
        } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
            $source = @imagecreatefromwebp($file);
        }

        if (!($source instanceof \GdImage)) {
            return null;
        }

        $size = max(4, $size);
        $ratio = $srcH / max(1, $srcW);
        $dstW = $size;
        $dstH = max(1, (int)round($size * $ratio));

        $thumb = imagecreatetruecolor($dstW, $dstH);
        if ($thumb === false) {
            imagedestroy($source);
            return null;
        }
        imagecopyresampled($thumb, $source, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
        if (function_exists('imagefilter')) {
            imagefilter($thumb, IMG_FILTER_GAUSSIAN_BLUR);
            imagefilter($thumb, IMG_FILTER_GAUSSIAN_BLUR);
        }

        ob_start();
        imagejpeg($thumb, null, 40);
        $jpeg = (string)ob_get_clean();

        // imagedestroy() is a no-op since PHP 8.0; omitted for PHP 8.5+ deprecation safety.

        if ($jpeg === '') {
            return null;
        }

        return 'data:image/jpeg;base64,' . base64_encode($jpeg);
    }
}
