@extends('layouts.app')

@section('content')
    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-6">
            <nav class="mb-3 flex items-center gap-2 text-xs text-slate-500">
                <a href="{{ route('home') }}" class="hover:text-brand-700">خانه</a>
                <span>/</span>
                <span class="text-slate-700">{{ $postCategory->title }}</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900">{{ $postCategory->title }}</h1>
            @if ($postCategory->description)
                <p class="mt-2 max-w-3xl text-sm leading-7 text-slate-500">{{ $postCategory->description }}</p>
            @endif
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 py-10">
        @if ($posts->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center text-sm text-slate-500">هنوز نوشته‌ای منتشر نشده است.</div>
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $post)
                    @include('partials.post-card', ['post' => $post])
                @endforeach
            </div>
            <div class="mt-8">{{ $posts->links('partials.pagination', ['paginationUrl' => $paginationUrl]) }}</div>
        @endif
    </div>
@endsection
