<?php

namespace App\Models;

use App\Support\ContentCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = ['key', 'value'];

    public static function get(string $key, ?string $default = null): ?string
    {
        $values = static::allValues();

        return $values[$key] ?? $default;
    }

    public static function set(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function allValues(): array
    {
        return ContentCache::remember('settings:all', fn (): array => static::query()->pluck('value', 'key')->all());
    }

    /**
     * @return array<int, array{label: string, url: string}>
     */
    public static function footerQuickLinks(): array
    {
        $links = json_decode((string) static::get('footer_quick_links'), true);

        if (is_array($links)) {
            return $links;
        }

        $links = [
            ['label' => 'خانه', 'url' => home_url()],
            ['label' => 'فروشگاه', 'url' => shop_url()],
        ];

        if ($blog = PostCategory::query()->first()) {
            $links[] = ['label' => 'وبلاگ', 'url' => content_url($blog->slug)];
        }

        $links[] = ['label' => 'درباره ما', 'url' => content_url('درباره-ما')];
        $links[] = ['label' => 'تماس با ما', 'url' => content_url('تماس-با-ما')];

        return $links;
    }
}
