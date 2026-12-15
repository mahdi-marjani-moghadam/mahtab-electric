<?php

namespace App\Models;

use App\Support\ContentCache;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    use HasFactory;

    protected $fillable = ['parent_id', 'title', 'url', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return Collection<int, self>
     */
    public static function navigation(): Collection
    {
        return ContentCache::remember('menu:navigation', fn (): Collection => static::query()
            ->active()
            ->whereNull('parent_id')
            ->with(['children' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get());
    }

    public function link(): string
    {
        $url = trim((string) $this->url);

        if ($url === '') {
            return home_url();
        }

        if (preg_match('#^(https?:)?//|^(mailto|tel):#i', $url) || str_starts_with($url, '#')) {
            return $url;
        }

        $path = trim(rawurldecode($url), '/');

        if ($path === '') {
            return home_url();
        }

        return rtrim(url('/'), '/').'/'.implode('/', array_map('rawurlencode', explode('/', $path))).'/';
    }

    /**
     * @return array<int, string>
     */
    public static function parentOptions(?self $record = null): array
    {
        return static::query()
            ->whereNull('parent_id')
            ->when($record, fn ($query) => $query->whereKeyNot($record->id))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('title', 'id')
            ->all();
    }

    public static function seedDefaultItems(): void
    {
        if (static::query()->exists()) {
            return;
        }

        $preferredOrder = [
            'لوله-پلی-آمید-برق',
            'لوله-فلکسیبل',
            'گلند-کابل',
            'گلند-فلکسیبل',
            'سرسیم',
            'کابلشو',
            'بست-کمربندی',
            'جعبه-تقسیم',
            'روکش-سیم-و-کابل',
        ];

        $rootId = Category::query()->where('slug', 'محصولات')->value('id');

        $categories = Category::query()
            ->active()
            ->when(
                $rootId,
                fn ($query) => $query->where('parent_id', $rootId),
                fn ($query) => $query->whereNull('parent_id'),
            )
            ->get()
            ->sortBy(function (Category $category) use ($preferredOrder): string {
                $index = array_search($category->slug, $preferredOrder, true);

                return sprintf('%03d-%010d', $index === false ? 999 : $index, $category->sort_order);
            });

        $order = 1;

        foreach ($categories as $category) {
            $item = static::query()->create([
                'title' => $category->navigationLabel(),
                'url' => '/'.$category->slug.'/',
                'sort_order' => $order,
                'is_active' => true,
            ]);

            static::seedChildrenFor($item, $category, $order);
            $order++;

            if ($category->slug === 'سرسیم') {
                static::query()->create([
                    'title' => 'شیر آبگرمکن برقی فوری',
                    'url' => '/شیر-آبگرمکن-برقی-فوری/',
                    'sort_order' => $order++,
                    'is_active' => true,
                ]);
            }
        }

        $postCategory = PostCategory::query()->first();

        if ($postCategory) {
            static::query()->create([
                'title' => 'وبلاگ',
                'url' => '/'.$postCategory->slug.'/',
                'sort_order' => $order,
                'is_active' => true,
            ]);
        }
    }

    public static function seedMissingChildren(): void
    {
        $items = static::query()->whereNull('parent_id')->get();

        foreach ($items as $item) {
            $slug = $item->internalSlug();

            if ($slug === null) {
                continue;
            }

            $category = Category::query()
                ->active()
                ->where('slug', $slug)
                ->with(['children' => fn ($query) => $query->where('is_active', true)])
                ->first();

            if ($category) {
                static::seedChildrenFor($item, $category, (int) $item->sort_order);
            }
        }
    }

    private static function seedChildrenFor(self $parent, Category $category, int $parentOrder): void
    {
        $children = $category->children->where('is_active', true)->values();

        foreach ($children as $index => $child) {
            static::query()->firstOrCreate(
                ['parent_id' => $parent->id, 'url' => '/'.$child->slug.'/'],
                [
                    'title' => $child->title,
                    'sort_order' => 100 + ($parentOrder * 10) + $index,
                    'is_active' => true,
                ],
            );
        }
    }

    private function internalSlug(): ?string
    {
        $url = trim((string) $this->url);

        if (preg_match('#^(https?:)?//|^(mailto|tel):#i', $url) || str_starts_with($url, '#')) {
            return null;
        }

        $path = trim(rawurldecode((string) parse_url($url, PHP_URL_PATH)), '/');

        if ($path === '' || str_contains($path, '/')) {
            return null;
        }

        return $path;
    }
}
