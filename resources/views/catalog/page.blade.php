@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-4xl px-4 py-10">
        <nav class="mb-6 flex items-center gap-2 text-xs text-slate-500">
            <a href="{{ route('home') }}" class="hover:text-brand-700">خانه</a>
            <span>/</span>
            <span class="text-slate-700">{{ $page->title }}</span>
        </nav>

        <div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-10">
            <h1 class="mb-6 text-2xl font-bold text-slate-900 sm:text-3xl">{{ $page->title }}</h1>
            <div class="rich-content text-sm sm:text-base">
                {!! \App\Support\RichContent::render($page->body) !!}
            </div>
        </div>

        @if ($page->slug === 'تماس-با-ما')
            <div class="mt-6 grid gap-4 sm:grid-cols-3">
                <a href="tel:{{ setting('phone', '') }}" class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-brand-300 hover:shadow-sm">
                    <span class="block text-xs text-slate-500">تلفن فروشگاه</span>
                    <span class="mt-1 block font-bold text-slate-900" dir="ltr">{{ setting('phone', '') }}</span>
                </a>
                <a href="tel:{{ setting('mobile', '') }}" class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-brand-300 hover:shadow-sm">
                    <span class="block text-xs text-slate-500">موبایل / واتساپ</span>
                    <span class="mt-1 block font-bold text-slate-900" dir="ltr">{{ setting('mobile', '') }}</span>
                </a>
                <a href="mailto:{{ setting('email', '') }}" class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-brand-300 hover:shadow-sm">
                    <span class="block text-xs text-slate-500">ایمیل</span>
                    <span class="mt-1 block text-sm font-bold text-slate-900" dir="ltr">{{ setting('email', '') }}</span>
                </a>
            </div>
            <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-5 text-sm leading-7 text-slate-700">
                <span class="font-bold text-slate-900">آدرس: </span>{{ setting('address', '') }}
            </div>
        @endif
    </div>
@endsection
