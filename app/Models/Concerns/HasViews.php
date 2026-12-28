<?php

namespace App\Models\Concerns;

use App\Models\PageView;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;

trait HasViews
{
    public function pageViews(): MorphMany
    {
        return $this->morphMany(PageView::class, 'viewable');
    }

    public function recordView(): void
    {
        $this->increment('views');

        $now = now();

        DB::table('page_views')->upsert(
            [[
                'viewable_type' => $this->getMorphClass(),
                'viewable_id' => $this->getKey(),
                'viewed_on' => $now->toDateString(),
                'views' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['viewable_type', 'viewable_id', 'viewed_on'],
            ['views' => DB::raw('views + 1'), 'updated_at' => $now],
        );
    }
}
