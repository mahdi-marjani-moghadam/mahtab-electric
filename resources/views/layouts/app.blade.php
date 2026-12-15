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
    <link rel="icon" href="{{ media_url('2025/01/لوگو-الکترومهتاب.webp') }}" type="image/webp">
    <link rel="apple-touch-icon" href="{{ media_url('2025/01/لوگو-الکترومهتاب.webp') }}">
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-[#f0f5fa] font-sans text-slate-800">
    <header class="sticky top-0 z-40 shadow-sm">
        <div class="bg-brand-700 text-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center" aria-label="{{ setting('site_name', 'الکترومهتاب') }}">
                    <img src="{{ media_url('2025/01/لوگو-الکترومهتاب.webp') }}" alt="{{ setting('site_name', 'الکترومهتاب') }}" class="h-8 w-auto mix-blend-lighten sm:h-10">
                </a>
                <div class="flex items-center gap-1 sm:gap-2">
                    <a href="{{ content_url('درباره-ما') }}" class="hidden rounded-md px-3 py-2 text-sm text-white/90 transition hover:bg-white/10 hover:text-accent-400 sm:inline-flex">درباره ما</a>
                    <a href="{{ content_url('تماس-با-ما') }}" class="hidden rounded-md px-3 py-2 text-sm text-white/90 transition hover:bg-white/10 hover:text-accent-400 sm:inline-flex">تماس با ما</a>
                    <a href="tel:{{ setting('mobile', setting('phone', '')) }}" class="inline-flex items-center rounded-md bg-accent-500 px-3 py-2 text-xs font-bold text-brand-900 transition hover:bg-accent-400 sm:px-4 sm:text-sm" dir="ltr">{{ setting('mobile', setting('phone', '')) }}</a>
                    <a href="{{ shop_url() }}" class="hidden rounded-md border border-white/20 px-3 py-2 text-xs font-medium text-white transition hover:border-accent-400 hover:text-accent-400 sm:inline-flex sm:text-sm">فروشگاه</a>
                    <button type="button" data-mobile-menu-toggle aria-controls="mobile-menu" aria-expanded="false" aria-label="باز کردن منو" class="inline-flex items-center justify-center rounded-md border border-white/25 bg-white/10 p-2 text-white transition hover:bg-white/20 lg:hidden">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="menu-open-icon h-5 w-5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5"/></svg>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="menu-close-icon h-5 w-5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <div class="hidden bg-accent-500 text-brand-900 lg:block">
            <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-2">
                <nav class="flex min-w-0 flex-1 items-center gap-0.5 overflow-x-auto text-sm hide-scrollbar lg:flex-wrap lg:overflow-visible">
                    <a href="{{ route('home') }}" class="shrink-0 rounded-md px-3 py-1.5 font-bold transition hover:bg-brand-900/10">خانه</a>
                    @foreach ($navCategories ?? [] as $navCategory)
                        @php($children = $navCategory->children->where('is_active', true))
                        <div class="nav-item shrink-0">
                            <a href="{{ content_url($navCategory->slug) }}" class="flex items-center gap-1 rounded-md px-3 py-1.5 font-medium text-brand-900/80 transition hover:bg-brand-900/10 hover:text-brand-900" @if ($children->isNotEmpty()) aria-haspopup="true" @endif>
                                {{ $navCategory->navigationLabel() }}
                                @if ($children->isNotEmpty())
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="nav-caret h-3 w-3 transition-transform" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                                @endif
                            </a>
                            @if ($children->isNotEmpty())
                                <div class="nav-dropdown">
                                    <ul class="nav-dropdown-panel">
                                        @foreach ($children as $child)
                                            <li><a href="{{ content_url($child->slug) }}">{{ $child->title }}</a></li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>
                        @if ($navCategory->slug === 'سرسیم')
                            <a href="{{ content_url('شیر-آبگرمکن-برقی-فوری') }}" class="shrink-0 rounded-md px-3 py-1.5 font-medium text-brand-900/80 transition hover:bg-brand-900/10 hover:text-brand-900">شیر آبگرمکن برقی فوری</a>
                        @endif
                    @endforeach
                    @if ($navPostCategory ?? null)
                        <a href="{{ content_url($navPostCategory->slug) }}" class="shrink-0 rounded-md px-3 py-1.5 font-bold transition hover:bg-brand-900/10">وبلاگ</a>
                    @endif
                    <a href="{{ content_url('درباره-ما') }}" class="shrink-0 rounded-md px-3 py-1.5 font-medium text-brand-900/80 transition hover:bg-brand-900/10 hover:text-brand-900 sm:hidden">درباره ما</a>
                    <a href="{{ content_url('تماس-با-ما') }}" class="shrink-0 rounded-md px-3 py-1.5 font-medium text-brand-900/80 transition hover:bg-brand-900/10 hover:text-brand-900 sm:hidden">تماس با ما</a>
                </nav>
                <form action="{{ route('search') }}" method="GET" class="hidden w-48 shrink-0 items-center md:flex lg:w-56">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="جستجوی محصول..." class="h-9 w-full rounded-r-lg border border-transparent bg-white px-3 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:ring-2 focus:ring-brand-900/20">
                    <button type="submit" class="h-9 rounded-l-lg bg-brand-900 px-3 text-sm font-medium text-white transition hover:bg-brand-800">جستجو</button>
                </form>
            </div>
        </div>

        <div id="mobile-menu" data-mobile-menu class="absolute inset-x-0 top-full z-50 hidden max-h-[calc(100vh-4rem)] overflow-y-auto border-t-4 border-accent-500 bg-white shadow-2xl lg:hidden">
            <div class="mx-auto max-w-7xl px-4 py-4">
                <form action="{{ route('search') }}" method="GET" class="mb-4 flex items-center">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="جستجوی محصول..." class="h-10 w-full rounded-r-xl border border-brand-200 bg-brand-50 px-4 text-sm text-slate-800 outline-none placeholder:text-slate-400 focus:border-brand-400 focus:bg-white">
                    <button type="submit" class="h-10 shrink-0 rounded-l-xl bg-brand-900 px-4 text-sm font-medium text-white transition hover:bg-brand-800">جستجو</button>
                </form>
                <nav class="divide-y divide-brand-100 text-sm">
                    <a href="{{ route('home') }}" class="block py-3 font-bold text-brand-900">خانه</a>
                    @foreach ($navCategories ?? [] as $navCategory)
                        @php($children = $navCategory->children->where('is_active', true))
                        @if ($children->isNotEmpty())
                            <details class="group">
                                <summary class="flex cursor-pointer list-none items-center justify-between py-3 font-medium text-brand-800 [&::-webkit-details-marker]:hidden">
                                    <span>{{ $navCategory->navigationLabel() }}</span>
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 text-brand-500 transition-transform group-open:rotate-180" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                                </summary>
                                <div class="mb-2 space-y-0.5 rounded-xl bg-brand-50 p-2">
                                    <a href="{{ content_url($navCategory->slug) }}" class="block rounded-lg bg-white px-3 py-2 text-xs font-bold text-brand-900">همه {{ $navCategory->navigationLabel() }}</a>
                                    @foreach ($children as $child)
                                        <a href="{{ content_url($child->slug) }}" class="block rounded-lg px-3 py-2 text-sm text-slate-700 transition hover:bg-white hover:text-brand-900">{{ $child->title }}</a>
                                    @endforeach
                                </div>
                            </details>
                        @else
                            <a href="{{ content_url($navCategory->slug) }}" class="block py-3 font-medium text-brand-800">{{ $navCategory->navigationLabel() }}</a>
                        @endif
                        @if ($navCategory->slug === 'سرسیم')
                            <a href="{{ content_url('شیر-آبگرمکن-برقی-فوری') }}" class="block py-3 font-medium text-brand-800">شیر آبگرمکن برقی فوری</a>
                        @endif
                    @endforeach
                    @if ($navPostCategory ?? null)
                        <a href="{{ content_url($navPostCategory->slug) }}" class="block py-3 font-bold text-brand-900">وبلاگ</a>
                    @endif
                    <a href="{{ content_url('درباره-ما') }}" class="block py-3 font-medium text-brand-800">درباره ما</a>
                    <a href="{{ content_url('تماس-با-ما') }}" class="block py-3 font-medium text-brand-800">تماس با ما</a>
                    <a href="{{ shop_url() }}" class="block py-3 font-medium text-brand-800">فروشگاه</a>
                </nav>
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <a href="tel:{{ setting('mobile', setting('phone', '')) }}" class="rounded-xl bg-accent-500 px-4 py-3 text-center text-sm font-bold text-brand-900 transition hover:bg-accent-400" dir="ltr">{{ setting('mobile', setting('phone', '')) }}</a>
                    <a href="tel:{{ setting('phone', '') }}" class="rounded-xl border border-brand-200 px-4 py-3 text-center text-sm font-bold text-brand-800 transition hover:border-brand-300" dir="ltr">{{ setting('phone', '') }}</a>
                </div>
            </div>
        </div>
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

    <footer class="mt-16 bg-brand-700 text-slate-300">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 md:grid-cols-4">
            <div class="md:col-span-2">
                <div class="mb-3 flex items-center gap-2">
                    <img src="{{ media_url('2025/01/لوگو-الکترومهتاب.webp') }}" alt="{{ setting('site_name', 'الکترومهتاب') }}" class="h-9 w-auto mix-blend-lighten">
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
                    <li><a href="{{ shop_url() }}" class="transition hover:text-white">فروشگاه</a></li>
                    @if ($navPostCategory ?? null)
                        <li><a href="{{ content_url($navPostCategory->slug) }}" class="transition hover:text-white">وبلاگ</a></li>
                    @endif
                    <li><a href="{{ content_url('درباره-ما') }}" class="transition hover:text-white">درباره ما</a></li>
                    <li><a href="{{ content_url('تماس-با-ما') }}" class="transition hover:text-white">تماس با ما</a></li>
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
