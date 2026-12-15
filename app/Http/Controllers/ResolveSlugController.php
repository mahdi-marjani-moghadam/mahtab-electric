<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveSlugController extends Controller
{
    public function __invoke(Request $request, CatalogController $catalog, string $slug, ?int $page = null): Response
    {
        $slug = rawurldecode($slug);

        if (blank($slug) || str_contains($slug, '/')) {
            abort(404);
        }

        if ($page !== null) {
            if ($page < 1) {
                abort(404);
            }

            $request->merge(['page' => $page]);
        }

        if (Product::query()->published()->where('slug', $slug)->exists()) {
            if ($page !== null) {
                return redirect()->to(content_url($slug), 301);
            }

            return response($catalog->product($slug));
        }

        if (Category::query()->active()->where('slug', $slug)->exists()) {
            if ($page === 1) {
                return redirect()->to(content_url($slug), 301);
            }

            return response($catalog->category($slug));
        }

        if (Post::query()->published()->where('slug', $slug)->exists()) {
            if ($page !== null) {
                return redirect()->to(content_url($slug), 301);
            }

            return response($catalog->post($slug));
        }

        if (PostCategory::query()->where('slug', $slug)->exists()) {
            if ($page === 1) {
                return redirect()->to(content_url($slug), 301);
            }

            return response($catalog->postCategory($slug));
        }

        if (Page::query()->published()->where('slug', $slug)->exists()) {
            if ($page !== null) {
                return redirect()->to(content_url($slug), 301);
            }

            return response($catalog->page($slug));
        }

        abort(404);
    }
}
