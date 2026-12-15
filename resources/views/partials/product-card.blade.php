<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white transition hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-lg hover:shadow-brand-900/5">
    <a href="{{ route('content', $product->slug) }}" class="relative block aspect-square overflow-hidden bg-slate-100">
        @if ($product->image)
            <img src="{{ media_url($product->image) }}" alt="{{ $product->image_alt ?: $product->title }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <span class="flex h-full w-full items-center justify-center text-slate-400">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-14 w-14 opacity-30"><path d="M13.5 2L4.5 13.5h6L9 22l9.5-11.5h-6L13.5 2z"/></svg>
            </span>
        @endif
    </a>
    <div class="flex flex-1 flex-col p-4">
        @if ($product->categories->isNotEmpty())
            <span class="mb-1 text-[11px] font-medium text-brand-700">{{ $product->categories->first()->title }}</span>
        @endif
        <h3 class="mb-2 text-sm font-bold leading-6 text-slate-900">
            <a href="{{ route('content', $product->slug) }}" class="transition hover:text-brand-700">{{ $product->title }}</a>
        </h3>
        <div class="mt-auto flex items-center justify-between gap-2 pt-3">
            <span class="text-xs text-slate-500">تماس برای استعلام قیمت</span>
            <a href="tel:{{ setting('mobile', setting('phone', '')) }}" class="rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-bold text-brand-700 transition hover:bg-brand-100">تماس</a>
        </div>
    </div>
</article>
