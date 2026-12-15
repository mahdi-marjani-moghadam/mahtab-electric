<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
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

        $homePage = Page::published()->where('slug', 'home')->first();
        $aboutPage = Page::published()->where('slug', 'درباره-ما')->first();

        $categories = Category::navigationRoots()->filter(fn (Category $category): bool => $category->products_count > 0)->values();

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

        return view('home', [
            'homePage' => $homePage,
            'aboutPage' => $aboutPage,
            'categories' => $categories,
            'products' => $products,
            'posts' => $posts,
            'metaTitle' => $homePage?->meta_title ?: setting('site_name', 'الکترومهتاب'),
            'metaDescription' => $homePage?->meta_description ?: setting('site_description'),
            'canonical' => home_url(),
            'editUrl' => $homePage ? route('filament.admin.resources.pages.edit', ['record' => $homePage]) : null,
            'editLabel' => 'ویرایش صفحه اصلی',
        ]);
    }
}
