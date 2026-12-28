<section id="comments" class="mt-12 rounded-3xl border border-slate-200 bg-white p-6 sm:p-8">
    <h2 class="mb-5 text-xl font-bold text-slate-900">نظرات</h2>

    @if (session('comment_status'))
        <div role="status" class="mb-5 rounded-xl bg-brand-50 px-4 py-3 text-sm text-brand-800">
            {{ session('comment_status') }}
        </div>
    @endif

    @forelse ($comments as $comment)
        <article class="border-b border-slate-100 py-4 first:pt-0">
            <div class="mb-1 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                <span class="font-bold text-slate-800">{{ $comment->name }}</span>
                <time datetime="{{ $comment->created_at->toDateString() }}">{{ $comment->created_at->format('Y/m/d') }}</time>
            </div>
            <p class="whitespace-pre-line text-sm leading-7 text-slate-700">{{ $comment->body }}</p>
        </article>
    @empty
        <p class="text-sm text-slate-500">هنوز نظری ثبت نشده است.</p>
    @endforelse

    <form action="{{ route('comments.store') }}" method="POST" class="mt-8 space-y-4">
        @csrf
        <input type="hidden" name="commentable_type" value="{{ $commentableType }}">
        <input type="hidden" name="commentable_id" value="{{ $commentableId }}">

        <h3 class="text-base font-bold text-slate-900">ثبت نظر</h3>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="comment-name-{{ $commentableType }}-{{ $commentableId }}" class="mb-1 block text-sm font-medium text-slate-700">نام</label>
                <input id="comment-name-{{ $commentableType }}-{{ $commentableId }}" type="text" name="name" value="{{ old('name') }}" required maxlength="100" class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 outline-none focus:border-brand-400 focus:bg-white">
                @error('name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="comment-email-{{ $commentableType }}-{{ $commentableId }}" class="mb-1 block text-sm font-medium text-slate-700">ایمیل (اختیاری)</label>
                <input id="comment-email-{{ $commentableType }}-{{ $commentableId }}" type="email" name="email" value="{{ old('email') }}" dir="ltr" maxlength="255" class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 outline-none focus:border-brand-400 focus:bg-white">
                @error('email')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="comment-body-{{ $commentableType }}-{{ $commentableId }}" class="mb-1 block text-sm font-medium text-slate-700">متن نظر</label>
            <textarea id="comment-body-{{ $commentableType }}-{{ $commentableId }}" name="body" rows="4" required minlength="2" maxlength="2000" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-brand-400 focus:bg-white">{{ old('body') }}</textarea>
            @error('body')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="rounded-xl bg-brand-700 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-brand-800">ثبت نظر</button>
            <p class="text-xs text-slate-500">نظر شما پس از تأیید مدیر نمایش داده می‌شود.</p>
        </div>
    </form>
</section>
