<x-filament-widgets::widget>
    <x-filament::section heading="۱۰ صفحه پربازدید این ماه">
        @if ($pages->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">هنوز بازدیدی در این ماه ثبت نشده است.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-start text-xs text-gray-500 dark:border-white/10 dark:text-gray-400">
                            <th class="px-3 py-2 font-medium">#</th>
                            <th class="px-3 py-2 font-medium">عنوان</th>
                            <th class="px-3 py-2 font-medium">نوع</th>
                            <th class="px-3 py-2 font-medium">بازدید این ماه</th>
                            <th class="px-3 py-2 font-medium"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pages as $page)
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="px-3 py-2 text-gray-500">{{ $loop->iteration }}</td>
                                <td class="px-3 py-2 font-medium">{{ $page->viewable?->title ?? '—' }}</td>
                                <td class="px-3 py-2 text-gray-500">{{ $page->typeLabel() }}</td>
                                <td class="px-3 py-2">{{ number_format((int) $page->total_views) }}</td>
                                <td class="px-3 py-2">
                                    @if ($url = $page->publicUrl())
                                        <a href="{{ $url }}" target="_blank" class="text-primary-600 hover:underline">مشاهده</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
