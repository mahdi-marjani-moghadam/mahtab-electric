<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Support\ContentCache;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class CatalogController extends Controller
{
    public function brand(string $slug, ?int $page = null): View|RedirectResponse
    {
        $brandSlug = rawurldecode($slug);
        $brand = ContentCache::remember('brand:'.$brandSlug, fn () => Brand::query()->where('slug', $brandSlug)->firstOrFail());

        if ($page !== null) {
            if ($page < 1) {
                abort(404);
            }

            if ($page === 1) {
                return redirect()->to(brand_url($brand->slug), 301);
            }

            request()->merge(['page' => $page]);
        }

        $products = Product::query()
            ->published()
            ->where('brand_id', $brand->id)
            ->with(['categories', 'brand'])
            ->latest('published_at')
            ->paginate(12);

        if ($products->currentPage() > $products->lastPage()) {
            abort(404);
        }

        if ($products->onFirstPage()) {
            $brand->recordView();
        }

        return view('catalog.index', [
            'seoPage' => 'brand',
            'brand' => $brand,
            'products' => $products,
            'categories' => $this->navigationCategories(),
            'title' => 'برند '.$brand->title,
            'subtitle' => 'محصولات برند '.$brand->title.' در '.setting('site_name', 'الکترومهتاب'),
            'metaTitle' => $brand->title.' | '.setting('site_name', 'الکترومهتاب'),
            'metaDescription' => 'محصولات برند '.$brand->title,
            'canonical' => brand_url($brand->slug, $products->currentPage()),
            'paginationUrl' => fn (int $page): string => brand_url($brand->slug, $page),
            'editUrl' => route('filament.admin.resources.brands.edit', ['record' => $brand]),
            'editLabel' => 'ویرایش برند',
        ]);
    }

    public function category(string $slug): View
    {
        $categorySlug = rawurldecode($slug);
        $category = ContentCache::remember('category:'.$categorySlug, fn () => Category::query()->active()->where('slug', $categorySlug)->firstOrFail());

        $categoryIds = $category->descendantAndSelfIds();

        $products = Product::query()
            ->published()
            ->whereHas('categories', fn ($query) => $query->whereIn('categories.id', $categoryIds))
            ->with(['categories', 'brand'])
            ->latest('published_at')
            ->paginate(12);

        if ($products->currentPage() > $products->lastPage()) {
            abort(404);
        }

        if ($products->onFirstPage()) {
            $category->recordView();
        }

        return view('catalog.category', [
            'seoPage' => 'category',
            'category' => $category,
            'products' => $products,
            'comments' => $category->comments()->approved()->latest()->get(),
            'categories' => $this->navigationCategories(),
            'metaTitle' => $category->meta_title ?: $category->title.' | '.setting('site_name', 'الکترومهتاب'),
            'metaDescription' => $category->meta_description ?: $category->description ?: Str::limit(strip_tags((string) $category->body), 160),
            'canonical' => content_url($category->slug, $products->currentPage()),
            'paginationUrl' => fn (int $page): string => content_url($category->slug, $page),
            'editUrl' => route('filament.admin.resources.categories.edit', ['record' => $category]),
            'editLabel' => 'ویرایش دسته‌بندی',
        ]);
    }

    public function product(string $slug): View
    {
        $productSlug = rawurldecode($slug);
        $product = ContentCache::remember('product:'.$productSlug, fn () => Product::query()
            ->published()
            ->with(['categories', 'brand', 'images'])
            ->where('slug', $productSlug)
            ->firstOrFail());

        $product->recordView();

        $parentIds = $product->categories->pluck('parent_id')->filter()->unique();
        $specificCategoryIds = $product->categories
            ->filter(fn (Category $category): bool => $category->parent_id !== null && ! $parentIds->contains($category->id))
            ->pluck('id');

        $relatedProducts = Product::query()
            ->published()
            ->whereKeyNot($product->id)
            ->when(
                $specificCategoryIds->isNotEmpty(),
                fn ($query) => $query->whereHas('categories', fn ($categories) => $categories->whereIn('categories.id', $specificCategoryIds)),
                fn ($query) => $query->whereRaw('1 = 0'),
            )
            ->with(['categories', 'brand'])
            ->inRandomOrder()
            ->limit(4)
            ->get();

        if ($relatedProducts->isEmpty() && $product->brand_id) {
            $relatedProducts = Product::query()
                ->published()
                ->whereKeyNot($product->id)
                ->where('brand_id', $product->brand_id)
                ->with(['categories', 'brand'])
                ->inRandomOrder()
                ->limit(4)
                ->get();
        }

        if ($relatedProducts->isEmpty()) {
            $relatedProducts = Product::query()
                ->published()
                ->whereKeyNot($product->id)
                ->with(['categories', 'brand'])
                ->latest('published_at')
                ->limit(4)
                ->get();
        }

        return view('catalog.product', [
            'seoPage' => 'product',
            'product' => $product,
            'comments' => $product->comments()->approved()->latest()->get(),
            'relatedProducts' => $relatedProducts,
            'metaTitle' => $product->meta_title ?: $product->title.' | مهتاب الکتریک',
            'metaDescription' => $product->meta_description ?: $product->excerpt,
            'canonical' => content_url($product->slug),
            'ogImage' => $product->image ? media_url($product->image) : null,
            'editUrl' => route('filament.admin.resources.products.edit', ['record' => $product]),
            'editLabel' => 'ویرایش محصول',
        ]);
    }

    public function post(string $slug): View
    {
        $postSlug = rawurldecode($slug);
        $post = ContentCache::remember('post:'.$postSlug, fn () => Post::query()
            ->published()
            ->with('category')
            ->where('slug', $postSlug)
            ->firstOrFail());

        $post->recordView();

        $relatedPosts = Post::query()
            ->published()
            ->whereKeyNot($post->id)
            ->with('category')
            ->latest('published_at')
            ->limit(3)
            ->get();

        return view('catalog.post', [
            'seoPage' => 'post',
            'post' => $post,
            'relatedPosts' => $relatedPosts,
            'metaTitle' => $post->meta_title ?: $post->title.' | '.setting('site_name', 'الکترومهتاب'),
            'metaDescription' => $post->meta_description ?: $post->excerpt,
            'canonical' => content_url($post->slug),
            'ogType' => 'article',
            'ogImage' => $post->image ? media_url($post->image) : null,
            'editUrl' => route('filament.admin.resources.posts.edit', ['record' => $post]),
            'editLabel' => 'ویرایش نوشته',
        ]);
    }

    public function postCategory(string $slug): View
    {
        $postCategorySlug = rawurldecode($slug);
        $postCategory = ContentCache::remember('post_category:'.$postCategorySlug, fn () => PostCategory::query()->where('slug', $postCategorySlug)->firstOrFail());

        $posts = Post::query()
            ->published()
            ->where('post_category_id', $postCategory->id)
            ->with('category')
            ->latest('published_at')
            ->paginate(10);

        if ($posts->currentPage() > $posts->lastPage()) {
            abort(404);
        }

        if ($posts->onFirstPage()) {
            $postCategory->recordView();
        }

        $categories = Category::navigationRoots();

        return view('catalog.blog', [
            'seoPage' => 'postCategory',
            'postCategory' => $postCategory,
            'posts' => $posts,
            'categories' => $categories,
            'metaTitle' => $postCategory->title.' | '.setting('site_name', 'الکترومهتاب'),
            'metaDescription' => $postCategory->description,
            'canonical' => content_url($postCategory->slug, $posts->currentPage()),
            'paginationUrl' => fn (int $page): string => content_url($postCategory->slug, $page),
            'editUrl' => route('filament.admin.resources.post-categories.edit', ['record' => $postCategory]),
            'editLabel' => 'ویرایش دسته وبلاگ',
        ]);
    }

    public function page(string $slug): View
    {
        $pageSlug = rawurldecode($slug);
        $page = ContentCache::remember('page:'.$pageSlug, fn () => Page::query()->published()->where('slug', $pageSlug)->firstOrFail());

        $page->recordView();

        return view('catalog.page', [
            'seoPage' => 'page',
            'page' => $page,
            'metaTitle' => $page->meta_title ?: $page->title.' | '.setting('site_name', 'الکترومهتاب'),
            'metaDescription' => $page->meta_description,
            'canonical' => content_url($page->slug),
            'editUrl' => route('filament.admin.resources.pages.edit', ['record' => $page]),
            'editLabel' => 'ویرایش صفحه',
        ]);
    }

    public function search(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));

        $products = collect();
        $posts = collect();

        if ($query !== '') {
            $products = Product::query()
                ->published()
                ->where(function ($builder) use ($query): void {
                    $builder->where('title', 'like', "%{$query}%")
                        ->orWhere('excerpt', 'like', "%{$query}%")
                        ->orWhere('body', 'like', "%{$query}%");
                })
                ->with(['categories', 'brand'])
                ->latest('published_at')
                ->limit(24)
                ->get();

            $posts = Post::query()
                ->published()
                ->where(function ($builder) use ($query): void {
                    $builder->where('title', 'like', "%{$query}%")
                        ->orWhere('excerpt', 'like', "%{$query}%")
                        ->orWhere('body', 'like', "%{$query}%");
                })
                ->latest('published_at')
                ->limit(12)
                ->get();
        }

        return view('catalog.search', [
            'seoPage' => 'search',
            'query' => $query,
            'products' => $products,
            'posts' => $posts,
            'metaTitle' => 'جستجو'.($query !== '' ? ': '.$query : '').' | '.setting('site_name', 'الکترومهتاب'),
            'metaDescription' => setting('site_description'),
            'metaRobots' => 'noindex, follow',
            'canonical' => search_url(),
            'editUrl' => route('filament.admin.resources.products.index'),
            'editLabel' => 'مدیریت محصولات',
        ]);
    }

    public function sitemapIndex(): Response
    {
        $xml = ContentCache::remember('sitemap:index', function (): string {
            $sitemaps = collect([
                ['loc' => url('sitemap-main.xml'), 'lastmod' => now()],
                ['loc' => url('sitemap-products.xml'), 'lastmod' => now()],
                ['loc' => url('sitemap-categories.xml'), 'lastmod' => now()],
                ['loc' => url('sitemap-pages.xml'), 'lastmod' => now()],
                ['loc' => url('sitemap-posts.xml'), 'lastmod' => now()],
                ['loc' => url('sitemap-brands.xml'), 'lastmod' => now()],
            ]);

            return view('sitemap-index', ['sitemaps' => $sitemaps])->render();
        });

        return response($xml)->header('Content-Type', 'application/xml');
    }

    public function sitemapMain(): Response
    {
        return $this->sitemapResponse('main', function (): array {
            return [
                ['loc' => home_url(), 'lastmod' => now()],
            ];
        });
    }

    public function sitemapBrands(): Response
    {
        return $this->sitemapResponse('brands', function (): array {
            return Brand::query()->get(['slug', 'updated_at'])
                ->map(fn (Brand $brand): array => ['loc' => brand_url($brand->slug), 'lastmod' => $brand->updated_at])
                ->all();
        });
    }

    public function sitemapPosts(): Response
    {
        return $this->sitemapResponse('posts', function (): array {
            $urls = [];

            foreach (Post::query()->published()->get(['slug', 'updated_at']) as $post) {
                $urls[] = ['loc' => content_url($post->slug), 'lastmod' => $post->updated_at];
            }

            foreach (PostCategory::query()->get(['slug', 'updated_at']) as $category) {
                $urls[] = ['loc' => content_url($category->slug), 'lastmod' => $category->updated_at];
            }

            return $urls;
        });
    }

    public function sitemapProducts(): Response
    {
        return $this->sitemapResponse('products', function (): array {
            return Product::query()->published()->get(['slug', 'updated_at'])
                ->map(fn (Product $product): array => ['loc' => content_url($product->slug), 'lastmod' => $product->updated_at])
                ->all();
        });
    }

    public function sitemapCategories(): Response
    {
        return $this->sitemapResponse('categories', function (): array {
            return Category::query()->active()->get(['slug', 'updated_at'])
                ->map(fn (Category $category): array => ['loc' => content_url($category->slug), 'lastmod' => $category->updated_at])
                ->all();
        });
    }

    public function sitemapPages(): Response
    {
        return $this->sitemapResponse('pages', function (): array {
            return Page::query()->published()->where('slug', '!=', 'home')->get(['slug', 'updated_at'])
                ->map(fn (Page $page): array => ['loc' => content_url($page->slug), 'lastmod' => $page->updated_at])
                ->all();
        });
    }

    /**
     * @param  callable(): array<int, array{loc: string, lastmod?: mixed}>  $collect
     */
    private function sitemapResponse(string $name, callable $collect): Response
    {
        $xml = ContentCache::remember('sitemap:'.$name, fn (): string => view('sitemap', ['urls' => $collect()])->render());

        return response($xml)->header('Content-Type', 'application/xml');
    }

    /**
     * @return Collection<int, Category>
     */
    private function navigationCategories()
    {
        return Category::navigationRoots();
    }
}
