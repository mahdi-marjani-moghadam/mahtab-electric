<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PageView extends Model
{
    protected $fillable = [
        'viewable_type', 'viewable_id', 'viewed_on', 'views',
    ];

    protected function casts(): array
    {
        return [
            'viewed_on' => 'date',
            'views' => 'integer',
        ];
    }

    public function viewable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return Collection<int, self>
     */
    public static function topThisMonth(int $limit = 10): Collection
    {
        return static::query()
            ->whereBetween('viewed_on', [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
            ])
            ->selectRaw('viewable_type, viewable_id, SUM(views) as total_views')
            ->groupBy('viewable_type', 'viewable_id')
            ->orderByDesc('total_views')
            ->limit($limit)
            ->with('viewable')
            ->get();
    }

    public function typeLabel(): string
    {
        return match ($this->viewable_type) {
            Product::class => 'محصول',
            Category::class => 'دسته‌بندی محصول',
            Post::class => 'نوشته وبلاگ',
            PostCategory::class => 'دسته وبلاگ',
            Page::class => 'صفحه',
            Brand::class => 'برند',
            default => 'صفحه',
        };
    }

    public function publicUrl(): ?string
    {
        $viewable = $this->viewable;

        if ($viewable === null) {
            return null;
        }

        if ($viewable instanceof Page && $viewable->slug === 'home') {
            return home_url();
        }

        if ($viewable instanceof Brand) {
            return brand_url($viewable->slug);
        }

        return content_url($viewable->slug);
    }
}
