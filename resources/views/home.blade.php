@extends('layouts.app')

@section('content')
    <section class="relative overflow-hidden bg-slate-900 text-white">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,rgba(6,182,212,0.28),transparent_55%),radial-gradient(ellipse_at_bottom_left,rgba(245,158,11,0.16),transparent_50%)]"></div>
        <div class="relative mx-auto grid max-w-7xl items-center gap-10 px-4 py-16 lg:grid-cols-2 lg:py-24">
            <div>
                <span class="mb-5 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-4 py-1.5 text-xs font-medium text-brand-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-accent-400"></span>
                    فروشگاه تخصصی تجهیزات برق صنعتی و ساختمانی
                </span>
                <h1 class="mb-5 text-3xl font-bold leading-tight sm:text-4xl lg:text-5xl">
                    خرید لوازم برق صنعتی از {{ setting('site_name', 'الکترومهتاب') }}
                </h1>
                <p class="mb-8 max-w-xl text-base leading-8 text-slate-300">
                    {{ setting('site_description', 'تأمین و فروش تجهیزات برق صنعتی و ساختمانی') }}؛ انواع لوله، گلند، کابلشو، سرسیم، جعبه تقسیم و روکش با کیفیت و ارسال سریع.
                </p>
                <div class="flex flex-wrap items-center gap-3">
                    <a href="tel:{{ setting('mobile', setting('phone', '')) }}" class="inline-flex items-center gap-2 rounded-xl bg-accent-500 px-6 py-3 text-sm font-bold text-slate-900 shadow-lg shadow-accent-500/20 transition hover:bg-accent-400">
                        تماس و ثبت سفارش: {{ setting('mobile', '') }}
                    </a>
                    <a href="{{ route('catalog.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/5 px-6 py-3 text-sm font-medium text-white transition hover:bg-white/10">
                        مشاهده محصولات
                    </a>
                </div>
                <dl class="mt-10 grid max-w-lg grid-cols-3 gap-4 border-t border-white/10 pt-6 text-center">
                    <div>
                        <dt class="text-2xl font-bold text-white">{{ \App\Models\Product::published()->count() }}+</dt>
                        <dd class="mt-1 text-xs text-slate-400">محصول متنوع</dd>
                    </div>
                    <div>
                        <dt class="text-2xl font-bold text-white">20+</dt>
                        <dd class="mt-1 text-xs text-slate-400">سال تجربه</dd>
                    </div>
                    <div>
                        <dt class="text-2xl font-bold text-white">24/7</dt>
                        <dd class="mt-1 text-xs text-slate-400">پشتیبانی و مشاوره</dd>
                    </div>
                </dl>
            </div>
            <div class="hidden justify-end lg:flex">
                <div class="w-full max-w-md rounded-3xl border border-white/10 bg-white/5 p-6 shadow-2xl backdrop-blur">
                    <div class="mb-5 flex items-center gap-3">
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-accent-500 text-slate-900">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-7 w-7"><path d="M13.5 2L4.5 13.5h6L9 22l9.5-11.5h-6L13.5 2z"/></svg>
                        </span>
                        <div>
                            <p class="text-sm font-bold text-white">مشاوره تخصصی خرید</p>
                            <p class="text-xs text-slate-400">انتخاب سایز و نوع مناسب تجهیزات</p>
                        </div>
                    </div>
                    <ul class="space-y-3 text-sm text-slate-300">
                        <li class="flex items-center gap-2"><span class="text-accent-400">✓</span> ارسال سریع به سراسر کشور</li>
                        <li class="flex items-center gap-2"><span class="text-accent-400">✓</span> ضمانت کیفیت کالا و اصالت</li>
                        <li class="flex items-center gap-2"><span class="text-accent-400">✓</span> قیمت‌های رقابتی و مناسب بازار</li>
                        <li class="flex items-center gap-2"><span class="text-accent-400">✓</span> تأمین حضوری از بازار لاله‌زار تهران</li>
                    </ul>
                    <div class="mt-6 rounded-2xl bg-slate-950/50 p-4 text-center">
                        <p class="text-xs text-slate-400">برای سفارش و استعلام قیمت تماس بگیرید</p>
                        <a href="tel:{{ setting('phone', '') }}" class="mt-1 block text-lg font-bold text-white" dir="ltr">{{ setting('phone', '') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($categories->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 py-14">
            <div class="mb-8 flex items-end justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900">دسته‌بندی محصولات</h2>
                    <p class="mt-2 text-sm text-slate-500">محصول مورد نیاز خود را از میان دسته‌بندی‌ها پیدا کنید.</p>
                </div>
                <a href="{{ route('catalog.index') }}" class="shrink-0 text-sm font-bold text-brand-700 transition hover:text-brand-900">همه محصولات ←</a>
            </div>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($categories as $category)
                    <a href="{{ route('content', $category->slug) }}" class="group flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4 transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-lg font-bold text-brand-700 transition group-hover:bg-brand-700 group-hover:text-white">{{ mb_substr($category->title, 0, 1) }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-bold text-slate-900">{{ $category->title }}</span>
                            <span class="mt-0.5 block text-xs text-slate-500">{{ $category->products_count }} محصول</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($products->isNotEmpty())
        <section class="border-y border-slate-200 bg-white py-14">
            <div class="mx-auto max-w-7xl px-4">
                <div class="mb-8 flex items-end justify-between gap-4">
                    <div>
                        <h2 class="text-2xl font-bold text-slate-900">جدیدترین محصولات {{ setting('site_name', 'الکترومهتاب') }}</h2>
                        <p class="mt-2 text-sm text-slate-500">تازه‌ترین محصولات اضافه‌شده به فروشگاه.</p>
                    </div>
                    <a href="{{ route('catalog.index') }}" class="shrink-0 text-sm font-bold text-brand-700 transition hover:text-brand-900">مشاهده همه ←</a>
                </div>
                <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
                    @foreach ($products as $product)
                        @include('partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($homePage?->body)
        <section class="mx-auto max-w-7xl px-4 py-14">
            <div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-10">
                <div class="rich-content max-w-none">
                    {!! \App\Support\RichContent::render(str_replace(['<h1>', '</h1>'], ['<h2>', '</h2>'], $homePage->body)) !!}
                </div>
            </div>
        </section>
    @endif

    @if ($posts->isNotEmpty())
        <section class="border-t border-slate-200 bg-white py-14">
            <div class="mx-auto max-w-7xl px-4">
                <div class="mb-8 flex items-end justify-between gap-4">
                    <div>
                        <h2 class="text-2xl font-bold text-slate-900">آخرین مطالب وبلاگ</h2>
                        <p class="mt-2 text-sm text-slate-500">راهنماهای تخصصی انتخاب و نصب تجهیزات برق.</p>
                    </div>
                    @if ($navPostCategory ?? null)
                        <a href="{{ route('content', $navPostCategory->slug) }}" class="shrink-0 text-sm font-bold text-brand-700 transition hover:text-brand-900">همه مقالات ←</a>
                    @endif
                </div>
                <div class="grid gap-5 md:grid-cols-3">
                    @foreach ($posts as $post)
                        @include('partials.post-card', ['post' => $post])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="mx-auto max-w-7xl px-4 py-14">
        <div class="flex flex-col items-center justify-between gap-6 rounded-3xl bg-gradient-to-l from-brand-800 to-slate-900 px-6 py-10 text-center text-white sm:px-10 md:flex-row md:text-right">
            <div>
                <h2 class="text-2xl font-bold">نیاز به مشاوره یا استعلام قیمت دارید؟</h2>
                <p class="mt-2 text-sm leading-7 text-brand-100">کارشناسان ما در انتخاب تجهیزات مناسب پروژه شما را راهنمایی می‌کنند.</p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center justify-center gap-3">
                <a href="tel:{{ setting('phone', '') }}" class="rounded-xl bg-white px-5 py-3 text-sm font-bold text-slate-900 transition hover:bg-brand-50" dir="ltr">{{ setting('phone', '') }}</a>
                <a href="tel:{{ setting('mobile', '') }}" class="rounded-xl bg-accent-500 px-5 py-3 text-sm font-bold text-slate-900 transition hover:bg-accent-400" dir="ltr">{{ setting('mobile', '') }}</a>
            </div>
        </div>
    </section>
@endsection
