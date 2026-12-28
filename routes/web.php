<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ResolveSlugController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/page/{page}', fn () => redirect('/', 301))->whereNumber('page')->name('home.page');
Route::get('/search', [CatalogController::class, 'search'])->name('search');
Route::post('/comments', [CommentController::class, 'store'])->name('comments.store');
Route::get('/feed', fn () => redirect('/', 301))->name('feed');
Route::get('/sitemap.xml', [CatalogController::class, 'sitemapIndex'])->name('sitemap');
Route::get('/sitemap-main.xml', [CatalogController::class, 'sitemapMain'])->name('sitemap.main');
Route::get('/sitemap-products.xml', [CatalogController::class, 'sitemapProducts'])->name('sitemap.products');
Route::get('/sitemap-categories.xml', [CatalogController::class, 'sitemapCategories'])->name('sitemap.categories');
Route::get('/sitemap-pages.xml', [CatalogController::class, 'sitemapPages'])->name('sitemap.pages');
Route::get('/sitemap-posts.xml', [CatalogController::class, 'sitemapPosts'])->name('sitemap.posts');
Route::get('/sitemap-brands.xml', [CatalogController::class, 'sitemapBrands'])->name('sitemap.brands');
Route::get('/sitemap_index.xml', fn () => redirect('/sitemap.xml', 301))->name('sitemap.index');
Route::get('/{sitemap}-sitemap.xml', function (string $sitemap) {
    return redirect(match ($sitemap) {
        'post', 'article' => '/sitemap-posts.xml',
        'page' => '/sitemap-pages.xml',
        'product' => '/sitemap-products.xml',
        'category', 'product_cat' => '/sitemap-categories.xml',
        'product_brand' => '/sitemap-brands.xml',
    }, 301);
})->whereIn('sitemap', ['post', 'article', 'page', 'product', 'category', 'product_brand', 'product_cat'])
    ->name('sitemap.legacy');

Route::get('/برند/{slug}', [CatalogController::class, 'brand'])->name('brand');
Route::get('/برند/{slug}/page/{page}', [CatalogController::class, 'brand'])->whereNumber('page')->name('brand.page');

Route::get('/robots.txt', function () {
    return response(
        "User-agent: *\nDisallow: /admin\n\nSitemap: ".url('sitemap.xml')."\n",
        200,
        ['Content-Type' => 'text/plain'],
    );
})->name('robots');

Route::get('/{slug}/page/{page}', ResolveSlugController::class)
    ->whereNumber('page')
    ->where('slug', '^(?!admin$|admin/|livewire$|livewire/|api$|storage$|build$).*$')
    ->name('content.page');

Route::get('/{slug}', ResolveSlugController::class)
    ->where('slug', '^(?!admin$|admin/|livewire$|livewire/|api$|storage$|build$).*$')
    ->name('content');
