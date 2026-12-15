<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $metaTitle ?? setting('site_name', 'الکترومهتاب'))</title>
    <meta name="description" content="{{ strip_tags($metaDescription ?? setting('site_description', '')) }}">
    <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
    <meta name="legacy-media-url" content="{{ config('app.legacy_media_url') }}">
    <meta property="og:locale" content="fa_IR">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', $metaTitle ?? setting('site_name', 'الکترومهتاب'))">
    <meta property="og:description" content="{{ strip_tags($metaDescription ?? setting('site_description', '')) }}">
    <meta property="og:url" content="{{ $canonical ?? url()->current() }}">
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-slate-50 font-sans text-slate-800">
    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 shadow-sm backdrop-blur">
        <div class="bg-slate-900 text-slate-300">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-2 text-xs sm:text-sm">
                <a href="tel:{{ setting('mobile', setting('phone', '')) }}" class="flex items-center gap-1.5 font-medium text-white transition hover:text-brand-300">
                    <span class="inline-block h-2 w-2 rounded-full bg-emerald-400"></span>
                    تماس با فروش: {{ setting('mobile', setting('phone', '')) }}
                </a>
                <div class="flex items-center gap-4">
                    <span class="hidden sm:inline">{{ setting('address', '') }}</span>
                    <a href="mailto:{{ setting('email', '') }}" class="hidden md:inline transition hover:text-white">{{ setting('email', '') }}</a>
                </div>
            </div>
        </div>

        <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-3">
            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-brand-600 to-brand-800 text-white shadow-md">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-6 w-6"><path d="M13.5 2L4.5 13.5h6L9 22l9.5-11.5h-6L13.5 2z"/></svg>
                </span>
                <span class="flex flex-col">
                    <span class="text-lg font-bold leading-tight text-slate-900">{{ setting('site_name', 'الکترومهتاب') }}</span>
                    <span class="text-[11px] text-slate-500">تجهیزات برق صنعتی و ساختمانی</span>
                </span>
            </a>

            <form action="{{ route('search') }}" method="GET" class="mx-auto hidden w-full max-w-md items-center md:flex">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="جستجوی محصول..." class="h-10 w-full rounded-r-xl border border-slate-200 bg-slate-50 px-4 text-sm outline-none transition focus:border-brand-500 focus:bg-white focus:ring-2 focus:ring-brand-100">
                <button type="submit" class="h-10 rounded-l-xl bg-brand-700 px-4 text-sm font-medium text-white transition hover:bg-brand-800">جستجو</button>
            </form>

            <div class="mr-auto flex items-center gap-2 lg:mr-0">
                <a href="tel:{{ setting('mobile', setting('phone', '')) }}" class="hidden items-center gap-2 rounded-xl bg-accent-500 px-4 py-2.5 text-sm font-bold text-slate-900 shadow-sm transition hover:bg-accent-400 sm:flex">
                    تماس و ثبت سفارش
                </a>
                <a href="{{ route('catalog.index') }}" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:border-brand-300 hover:text-brand-700">فروشگاه</a>
            </div>
        </div>

        <nav class="border-t border-slate-100 bg-white">
            <div class="mx-auto flex max-w-7xl items-center gap-1 overflow-x-auto px-4 py-2 text-sm hide-scrollbar lg:flex-wrap lg:overflow-visible">
                <a href="{{ route('home') }}" class="shrink-0 rounded-lg px-3 py-1.5 font-medium text-slate-700 transition hover:bg-brand-50 hover:text-brand-700">خانه</a>
                @foreach ($navCategories ?? [] as $navCategory)
                    <a href="{{ route('content', $navCategory->slug) }}" class="shrink-0 rounded-lg px-3 py-1.5 text-slate-600 transition hover:bg-brand-50 hover:text-brand-700">{{ $navCategory->title }}</a>
                @endforeach
                @if ($navPostCategory ?? null)
                    <a href="{{ route('content', $navPostCategory->slug) }}" class="shrink-0 rounded-lg px-3 py-1.5 font-medium text-slate-700 transition hover:bg-brand-50 hover:text-brand-700">وبلاگ</a>
                @endif
                <a href="{{ route('content', 'درباره-ما') }}" class="shrink-0 rounded-lg px-3 py-1.5 text-slate-600 transition hover:bg-brand-50 hover:text-brand-700">درباره ما</a>
                <a href="{{ route('content', 'تماس-با-ما') }}" class="shrink-0 rounded-lg px-3 py-1.5 text-slate-600 transition hover:bg-brand-50 hover:text-brand-700">تماس با ما</a>
            </div>
        </nav>
    </header>

    @if (auth()->check())
        <div class="border-b border-brand-200 bg-brand-50">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-2 text-xs">
                <span class="font-medium text-brand-900">شما به عنوان مدیر وارد شده‌اید</span>
                <div class="flex flex-wrap items-center gap-2">
                    @if (! empty($editUrl ?? null))
                        <a href="{{ $editUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-700 px-3 py-1.5 font-bold text-white transition hover:bg-brand-800">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zM19.5 13.5v5.25A2.25 2.25 0 0117.25 21H5.25A2.25 2.25 0 013 18.75V6.75A2.25 2.25 0 015.25 4.5H10.5"/></svg>
                            {{ $editLabel ?? 'ویرایش در پنل ادمین' }}
                        </a>
                    @endif
                    <a href="{{ url('/admin') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg border border-brand-300 bg-white px-3 py-1.5 font-medium text-brand-800 transition hover:bg-brand-100">
                        پنل مدیریت
                    </a>
                </div>
            </div>
        </div>
    @endif

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="mt-16 bg-slate-900 text-slate-300">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 md:grid-cols-4">
            <div class="md:col-span-2">
                <div class="mb-3 flex items-center gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-600 text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5"><path d="M13.5 2L4.5 13.5h6L9 22l9.5-11.5h-6L13.5 2z"/></svg>
                    </span>
                    <span class="text-lg font-bold text-white">{{ setting('site_name', 'الکترومهتاب') }}</span>
                </div>
                <p class="max-w-xl text-sm leading-7 text-slate-400">{{ setting('site_description', '') }} — تأمین و فروش انواع لوله، گلند، کابلشو، سرسیم و تجهیزات برق صنعتی با کیفیت و ارسال سریع.</p>
                <a href="tel:{{ setting('mobile', setting('phone', '')) }}" class="mt-5 inline-flex items-center gap-2 rounded-xl bg-accent-500 px-4 py-2 text-sm font-bold text-slate-900 transition hover:bg-accent-400">
                    {{ setting('mobile', setting('phone', '')) }}
                </a>
            </div>
            <div>
                <h3 class="mb-3 text-sm font-bold text-white">دسترسی سریع</h3>
                <ul class="space-y-2 text-sm text-slate-400">
                    <li><a href="{{ route('home') }}" class="transition hover:text-white">خانه</a></li>
                    <li><a href="{{ route('catalog.index') }}" class="transition hover:text-white">فروشگاه</a></li>
                    @if ($navPostCategory ?? null)
                        <li><a href="{{ route('content', $navPostCategory->slug) }}" class="transition hover:text-white">وبلاگ</a></li>
                    @endif
                    <li><a href="{{ route('content', 'درباره-ما') }}" class="transition hover:text-white">درباره ما</a></li>
                    <li><a href="{{ route('content', 'تماس-با-ما') }}" class="transition hover:text-white">تماس با ما</a></li>
                </ul>
            </div>
            <div>
                <h3 class="mb-3 text-sm font-bold text-white">اطلاعات تماس</h3>
                <ul class="space-y-2 text-sm leading-6 text-slate-400">
                    <li>تلفن: {{ setting('phone', '') }}</li>
                    <li>موبایل: {{ setting('mobile', '') }}</li>
                    <li>فکس: {{ setting('fax', '') }}</li>
                    <li>ایمیل: {{ setting('email', '') }}</li>
                    <li>{{ setting('address', '') }}</li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10 py-4 text-center text-xs text-slate-500">
            © {{ now()->format('Y') }} {{ setting('site_name', 'الکترومهتاب') }} — تمامی حقوق محفوظ است.
        </div>
    </footer>
</body>
</html>
