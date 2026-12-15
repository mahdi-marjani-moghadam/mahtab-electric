@extends('layouts.app')

@section('content')
    <article class="mx-auto max-w-4xl px-4 py-10">
        <nav class="mb-6 flex flex-wrap items-center gap-2 text-xs text-slate-500">
            <a href="{{ home_url() }}" class="hover:text-brand-700">خانه</a>
            <span>/</span>
            @if ($post->category)
                <a href="{{ content_url($post->category->slug) }}" class="hover:text-brand-700">{{ $post->category->title }}</a>
                <span>/</span>
            @endif
            <span class="text-slate-700">{{ $post->title }}</span>
        </nav>

        <header class="mb-8">
            <div class="mb-3 flex flex-wrap items-center gap-3 text-xs text-slate-500">
                @if ($post->category)
                    <span class="rounded-full bg-brand-50 px-3 py-1 font-medium text-brand-700">{{ $post->category->title }}</span>
                @endif
                @if ($post->published_at)
                    <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('Y/m/d') }}</time>
                @endif
                <span>{{ number_format($post->views + 1) }} بازدید</span>
            </div>
            <h1 class="text-2xl font-bold leading-10 text-slate-900 sm:text-3xl">{{ $post->title }}</h1>
            @if ($post->excerpt)
                <p class="mt-4 text-base leading-8 text-slate-600">{{ $post->excerpt }}</p>
            @endif
        </header>

        @if ($post->image)
            <div class="mb-8 overflow-hidden rounded-3xl border border-slate-200 bg-white">
                <img src="{{ media_url($post->image) }}" alt="{{ $post->image_alt ?: $post->title }}" class="w-full object-cover" fetchpriority="high">
            </div>
        @endif

        <div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-10">
            <div class="rich-content text-sm sm:text-base">
                {!! \App\Support\RichContent::render($post->body) !!}
            </div>
        </div>

        <div class="mt-8 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-slate-900 p-5 text-white">
            <div>
                <p class="font-bold">سوالی دارید یا نیاز به مشاوره خرید دارید؟</p>
                <p class="mt-1 text-xs text-slate-300">کارشناسان الکترومهتاب پاسخگوی شما هستند.</p>
            </div>
            <a href="tel:{{ setting('mobile', setting('phone', '')) }}" class="rounded-xl bg-accent-500 px-5 py-2.5 text-sm font-bold text-slate-900 transition hover:bg-accent-400">تماس با ما: <span dir="ltr">{{ setting('mobile', '') }}</span></a>
        </div>

        @if ($relatedPosts->isNotEmpty())
            <section class="mt-12 border-t border-slate-200 pt-8">
                <h2 class="mb-5 text-xl font-bold text-slate-900">مطالب مرتبط</h2>
                <div class="grid gap-5 md:grid-cols-3">
                    @foreach ($relatedPosts as $relatedPost)
                        @include('partials.post-card', ['post' => $relatedPost])
                    @endforeach
                </div>
            </section>
        @endif
    </article>
@endsection
