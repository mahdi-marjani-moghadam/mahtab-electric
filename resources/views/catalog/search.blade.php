@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-10">
        <div class="mx-auto max-w-2xl">
            <h1 class="mb-4 text-center text-2xl font-bold text-slate-900">جستجو در {{ setting('site_name', 'الکترومهتاب') }}</h1>
            <form action="{{ route('search') }}" method="GET" class="flex items-center">
                <input type="search" name="q" value="{{ $query }}" placeholder="نام محصول یا مقاله..." autofocus class="h-12 w-full rounded-r-xl border border-slate-300 bg-white px-4 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-100">
                <button type="submit" class="h-12 rounded-l-xl bg-brand-700 px-6 text-sm font-bold text-white transition hover:bg-brand-800">جستجو</button>
            </form>
        </div>

        @if ($query !== '')
            <div class="mt-10">
                <h2 class="mb-4 text-lg font-bold text-slate-900">محصولات ({{ $products->count() }})</h2>
                @if ($products->isEmpty())
                    <p class="mb-8 rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-500">محصولی با این عبارت پیدا نشد.</p>
                @else
                    <div class="mb-10 grid grid-cols-2 gap-4 md:grid-cols-4">
                        @foreach ($products as $product)
                            @include('partials.product-card', ['product' => $product])
                        @endforeach
                    </div>
                @endif

                <h2 class="mb-4 text-lg font-bold text-slate-900">مقالات ({{ $posts->count() }})</h2>
                @if ($posts->isEmpty())
                    <p class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-500">مقاله‌ای با این عبارت پیدا نشد.</p>
                @else
                    <div class="grid gap-5 md:grid-cols-3">
                        @foreach ($posts as $post)
                            @include('partials.post-card', ['post' => $post])
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
@endsection
