<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ResolveSlugController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/shop', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/search', [CatalogController::class, 'search'])->name('search');
Route::get('/sitemap.xml', [CatalogController::class, 'sitemap'])->name('sitemap');

Route::get('/robots.txt', function () {
    return response(
        "User-agent: *\nDisallow: /admin\n\nSitemap: ".url('sitemap.xml')."\n",
        200,
        ['Content-Type' => 'text/plain'],
    );
})->name('robots');

Route::get('/{slug}', ResolveSlugController::class)
    ->where('slug', '^(?!admin$|admin/|livewire$|livewire/|api$|storage$|build$).*$')
    ->name('content');
