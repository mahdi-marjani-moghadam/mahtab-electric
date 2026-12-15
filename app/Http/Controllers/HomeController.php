<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Setting;
use App\Support\ContentCache;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->filled('s')) {
            return redirect()->away(search_url().'?q='.rawurlencode((string) $request->query('s')), 301);
        }

        $data = ContentCache::remember('home:data', function (): array {
            $homePage = Page::published()->where('slug', 'home')->first();
            $aboutPage = Page::published()->where('slug', 'درباره-ما')->first();

            $categoryLinks = Setting::get('home_category_links');

            if ($categoryLinks !== null) {
                $slugs = json_decode($categoryLinks, true);
                $slugs = is_array($slugs) ? $slugs : [];

                $categoriesBySlug = Category::query()
                    ->active()
                    ->withCount(['products' => fn ($query) => $query->published()])
                    ->whereIn('slug', $slugs)
                    ->get()
                    ->keyBy('slug');

                $categories = collect($slugs)
                    ->map(fn (string $slug) => $categoriesBySlug->get($slug))
                    ->filter()
                    ->values();
            } else {
                $categories = Category::navigationRoots()->filter(fn (Category $category): bool => $category->products_count > 0)->values();
            }

            $products = Product::query()
                ->published()
                ->with(['categories', 'brand'])
                ->latest('published_at')
                ->limit(8)
                ->get();

            $posts = Post::query()
                ->published()
                ->with('category')
                ->latest('published_at')
                ->limit(3)
                ->get();

            return compact('homePage', 'aboutPage', 'categories', 'products', 'posts');
        });

        return view('home', array_merge($data, [
            'metaTitle' => $data['homePage']?->meta_title ?: setting('site_name', 'الکترومهتاب'),
            'metaDescription' => $data['homePage']?->meta_description ?: setting('site_description'),
            'canonical' => home_url(),
            'editUrl' => $data['homePage'] ? route('filament.admin.resources.pages.edit', ['record' => $data['homePage']]) : null,
            'editLabel' => 'ویرایش صفحه اصلی',
        ]));
    }
}
