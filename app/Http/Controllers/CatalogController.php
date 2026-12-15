<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CatalogController extends Controller
{
    public function index(Request $request, ?int $page = null): View|RedirectResponse
    {
        if ($page !== null) {
            if ($page < 1) {
                abort(404);
            }

            if ($page === 1) {
                return redirect()->to(shop_url(), 301);
            }

            $request->merge(['page' => $page]);
        }

        $products = Product::query()
            ->published()
            ->with(['categories', 'brand'])
            ->latest('published_at')
            ->paginate(12);

        if ($products->currentPage() > $products->lastPage()) {
            abort(404);
        }

        return view('catalog.index', [
            'seoPage' => 'shop',
            'products' => $products,
            'categories' => $this->navigationCategories(),
            'title' => 'فروشگاه',
            'metaTitle' => 'فروشگاه | '.setting('site_name', 'الکترومهتاب'),
            'metaDescription' => setting('site_description'),
            'canonical' => shop_url($products->currentPage()),
            'paginationUrl' => fn (int $page): string => shop_url($page),
            'editUrl' => route('filament.admin.resources.products.index'),
            'editLabel' => 'مدیریت محصولات',
        ]);
    }

    public function brand(string $slug, ?int $page = null): View|RedirectResponse
    {
        $brand = Brand::query()->where('slug', rawurldecode($slug))->firstOrFail();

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
        $category = Category::query()->active()->where('slug', rawurldecode($slug))->firstOrFail();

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

        return view('catalog.category', [
            'seoPage' => 'category',
            'category' => $category,
            'products' => $products,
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
        $product = Product::query()
            ->published()
            ->with(['categories', 'brand', 'images'])
            ->where('slug', rawurldecode($slug))
            ->firstOrFail();

        $product->increment('views');

        $relatedProducts = Product::query()
            ->published()
            ->whereKeyNot($product->id)
            ->whereHas('categories', fn ($query) => $query->whereIn('categories.id', $product->categories->pluck('id')))
            ->with(['categories', 'brand'])
            ->inRandomOrder()
            ->limit(4)
            ->get();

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
        $post = Post::query()
            ->published()
            ->with('category')
            ->where('slug', rawurldecode($slug))
            ->firstOrFail();

        $post->increment('views');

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
        $postCategory = PostCategory::query()->where('slug', rawurldecode($slug))->firstOrFail();

        $posts = Post::query()
            ->published()
            ->where('post_category_id', $postCategory->id)
            ->with('category')
            ->latest('published_at')
            ->paginate(10);

        if ($posts->currentPage() > $posts->lastPage()) {
            abort(404);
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
        $page = Page::query()->published()->where('slug', rawurldecode($slug))->firstOrFail();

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

    public function sitemap()
    {
        $urls = collect();

        $urls->push(['loc' => home_url(), 'lastmod' => now()]);

        foreach (Product::query()->published()->get(['slug', 'updated_at']) as $product) {
            $urls->push(['loc' => content_url($product->slug), 'lastmod' => $product->updated_at]);
        }

        foreach (Category::query()->active()->get(['slug', 'updated_at']) as $category) {
            $urls->push(['loc' => content_url($category->slug), 'lastmod' => $category->updated_at]);
        }

        foreach (Brand::query()->get(['slug', 'updated_at']) as $brand) {
            $urls->push(['loc' => brand_url($brand->slug), 'lastmod' => $brand->updated_at]);
        }

        foreach (Post::query()->published()->get(['slug', 'updated_at']) as $post) {
            $urls->push(['loc' => content_url($post->slug), 'lastmod' => $post->updated_at]);
        }

        foreach (PostCategory::query()->get(['slug', 'updated_at']) as $category) {
            $urls->push(['loc' => content_url($category->slug), 'lastmod' => $category->updated_at]);
        }

        foreach (Page::query()->published()->where('slug', '!=', 'home')->get(['slug', 'updated_at']) as $page) {
            $urls->push(['loc' => content_url($page->slug), 'lastmod' => $page->updated_at]);
        }

        $urls->push(['loc' => shop_url(), 'lastmod' => now()]);

        return response()
            ->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml');
    }

    /**
     * @return Collection<int, Category>
     */
    private function navigationCategories()
    {
        return Category::navigationRoots();
    }
}
