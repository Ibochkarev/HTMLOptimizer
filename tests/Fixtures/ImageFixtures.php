<?php

declare(strict_types=1);

namespace HtmlOptimizer\Tests\Fixtures;

final class ImageFixtures
{
    public string $root;

    public function __construct()
    {
        $this->root = sys_get_temp_dir() . '/htmloptimizer_test_' . bin2hex(random_bytes(6)) . '/';
        mkdir($this->root . 'assets/images/', 0777, true);
        file_put_contents($this->root . 'assets/index.html', '<html></html>');

        $this->createGd('photo.jpg', 120, 80, IMAGETYPE_JPEG);
        $this->createGd('photo.png', 64, 32, IMAGETYPE_PNG);
        $this->createGd('photo.webp', 40, 20, IMAGETYPE_WEBP);
        $this->createGd('photo.gif', 10, 10, IMAGETYPE_GIF);
        $this->createGd('photo.bmp', 30, 15, IMAGETYPE_BMP);
        $this->createGd('широкий.jpg', 200, 100, IMAGETYPE_JPEG);
        $this->createGd('variant-wide.jpg', 200, 100, IMAGETYPE_JPEG);
        $this->createGd('variant-same.jpg', 400, 200, IMAGETYPE_JPEG);
        $this->createGd('variant-narrow.jpg', 100, 200, IMAGETYPE_JPEG);

        file_put_contents(
            $this->root . 'assets/images/icon.svg',
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10"/></svg>'
        );
        file_put_contents($this->root . 'assets/images/broken.jpg', 'not a real jpeg');

        if (class_exists(\Imagick::class) && in_array('AVIF', \Imagick::queryFormats(), true)) {
            $imagick = new \Imagick();
            $imagick->newImage(16, 9, new \ImagickPixel('#cccccc'));
            $imagick->setImageFormat('avif');
            $imagick->writeImage($this->root . 'assets/images/photo.avif');
            $imagick->clear();
        }
    }

    public function path(string $relative): string
    {
        return realpath($this->root) . DIRECTORY_SEPARATOR . ltrim($relative, '/');
    }

    public function exists(string $relative): bool
    {
        return is_file($this->path($relative));
    }

    public function cleanup(): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($this->root);
    }

    private function createGd(string $name, int $width, int $height, int $type): void
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 120, 160, 200));
        switch ($type) {
            case IMAGETYPE_JPEG:
                imagejpeg($image, $this->root . 'assets/images/' . $name, 85);
                break;
            case IMAGETYPE_PNG:
                imagepng($image, $this->root . 'assets/images/' . $name);
                break;
            case IMAGETYPE_WEBP:
                imagewebp($image, $this->root . 'assets/images/' . $name);
                break;
            case IMAGETYPE_GIF:
                imagegif($image, $this->root . 'assets/images/' . $name);
                break;
            case IMAGETYPE_BMP:
                imagebmp($image, $this->root . 'assets/images/' . $name);
                break;
        }
    }
}
