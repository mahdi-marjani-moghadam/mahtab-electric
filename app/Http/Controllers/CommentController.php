<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommentController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'commentable_type' => ['required', Rule::in(['product', 'category'])],
            'commentable_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'body' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        $target = match ($validated['commentable_type']) {
            'product' => Product::query()->published()->findOrFail($validated['commentable_id']),
            'category' => Category::query()->active()->findOrFail($validated['commentable_id']),
        };

        $target->comments()->create([
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'body' => $validated['body'],
            'is_approved' => false,
        ]);

        return redirect()
            ->to(content_url($target->slug).'#comments')
            ->with('comment_status', 'نظر شما ثبت شد و پس از تأیید مدیر نمایش داده می‌شود.');
    }
}
