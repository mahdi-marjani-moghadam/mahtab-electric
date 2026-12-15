<?php

namespace App\Filament\Resources\MenuItems\Pages;

use App\Filament\Resources\MenuItems\MenuItemResource;
use App\Models\MenuItem;
use App\Support\ContentCache;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ListMenuItems extends ListRecords
{
    protected static string $resource = MenuItemResource::class;

    protected string $view = 'filament.resources.menu-items.pages.list-menu-items';

    public bool $reordering = false;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label('ایجاد آیتم منو')
                ->icon('heroicon-o-plus')
                ->url(MenuItemResource::getUrl('create')),
            Action::make('toggleReordering')
                ->label(fn (): string => $this->reordering ? 'پایان مرتب‌سازی' : 'چیدمان با درگ و دراپ')
                ->icon('heroicon-o-arrows-up-down')
                ->color(fn (): string => $this->reordering ? 'success' : 'gray')
                ->action('toggleReordering'),
        ];
    }

    public function toggleReordering(): void
    {
        $this->reordering = ! $this->reordering;
    }

    /**
     * @return Collection<int, MenuItem>
     */
    public function getMenuItems(): Collection
    {
        return MenuItem::query()
            ->whereNull('parent_id')
            ->with('children')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array<int, int|string>  $order
     */
    public function reorderParents(array $order): void
    {
        $ids = array_map('intval', $order);

        DB::transaction(function () use ($ids): void {
            foreach ($ids as $index => $id) {
                MenuItem::query()
                    ->whereNull('parent_id')
                    ->whereKey($id)
                    ->update(['sort_order' => $index + 1]);
            }
        });

        ContentCache::flush();
    }

    /**
     * @param  array<int, int|string>  $order
     */
    public function reorderChildren(int $parentId, array $order): void
    {
        $ids = array_map('intval', $order);

        DB::transaction(function () use ($parentId, $ids): void {
            foreach ($ids as $index => $id) {
                MenuItem::query()
                    ->where('parent_id', $parentId)
                    ->whereKey($id)
                    ->update(['sort_order' => $index + 1]);
            }
        });

        ContentCache::flush();
    }

    public function deleteMenuItem(int $id): void
    {
        $item = MenuItem::query()->find($id);

        if (! $item) {
            return;
        }

        $item->delete();

        Notification::make()
            ->title('آیتم منو حذف شد')
            ->success()
            ->send();
    }
}
