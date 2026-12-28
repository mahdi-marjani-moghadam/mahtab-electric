@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-8">
        <nav class="mb-6 flex flex-wrap items-center gap-2 text-xs text-slate-500">
            <a href="{{ home_url() }}" class="hover:text-brand-700">خانه</a>
            @if ($primaryCategory = $product->primaryCategory())
                @foreach ($primaryCategory->ancestorTrail() as $ancestor)
                    <span>/</span>
                    <a href="{{ content_url($ancestor->slug) }}" class="hover:text-brand-700">{{ $ancestor->title }}</a>
                @endforeach
                <span>/</span>
                <a href="{{ content_url($primaryCategory->slug) }}" class="hover:text-brand-700">{{ $primaryCategory->title }}</a>
            @endif
            <span>/</span>
            <span class="text-slate-700">{{ $product->title }}</span>
        </nav>

        <h1 class="mb-5 text-2xl font-bold leading-9 text-slate-900 sm:text-3xl">{{ $product->title }}</h1>

        <div class="grid gap-8 lg:grid-cols-2">
            @php
                $galleryImages = collect();
                if ($product->image) {
                    $galleryImages->push(['path' => $product->image, 'alt' => $product->image_alt ?: $product->title]);
                }
                foreach ($product->images as $image) {
                    $galleryImages->push(['path' => $image->path, 'alt' => $image->alt ?: $product->title]);
                }
            @endphp
            <div class="rounded-3xl border border-slate-200 bg-white p-4" data-product-gallery>
                <div class="overflow-hidden rounded-2xl bg-slate-100">
                    @if ($galleryImages->isNotEmpty())
                        <img src="{{ media_url($galleryImages->first()['path']) }}" alt="{{ $galleryImages->first()['alt'] }}" class="aspect-square h-auto w-full object-cover" fetchpriority="high" data-gallery-main>
                    @else
                        <div class="flex aspect-square w-full items-center justify-center text-slate-300">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-24 w-24"><path d="M13.5 2L4.5 13.5h6L9 22l9.5-11.5h-6L13.5 2z"/></svg>
                        </div>
                    @endif
                </div>
                @if ($galleryImages->count() > 1)
                    <div class="mt-4 grid grid-cols-4 gap-3">
                        @foreach ($galleryImages as $index => $image)
                            <button type="button" class="gallery-thumb {{ $loop->first ? 'is-active' : '' }}" data-gallery-thumb data-src="{{ media_url($image['path']) }}" data-alt="{{ $image['alt'] }}" aria-label="نمایش تصویر {{ $index + 1 }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                                <img src="{{ media_url($image['path']) }}" alt="{{ $image['alt'] }}" class="aspect-square w-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                <div class="mb-3 flex flex-wrap items-center gap-2">
                    @foreach ($product->categories as $category)
                        <a href="{{ content_url($category->slug) }}" class="rounded-full bg-brand-50 px-3 py-1 text-xs font-medium text-brand-700 transition hover:bg-brand-100">{{ $category->title }}</a>
                    @endforeach
                </div>
                @if ($product->brand)
                    <p class="mt-2 text-sm text-slate-500">برند: <a href="{{ brand_url($product->brand->slug) }}" class="font-medium text-brand-700 transition hover:text-brand-900">{{ $product->brand->title }}</a></p>
                @endif

                @if ($product->excerpt)
                    <div class="rich-content mt-5 rounded-2xl border border-slate-200 bg-white p-5 text-sm">
                        {!! \App\Support\RichContent::render($product->excerpt) !!}
                    </div>
                @endif

                <div class="mt-6 rounded-2xl bg-slate-900 p-5 text-white">
                    <p class="text-sm text-slate-300">قیمت این محصول به‌صورت تلفنی اعلام می‌شود. برای استعلام قیمت و ثبت سفارش تماس بگیرید.</p>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <a href="tel:{{ setting('mobile', setting('phone', '')) }}" class="rounded-xl bg-accent-500 px-5 py-3 text-sm font-bold text-slate-900 transition hover:bg-accent-400">تماس: <span dir="ltr">{{ setting('mobile', '') }}</span></a>
                        <a href="tel:{{ setting('phone', '') }}" class="rounded-xl border border-white/20 px-5 py-3 text-sm font-medium text-white transition hover:bg-white/10">تلفن ثابت: <span dir="ltr">{{ setting('phone', '') }}</span></a>
                    </div>
                </div>
            </div>
        </div>

        @if ($product->body)
            <section class="mt-10 rounded-3xl border border-slate-200 bg-white p-6 sm:p-10">
                <h2 class="mb-4 text-xl font-bold text-slate-900">توضیحات {{ $product->title }}</h2>
                <div class="rich-content text-sm sm:text-base">
                    {!! \App\Support\RichContent::render($product->body) !!}
                </div>
            </section>
        @endif

        @include('partials.comments', ['comments' => $comments, 'commentableType' => 'product', 'commentableId' => $product->id])

        @if ($relatedProducts->isNotEmpty())
            <section class="mt-12">
                <h2 class="mb-5 text-xl font-bold text-slate-900">محصولات مرتبط</h2>
                <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    @foreach ($relatedProducts as $relatedProduct)
                        @include('partials.product-card', ['product' => $relatedProduct])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
