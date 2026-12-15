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

if (! function_exists('shop_url')) {
    function shop_url(int $page = 1): string
    {
        $url = $page > 1
            ? route('catalog.page', ['page' => $page])
            : route('catalog.index');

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
