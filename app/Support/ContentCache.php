<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ContentCache
{
    private const VERSION_KEY = 'content:version';

    public const TTL = 3600;

    private static ?string $version = null;

    public static function remember(string $key, callable $callback, ?int $seconds = null): mixed
    {
        return Cache::remember(
            'content:'.static::version().':'.$key,
            $seconds ?? static::TTL,
            $callback,
        );
    }

    public static function flush(): void
    {
        static::$version = (string) Str::uuid();

        Cache::forever(self::VERSION_KEY, static::$version);
    }

    public static function version(): string
    {
        return static::$version ??= (string) Cache::rememberForever(
            self::VERSION_KEY,
            fn (): string => (string) Str::uuid(),
        );
    }
}
