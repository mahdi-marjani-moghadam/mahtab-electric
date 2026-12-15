<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Support\ContentCache;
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

        $types = ContentCache::remember('content:slug_types', function (): array {
            $types = [];

            foreach (Page::query()->published()->pluck('slug') as $itemSlug) {
                $types[$itemSlug] = 'page';
            }

            foreach (PostCategory::query()->pluck('slug') as $itemSlug) {
                $types[$itemSlug] = 'postCategory';
            }

            foreach (Post::query()->published()->pluck('slug') as $itemSlug) {
                $types[$itemSlug] = 'post';
            }

            foreach (Category::query()->active()->pluck('slug') as $itemSlug) {
                $types[$itemSlug] = 'category';
            }

            foreach (Product::query()->published()->pluck('slug') as $itemSlug) {
                $types[$itemSlug] = 'product';
            }

            return $types;
        });

        $type = $types[$slug] ?? null;

        if ($type === 'product') {
            if ($page !== null) {
                return redirect()->to(content_url($slug), 301);
            }

            return response($catalog->product($slug));
        }

        if ($type === 'category') {
            if ($page === 1) {
                return redirect()->to(content_url($slug), 301);
            }

            return response($catalog->category($slug));
        }

        if ($type === 'post') {
            if ($page !== null) {
                return redirect()->to(content_url($slug), 301);
            }

            return response($catalog->post($slug));
        }

        if ($type === 'postCategory') {
            if ($page === 1) {
                return redirect()->to(content_url($slug), 301);
            }

            return response($catalog->postCategory($slug));
        }

        if ($type === 'page') {
            if ($page !== null) {
                return redirect()->to(content_url($slug), 301);
            }

            return response($catalog->page($slug));
        }

        abort(404);
    }
}
