<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class SiteViewsChart extends ChartWidget
{
    protected ?string $heading = 'نمودار نمایش کل سایت';

    protected ?string $description = 'مجموع بازدید روزانه همه صفحات در ۳۰ روز اخیر';

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '220px';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $start = now()->subDays(29)->startOfDay();
        $end = now()->endOfDay();

        $rows = DB::table('page_views')
            ->whereBetween('viewed_on', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('viewed_on, SUM(views) as total')
            ->groupBy('viewed_on')
            ->pluck('total', 'viewed_on');

        $labels = [];
        $data = [];

        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $key = $day->toDateString();
            $labels[] = $day->format('m/d');
            $data[] = (int) ($rows[$key] ?? 0);
        }

        return [
            'datasets' => [
                [
                    'label' => 'بازدید',
                    'data' => $data,
                    'fill' => false,
                    'tension' => 0.3,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['y' => ['beginAtZero' => true]],
        ];
    }
}
