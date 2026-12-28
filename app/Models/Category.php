<?php

namespace App\Models;

use App\Models\Concerns\HasViews;
use App\Support\ContentCache;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Category extends Model
{
    use HasFactory, HasViews;

    protected $fillable = [
        'parent_id', 'title', 'slug', 'description', 'body',
        'meta_title', 'meta_description', 'sort_order', 'is_active', 'views',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('title');
    }

    public function activeChildrenRecursive(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('title')
            ->with('activeChildrenRecursive');
    }

    /**
     * @return array<int, self>
     */
    public function ancestorTrail(): array
    {
        $trail = [];
        $ancestor = $this->parent;
        $guard = 0;

        while ($ancestor && $guard++ < 20) {
            $trail[] = $ancestor;
            $ancestor = $ancestor->parent;
        }

        return array_reverse($trail);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * @return array<int>
     */
    public function descendantAndSelfIds(): array
    {
        return ContentCache::remember('category:descendants:'.$this->id, function (): array {
            $categories = static::query()->get(['id', 'parent_id']);
            $ids = [$this->id];
            $stack = [$this->id];

            while (($parentId = array_pop($stack)) !== null) {
                foreach ($categories as $category) {
                    if ((int) $category->parent_id === (int) $parentId && ! in_array($category->id, $ids, true)) {
                        $ids[] = $category->id;
                        $stack[] = $category->id;
                    }
                }
            }

            return $ids;
        });
    }

    public function publicUrl(): string
    {
        return content_url($this->slug);
    }

    /**
     * Top navigation categories live under the WooCommerce root category "محصولات".
     *
     * @return Collection<int, self>
     */
    public static function navigationRoots()
    {
        $rootId = static::query()->where('slug', 'محصولات')->value('id');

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

        return ContentCache::remember('categories:navigation_roots', fn () => static::query()
            ->active()
            ->when(
                $rootId,
                fn ($query) => $query->where('parent_id', $rootId),
                fn ($query) => $query->whereNull('parent_id'),
            )
            ->with(['children', 'activeChildrenRecursive'])
            ->withCount(['products' => fn ($query) => $query->published()])
            ->get()
            ->sortBy(function (self $category) use ($preferredOrder): string {
                $index = array_search($category->slug, $preferredOrder, true);

                return sprintf('%03d-%010d', $index === false ? 999 : $index, $category->sort_order);
            })
            ->values());
    }

    public function navigationLabel(): string
    {
        return match ($this->slug) {
            'بست-کمربندی' => 'بست کمربندی',
            'جعبه-تقسیم' => 'جعبه تقسیم',
            'گلند-فلکسیبل' => 'گلند فلکسیبل',
            default => $this->title,
        };
    }

    /**
     * @return array<int, string>
     */
    public static function parentOptions(?self $record = null): array
    {
        return static::query()
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get(['id', 'title'])
            ->reject(fn (self $category): bool => $record !== null && $category->id === $record->id)
            ->pluck('title', 'id')
            ->all();
    }
}
