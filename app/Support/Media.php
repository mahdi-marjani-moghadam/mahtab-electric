<?php

namespace App\Support;

class Media
{
    public static function url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//')) {
            return $path;
        }

        $path = ltrim($path, '/');

        if (str_starts_with($path, 'wp-content/uploads/')) {
            $path = substr($path, strlen('wp-content/uploads/'));
        }

        if (is_file(public_path('wp-content/uploads/'.$path))) {
            return asset('wp-content/uploads/'.$path);
        }

        $legacy = rtrim((string) config('app.legacy_media_url'), '/');

        if ($legacy !== '') {
            return $legacy.'/'.$path;
        }

        return asset('wp-content/uploads/'.$path);
    }

    public static function legacyBase(): string
    {
        return rtrim((string) config('app.legacy_media_url'), '/');
    }
}
