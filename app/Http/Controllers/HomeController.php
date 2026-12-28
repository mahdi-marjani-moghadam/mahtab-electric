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
use Illuminate\Support\Collection;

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

            $posts = Post::query()
                ->published()
                ->with('category')
                ->latest('published_at')
                ->limit(3)
                ->get();

            return compact('homePage', 'aboutPage', 'categories', 'posts');
        });

        $data['homePage']?->recordView();

        return view('home', array_merge($data, [
            'products' => $this->randomProductsByCategory(),
            'metaTitle' => $data['homePage']?->meta_title ?: setting('site_name', 'الکترومهتاب'),
            'metaDescription' => $data['homePage']?->meta_description ?: setting('site_description'),
            'canonical' => home_url(),
            'editUrl' => $data['homePage'] ? route('filament.admin.resources.pages.edit', ['record' => $data['homePage']]) : null,
            'editLabel' => 'ویرایش صفحه اصلی',
        ]));
    }

    private function randomProductsByCategory(int $limit = 8): Collection
    {
        $groups = ContentCache::remember('home:category_product_ids', function (): array {
            return Category::navigationRoots()
                ->mapWithKeys(function (Category $category): array {
                    $productIds = Product::query()
                        ->published()
                        ->whereHas('categories', fn ($query) => $query->whereIn('categories.id', $category->descendantAndSelfIds()))
                        ->pluck('id')
                        ->all();

                    return [$category->id => $productIds];
                })
                ->filter()
                ->all();
        });

        $productIds = collect($groups)
            ->shuffle()
            ->take($limit)
            ->map(fn (array $ids): int => $ids[array_rand($ids)])
            ->unique()
            ->values();

        $products = Product::query()
            ->with(['categories', 'brand'])
            ->whereIn('id', $productIds)
            ->get();

        return $productIds
            ->map(fn (int $id) => $products->firstWhere('id', $id))
            ->filter()
            ->values();
    }
}
