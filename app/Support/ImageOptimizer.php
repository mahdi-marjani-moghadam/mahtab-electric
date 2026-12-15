<?php

namespace App\Support;

use GdImage;

class ImageOptimizer
{
    private const JPEG_QUALITY = 82;

    private const WEBP_QUALITY = 80;

    private const PNG_COMPRESSION = 9;

    private const MIN_SAVING_RATIO = 0.95;

    public static function optimize(string $path, ?int $maxWidth = null, ?int $maxHeight = null): bool
    {
        if (! is_file($path) || ! extension_loaded('gd')) {
            return false;
        }

        $originalSize = (int) (@filesize($path) ?: 0);
        $info = @getimagesize($path);

        if ($originalSize < 1 || $info === false) {
            return false;
        }

        $type = $info[2];

        if (! self::supports($type) || self::isAnimatedWebp($path, $type)) {
            return false;
        }

        $source = self::load($path, $type);

        if (! $source instanceof GdImage) {
            return false;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $hasAlpha = $type === IMAGETYPE_WEBP
            || ($type === IMAGETYPE_PNG && (self::pngHasAlpha($path) || imagecolortransparent($source) >= 0));

        $scale = 1.0;

        if ($maxWidth !== null && $maxWidth > 0) {
            $scale = min($scale, $maxWidth / $width);
        }

        if ($maxHeight !== null && $maxHeight > 0) {
            $scale = min($scale, $maxHeight / $height);
        }

        $resized = $scale < 1.0;
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        if ($resized) {
            $source = self::resize($source, $newWidth, $newHeight);
        }

        $temporaryPath = $path.'.opt-'.getmypid().'-'.bin2hex(random_bytes(4)).'.tmp';
        $encoded = self::encode($source, $temporaryPath, $type, $resized, $hasAlpha);

        if (! $encoded || ! is_file($temporaryPath)) {
            @unlink($temporaryPath);

            return false;
        }

        clearstatcache(true, $temporaryPath);
        $newSize = (int) filesize($temporaryPath);
        $shouldReplace = $resized
            ? $newSize < $originalSize
            : $newSize < (int) floor($originalSize * self::MIN_SAVING_RATIO);

        if (! $shouldReplace) {
            @unlink($temporaryPath);

            return false;
        }

        $permissions = @fileperms($path);

        if (! @rename($temporaryPath, $path)) {
            @unlink($temporaryPath);

            return false;
        }

        if ($permissions !== false) {
            @chmod($path, $permissions & 0777);
        }

        clearstatcache(true, $path);

        return true;
    }

    private static function supports(int $type): bool
    {
        return match ($type) {
            IMAGETYPE_JPEG => function_exists('imagecreatefromjpeg') && function_exists('imagejpeg'),
            IMAGETYPE_PNG => function_exists('imagecreatefrompng') && function_exists('imagepng'),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') && function_exists('imagewebp'),
            default => false,
        };
    }

    private static function isAnimatedWebp(string $path, int $type): bool
    {
        if ($type !== IMAGETYPE_WEBP) {
            return false;
        }

        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            return false;
        }

        $header = fread($handle, 64);
        fclose($handle);

        return is_string($header) && (str_contains($header, 'ANIM') || str_contains($header, 'ANMF'));
    }

    private static function pngHasAlpha(string $path): bool
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            return false;
        }

        $header = fread($handle, 26);
        fclose($handle);

        if (! is_string($header) || strlen($header) < 26) {
            return false;
        }

        $colorType = ord($header[25]);

        return $colorType === 4 || $colorType === 6;
    }

    private static function load(string $path, int $type): GdImage|false
    {
        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        };

        if (! $image instanceof GdImage) {
            return false;
        }

        if ($type === IMAGETYPE_PNG || $type === IMAGETYPE_WEBP) {
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }

        if ($type === IMAGETYPE_JPEG) {
            $image = self::applyExifOrientation($image, $path);
        }

        return $image;
    }

    private static function applyExifOrientation(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        switch ($orientation) {
            case 2:
                imageflip($image, IMG_FLIP_HORIZONTAL);
                break;
            case 3:
                $rotated = imagerotate($image, 180, 0);
                if ($rotated instanceof GdImage) {
                    $image = $rotated;
                }
                break;
            case 4:
                imageflip($image, IMG_FLIP_VERTICAL);
                break;
            case 5:
                $rotated = imagerotate($image, -90, 0);
                if ($rotated instanceof GdImage) {
                    imageflip($rotated, IMG_FLIP_HORIZONTAL);
                    $image = $rotated;
                }
                break;
            case 6:
                $rotated = imagerotate($image, -90, 0);
                if ($rotated instanceof GdImage) {
                    $image = $rotated;
                }
                break;
            case 7:
                $rotated = imagerotate($image, 90, 0);
                if ($rotated instanceof GdImage) {
                    imageflip($rotated, IMG_FLIP_HORIZONTAL);
                    $image = $rotated;
                }
                break;
            case 8:
                $rotated = imagerotate($image, 90, 0);
                if ($rotated instanceof GdImage) {
                    $image = $rotated;
                }
                break;
        }

        return $image;
    }

    private static function resize(GdImage $source, int $width, int $height): GdImage
    {
        $target = imagecreatetruecolor($width, $height);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagefill($target, 0, 0, imagecolorallocatealpha($target, 0, 0, 0, 127));
        imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        return $target;
    }

    private static function encode(GdImage $image, string $path, int $type, bool $resized, bool $hasAlpha): bool
    {
        if ($type === IMAGETYPE_JPEG) {
            imageinterlace($image, true);

            return @imagejpeg($image, $path, self::JPEG_QUALITY);
        }

        if ($type === IMAGETYPE_WEBP) {
            imagealphablending($image, false);
            imagesavealpha($image, true);

            return @imagewebp($image, $path, self::WEBP_QUALITY);
        }

        if (($resized || imageistruecolor($image)) && ! $hasAlpha) {
            imagetruecolortopalette($image, true, 256);
        } else {
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }

        return @imagepng($image, $path, self::PNG_COMPRESSION);
    }
}
