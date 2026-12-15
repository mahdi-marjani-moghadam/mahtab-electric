<x-filament-panels::page>
    @php
        $menuItems = $this->getMenuItems();
    @endphp

    <div
        class="space-y-4"
        x-data
        x-init="
            if (window.Sortable) {
                const parentList = $el.querySelector('[data-parent-sortable]');
                const sortables = [];

                if (parentList) {
                    sortables.push(window.Sortable.create(parentList, {
                        handle: '[data-parent-handle]',
                        draggable: '[data-parent-item]',
                        animation: 150,
                        onEnd: (event) => {
                            if (event.oldIndex === event.newIndex) return;
                            const order = Array.from(event.to.children)
                                .filter((child) => child.matches('[data-parent-item]'))
                                .map((child) => Number(child.dataset.id));
                            $wire.reorderParents(order);
                        },
                    }));
                }

                $el.querySelectorAll('[data-child-sortable]').forEach((list) => {
                    sortables.push(window.Sortable.create(list, {
                        handle: '[data-child-handle]',
                        draggable: '[data-child-item]',
                        animation: 150,
                        onEnd: (event) => {
                            if (event.oldIndex === event.newIndex) return;
                            const order = Array.from(event.to.children)
                                .filter((child) => child.matches('[data-child-item]'))
                                .map((child) => Number(child.dataset.id));
                            $wire.reorderChildren(Number(event.to.dataset.parentId), order);
                        },
                    }));
                });

                $el._menuSortables = sortables;
            }
        "
        x-destroy="$el._menuSortables?.forEach((sortable) => sortable.destroy())"
    >
        <div class="rounded-xl bg-white p-4 text-sm text-gray-600 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-gray-300 dark:ring-white/10">
            @if ($reordering)
                آیتم‌های هم‌سطح را با کشیدن دستگیره جابجا کنید. ترتیب هر گروه جداگانه ذخیره می‌شود و زیرمنوها همیشه زیر منوی والد خود می‌مانند.
            @else
                همه منوهای اصلی و زیرمنوها به ترتیب نمایش در سایت. برای جابجایی، «چیدمان با درگ و دراپ» را فعال کنید.
            @endif
        </div>

        @if ($menuItems->isEmpty())
            <div class="rounded-xl bg-white p-8 text-center text-sm text-gray-500 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                هنوز آیتم منویی ثبت نشده است.
            </div>
        @else
            <div data-parent-sortable class="space-y-3">
                @foreach ($menuItems as $parentItem)
                    <div
                        data-parent-item
                        data-id="{{ $parentItem->id }}"
                        wire:key="menu-parent-{{ $parentItem->id }}"
                        x-data="{ open: true }"
                        class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900"
                    >
                        <div class="flex flex-wrap items-center gap-3 p-4">
                            @if ($parentItem->children->isNotEmpty())
                                <button
                                    type="button"
                                    x-on:click="open = ! open"
                                    x-bind:aria-expanded="open.toString()"
                                    aria-label="باز و بسته کردن زیرمنوها"
                                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-gray-500 transition hover:bg-gray-50 dark:border-white/10 dark:text-gray-300 dark:hover:bg-white/5"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 transition-transform" x-bind:class="open ? '' : '-rotate-90'" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                                </button>
                            @endif

                            <span
                                data-parent-handle
                                class="inline-flex h-8 w-8 shrink-0 cursor-grab items-center justify-center rounded-lg border border-gray-200 text-gray-400 hover:bg-gray-50 dark:border-white/10 dark:hover:bg-white/5 {{ $reordering ? '' : 'invisible' }}"
                                title="جابجایی منوی اصلی"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4" aria-hidden="true"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
                            </span>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-gray-950 dark:text-white">{{ $parentItem->title }}</span>
                                    @if (! $parentItem->is_active)
                                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-500 dark:bg-white/10 dark:text-gray-400">غیرفعال</span>
                                    @endif
                                </div>
                                <div class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400">{{ $parentItem->url }}</div>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                <a href="{{ \App\Filament\Resources\MenuItems\MenuItemResource::getUrl('edit', ['record' => $parentItem]) }}" class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-50 dark:border-white/10 dark:text-gray-200 dark:hover:bg-white/5">ویرایش</a>
                                <button type="button" wire:click="deleteMenuItem({{ $parentItem->id }})" wire:confirm="این آیتم منو حذف شود؟" class="rounded-lg border border-danger-200 px-3 py-1.5 text-xs font-medium text-danger-600 transition hover:bg-danger-50 dark:border-danger-500/30 dark:text-danger-400 dark:hover:bg-danger-500/10">حذف</button>
                            </div>
                        </div>

                        @if ($parentItem->children->isNotEmpty())
                            <div x-show="open" class="border-t border-gray-100 bg-gray-50/70 p-3 dark:border-white/10 dark:bg-white/[0.02]">
                                <div class="mb-2 px-1 text-xs font-semibold text-gray-500 dark:text-gray-400">
                                    زیرمنوها ({{ $parentItem->children->count() }})
                                </div>
                                <div data-child-sortable data-parent-id="{{ $parentItem->id }}" class="space-y-2">
                                    @foreach ($parentItem->children as $child)
                                        <div
                                            data-child-item
                                            data-id="{{ $child->id }}"
                                            wire:key="menu-child-{{ $child->id }}"
                                            class="flex flex-wrap items-center gap-3 rounded-lg border border-gray-200 bg-white p-3 dark:border-white/10 dark:bg-gray-900"
                                        >
                                            <span
                                                data-child-handle
                                                class="inline-flex h-7 w-7 shrink-0 cursor-grab items-center justify-center rounded-lg text-gray-400 hover:bg-gray-50 dark:hover:bg-white/5 {{ $reordering ? '' : 'invisible' }}"
                                                title="جابجایی زیرمنو"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4" aria-hidden="true"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
                                            </span>

                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="text-gray-400 dark:text-gray-500">↳</span>
                                                    <span class="font-medium text-gray-900 dark:text-gray-100">{{ $child->title }}</span>
                                                    @if (! $child->is_active)
                                                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-500 dark:bg-white/10 dark:text-gray-400">غیرفعال</span>
                                                    @endif
                                                </div>
                                                <div class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400">{{ $child->url }}</div>
                                            </div>

                                            <div class="flex shrink-0 items-center gap-2">
                                                <a href="{{ \App\Filament\Resources\MenuItems\MenuItemResource::getUrl('edit', ['record' => $child]) }}" class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-700 transition hover:bg-gray-50 dark:border-white/10 dark:text-gray-200 dark:hover:bg-white/5">ویرایش</a>
                                                <button type="button" wire:click="deleteMenuItem({{ $child->id }})" wire:confirm="این زیرمنو حذف شود؟" class="rounded-lg border border-danger-200 px-2.5 py-1 text-xs font-medium text-danger-600 transition hover:bg-danger-50 dark:border-danger-500/30 dark:text-danger-400 dark:hover:bg-danger-500/10">حذف</button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-panels::page>
