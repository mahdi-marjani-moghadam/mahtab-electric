<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-slate-900/5">
    <a href="{{ route('content', $post->slug) }}" class="block aspect-[16/10] overflow-hidden bg-slate-100">
        @if ($post->image)
            <img src="{{ media_url($post->image) }}" alt="{{ $post->image_alt ?: $post->title }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <span class="flex h-full w-full items-center justify-center bg-gradient-to-br from-brand-50 to-slate-100 text-brand-300">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-12 w-12"><path d="M13.5 2L4.5 13.5h6L9 22l9.5-11.5h-6L13.5 2z"/></svg>
            </span>
        @endif
    </a>
    <div class="flex flex-1 flex-col p-5">
        <div class="mb-2 flex items-center gap-2 text-xs text-slate-500">
            @if ($post->category)
                <span class="rounded-full bg-brand-50 px-2.5 py-1 font-medium text-brand-700">{{ $post->category->title }}</span>
            @endif
            @if ($post->published_at)
                <span>{{ $post->published_at->format('Y/m/d') }}</span>
            @endif
        </div>
        <h3 class="mb-2 text-base font-bold leading-7 text-slate-900">
            <a href="{{ route('content', $post->slug) }}" class="transition hover:text-brand-700">{{ $post->title }}</a>
        </h3>
        @if ($post->excerpt)
            <p class="mb-4 line-clamp-3 text-sm leading-6 text-slate-600">{{ $post->excerpt }}</p>
        @endif
        <a href="{{ route('content', $post->slug) }}" class="mt-auto inline-flex items-center gap-1 text-sm font-bold text-brand-700 transition hover:gap-2">ادامه مطلب <span aria-hidden="true">←</span></a>
    </div>
</article>
