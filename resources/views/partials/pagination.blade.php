@if ($paginator->hasPages())
    <nav role="navigation" aria-label="صفحه‌بندی" class="flex flex-wrap items-center justify-center gap-1 text-sm">
        @if ($paginator->onFirstPage())
            <span class="rounded-lg border border-brand-100 px-3 py-1.5 text-brand-300">قبلی</span>
        @else
            <a href="{{ $paginationUrl($paginator->currentPage() - 1) }}" rel="prev" class="rounded-lg border border-brand-200 bg-white px-3 py-1.5 text-brand-700 transition hover:bg-brand-50">قبلی</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-2 text-slate-400">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page" class="rounded-lg bg-brand-700 px-3 py-1.5 font-bold text-white">{{ $page }}</span>
                    @else
                        <a href="{{ $paginationUrl($page) }}" class="rounded-lg border border-brand-200 bg-white px-3 py-1.5 text-brand-700 transition hover:bg-brand-50">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginationUrl($paginator->currentPage() + 1) }}" rel="next" class="rounded-lg border border-brand-200 bg-white px-3 py-1.5 text-brand-700 transition hover:bg-brand-50">بعدی</a>
        @else
            <span class="rounded-lg border border-brand-100 px-3 py-1.5 text-brand-300">بعدی</span>
        @endif
    </nav>
@endif
