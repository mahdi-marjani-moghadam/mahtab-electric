@extends('layouts.app')

@section('content')
    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-6">
            <nav class="mb-3 flex items-center gap-2 text-xs text-slate-500">
                <a href="{{ home_url() }}" class="hover:text-brand-700">خانه</a>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900">{{ $title }}</h1>
            <p class="mt-2 text-sm text-slate-500">{{ $subtitle ?? 'فهرست تمام محصولات موجود در '.setting('site_name', 'الکترومهتاب') }}</p>
        </div>
    </div>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 lg:grid-cols-[260px_1fr]">
        <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-4">
            <h2 class="mb-4 text-sm font-bold text-slate-900">دسته‌بندی‌ها</h2>
            <ul class="space-y-1 text-sm">
                @include('partials.category-tree', ['categories' => $categories, 'activeCategoryId' => null, 'depth' => 1])
            </ul>
        </aside>

        <div>
            @if ($products->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center text-sm text-slate-500">محصولی یافت نشد.</div>
            @else
                <div class="mb-6 flex items-center justify-between text-sm text-slate-500">
                    <span>{{ $products->total() }} محصول</span>
                </div>
                <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4">
                    @foreach ($products as $product)
                        @include('partials.product-card', ['product' => $product])
                    @endforeach
                </div>
                <div class="mt-8">{{ $products->links('partials.pagination', ['paginationUrl' => $paginationUrl]) }}</div>
            @endif
        </div>
    </div>
@endsection
