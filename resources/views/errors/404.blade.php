@extends('layouts.app')

@section('content')
    <div class="mx-auto flex max-w-3xl flex-col items-center px-4 py-24 text-center">
        <span class="mb-6 flex h-20 w-20 items-center justify-center rounded-3xl bg-brand-50 text-brand-700">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-10 w-10"><path d="M13.5 2L4.5 13.5h6L9 22l9.5-11.5h-6L13.5 2z"/></svg>
        </span>
        <h1 class="text-3xl font-bold text-slate-900">صفحه پیدا نشد</h1>
        <p class="mt-3 text-sm leading-7 text-slate-600">صفحه‌ای که دنبال آن هستید حذف شده یا آدرس آن تغییر کرده است.</p>
        <div class="mt-7 flex flex-wrap justify-center gap-3">
            <a href="{{ route('home') }}" class="rounded-xl bg-brand-700 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-brand-800">بازگشت به خانه</a>
            <a href="{{ route('search') }}" class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 transition hover:border-brand-300">جستجوی محصولات</a>
        </div>
    </div>
@endsection
