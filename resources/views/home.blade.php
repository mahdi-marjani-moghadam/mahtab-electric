@extends('layouts.app')

@section('content')
    @php
        $banners = [
            ['path' => '2025/06/9305fc9e47bd4aa3bc74614ec80aae7d.w_1920h_514r_k.webp', 'alt' => 'تهران فلکس تولید کننده انواع لوله فلکسی'],
            ['path' => '2025/06/cd7b23eb5145432eb37abf7e7e64b334.w_1920h_514r_k.webp', 'alt' => 'گلند کابل KSM'],
            ['path' => '2025/01/f2f48beb174d4de380aaae96c31a7b39.w_1920h_514r_k.jpg', 'alt' => 'محصولات الکترومهتاب'],
            ['path' => '2025/04/9714eb34-0028-4307-8eee-bc3479f3eaca-2.webp', 'alt' => 'فروش انواع لوله پلی آمید، لوله فلکسیبل، گلند کابل، کابلشو، سرسیم، جعبه تقسیم و روکش حرارتی'],
        ];
    @endphp

    <section class="relative overflow-hidden bg-brand-950" data-slider aria-label="بنرهای الکترومهتاب">
        <div class="relative h-[180px] w-full sm:h-[260px] lg:h-[400px]">
            @foreach ($banners as $banner)
                <div class="slider-slide {{ $loop->first ? 'is-active' : '' }}" data-slide @if (! $loop->first) aria-hidden="true" @endif>
                    <img src="{{ media_url($banner['path']) }}" alt="{{ $banner['alt'] }}" class="h-full w-full object-cover" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                </div>
            @endforeach
        </div>
        <div class="absolute inset-x-0 bottom-4 flex justify-center gap-2" role="tablist" aria-label="اسلایدها">
            @foreach ($banners as $banner)
                <button type="button" class="slider-dot {{ $loop->first ? 'is-active' : '' }}" data-slide-dot aria-label="نمایش بنر {{ $loop->iteration }}" @if ($loop->first) aria-current="true" @endif></button>
            @endforeach
        </div>
    </section>

    @if ($categories->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 py-14">
            <div class="mb-8 flex items-end justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900">دسته‌بندی محصولات</h2>
                    <p class="mt-2 text-sm text-slate-500">محصول مورد نیاز خود را از میان دسته‌بندی‌ها پیدا کنید.</p>
                </div>
                <a href="{{ shop_url() }}" class="shrink-0 text-sm font-bold text-brand-700 transition hover:text-brand-900">همه محصولات ←</a>
            </div>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($categories as $category)
                    <a href="{{ content_url($category->slug) }}" class="group flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4 transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md">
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
                    <a href="{{ shop_url() }}" class="shrink-0 text-sm font-bold text-brand-700 transition hover:text-brand-900">مشاهده همه ←</a>
                </div>
                <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
                    @foreach ($products as $product)
                        @include('partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @php
        $homeBody = (string) ($homePage?->body ?? '');
        $introTitle = setting('home_intro_title');

        if (! filled($introTitle)) {
            $introTitle = preg_match('/<h1[^>]*>(.*?)<\/h1>/isu', $homeBody, $matches)
                ? trim(strip_tags($matches[1]))
                : 'خرید لوازم برق صنعتی از الکترومهتاب';
        }

        $homeBody = preg_replace('/<h1[^>]*>.*?<\/h1>/isu', '', $homeBody, 1) ?? $homeBody;
        $homeBody = preg_replace('/<h1\b[^>]*>/i', '<h2>', $homeBody) ?? $homeBody;
        $homeBody = str_ireplace('</h1>', '</h2>', $homeBody);
    @endphp
    <section class="mx-auto max-w-7xl px-4 py-14">
        <div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-10">
            <h1 class="mb-5 text-2xl font-bold text-slate-900 sm:text-3xl">{{ $introTitle }}</h1>
            @if (filled($homeBody))
                <div class="rich-content max-w-none">
                    {!! \App\Support\RichContent::render($homeBody) !!}
                </div>
            @endif
        </div>
    </section>

    @if ($posts->isNotEmpty())
        <section class="border-t border-slate-200 bg-white py-14">
            <div class="mx-auto max-w-7xl px-4">
                <div class="mb-8 flex items-end justify-between gap-4">
                    <div>
                        <h2 class="text-2xl font-bold text-slate-900">آخرین مطالب وبلاگ</h2>
                        <p class="mt-2 text-sm text-slate-500">راهنماهای تخصصی انتخاب و نصب تجهیزات برق.</p>
                    </div>
                    @if ($navPostCategory ?? null)
                        <a href="{{ content_url($navPostCategory->slug) }}" class="shrink-0 text-sm font-bold text-brand-700 transition hover:text-brand-900">همه مقالات ←</a>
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
        <div class="flex flex-col items-center justify-between gap-6 rounded-3xl bg-gradient-to-l from-brand-700 to-brand-950 px-6 py-10 text-center text-white sm:px-10 md:flex-row md:text-right">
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
