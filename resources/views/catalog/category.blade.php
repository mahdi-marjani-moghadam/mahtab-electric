@extends('layouts.app')

@section('content')
    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-6">
            <nav class="mb-3 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                <a href="{{ home_url() }}" class="hover:text-brand-700">خانه</a>
                @foreach ($category->ancestorTrail() as $ancestor)
                    <span>/</span>
                    <a href="{{ content_url($ancestor->slug) }}" class="hover:text-brand-700">{{ $ancestor->title }}</a>
                @endforeach
                <span>/</span>
                <span class="text-slate-700">{{ $category->title }}</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900">{{ $category->title }}</h1>
            @if ($category->description && $products->onFirstPage())
                <div class="rich-content mt-4 max-w-4xl text-sm">{!! \App\Support\RichContent::render($category->description) !!}</div>
            @endif
        </div>
    </div>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 lg:grid-cols-[260px_1fr]">
        <aside class="hidden h-fit rounded-2xl border border-slate-200 bg-white p-4 lg:block">
            <h2 class="mb-4 text-sm font-bold text-slate-900">دسته‌بندی‌ها</h2>
            <ul class="space-y-1 text-sm">
                @include('partials.category-tree', ['categories' => $categories, 'activeCategoryId' => $category->id, 'depth' => 1])
            </ul>
        </aside>

        <div>
            @if ($category->body && $products->onFirstPage())
                <div class="mb-8 rounded-2xl border border-slate-200 bg-white p-5" data-collapsible>
                    <div class="rich-content category-description is-collapsed text-sm" data-collapsible-body>{!! \App\Support\RichContent::render($category->body) !!}</div>
                    <button type="button" class="mt-3 hidden text-sm font-bold text-brand-700 transition hover:text-brand-900" data-collapsible-toggle aria-expanded="false">نمایش بیشتر</button>
                </div>
            @endif

            @if ($products->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center text-sm text-slate-500">هنوز محصولی در این دسته‌بندی ثبت نشده است.</div>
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

            @if ($products->onFirstPage())
                @include('partials.comments', ['comments' => $comments, 'commentableType' => 'category', 'commentableId' => $category->id])
            @endif
        </div>
    </div>
@endsection
