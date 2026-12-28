<?php

namespace App\Filament\Widgets;

use App\Models\PageView;
use Filament\Widgets\Widget;

class TopViewedPages extends Widget
{
    protected string $view = 'filament.widgets.top-viewed-pages';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        return [
            'pages' => PageView::topThisMonth(10),
        ];
    }
}
