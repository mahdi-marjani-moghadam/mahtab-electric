@foreach ($categories as $navCategory)
    <li class="{{ $depth === 1 ? 'border-b border-slate-100 pb-1 last:border-b-0' : '' }}">
        <a href="{{ content_url($navCategory->slug) }}" class="{{ $depth === 1 ? 'flex items-center justify-between rounded-lg px-2 py-2 text-sm' : 'block rounded-md px-2 py-1.5 text-xs' }} transition {{ $navCategory->id === $activeCategoryId ? 'bg-brand-50 font-bold text-brand-700' : 'text-slate-700 hover:bg-brand-50 hover:text-brand-700' }}">
            <span>{{ $navCategory->title }}</span>
            @if ($depth === 1)
                <span class="text-xs text-slate-400">{{ $navCategory->products_count }}</span>
            @endif
        </a>
        @if ($navCategory->activeChildrenRecursive->isNotEmpty())
            <ul class="{{ $depth === 1 ? 'mb-2 mr-3 space-y-0.5 border-r border-slate-100 pr-2' : 'mr-3 space-y-0.5 border-r border-slate-100 pr-2' }}">
                @include('partials.category-tree', ['categories' => $navCategory->activeChildrenRecursive, 'activeCategoryId' => $activeCategoryId, 'depth' => $depth + 1])
            </ul>
        @endif
    </li>
@endforeach
