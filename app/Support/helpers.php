<?php

use App\Models\Setting;
use App\Support\Media;

if (! function_exists('setting')) {
    function setting(string $key, ?string $default = null): ?string
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('media_url')) {
    function media_url(?string $path): ?string
    {
        return Media::url($path);
    }
}

if (! function_exists('content_url')) {
    function content_url(string $slug, int $page = 1): string
    {
        $url = $page > 1
            ? route('content.page', ['slug' => $slug, 'page' => $page])
            : route('content', $slug);

        return rtrim($url, '/').'/';
    }
}

if (! function_exists('brand_url')) {
    function brand_url(string $slug, int $page = 1): string
    {
        $url = $page > 1
            ? route('brand.page', ['slug' => $slug, 'page' => $page])
            : route('brand', ['slug' => $slug]);

        return rtrim($url, '/').'/';
    }
}

if (! function_exists('home_url')) {
    function home_url(): string
    {
        return rtrim(url('/'), '/').'/';
    }
}

if (! function_exists('search_url')) {
    function search_url(): string
    {
        return rtrim(route('search'), '/').'/';
    }
}

if (! function_exists('vite_asset_file')) {
    function vite_asset_file(string $entry): string
    {
        $manifest = json_decode((string) @file_get_contents(public_path('build/manifest.json')), true);
        $file = is_array($manifest) ? ($manifest[$entry]['file'] ?? null) : null;

        if (! is_string($file)) {
            throw new RuntimeException("Vite entry [{$entry}] was not found in the manifest.");
        }

        return $file;
    }
}

if (! function_exists('vite_asset')) {
    function vite_asset(string $entry): string
    {
        return (string) file_get_contents(public_path('build/'.vite_asset_file($entry)));
    }
}

if (! function_exists('vite_asset_url')) {
    function vite_asset_url(string $entry): string
    {
        return asset('build/'.vite_asset_file($entry));
    }
}
