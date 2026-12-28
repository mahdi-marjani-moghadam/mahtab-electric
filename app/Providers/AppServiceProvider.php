<?php

namespace App\Providers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Comment;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Redirect;
use App\Models\Setting;
use App\Support\ContentCache;
use Filament\Forms\Components\FileUpload;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Symfony\Component\Mime\MimeTypes;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('Support/helpers.php');

        $this->app->scoped(HtmlSanitizerInterface::class, function (): HtmlSanitizer {
            $config = $this->app->make(HtmlSanitizerConfig::class)
                ->allowMediaSchemes(['http', 'https'])
                ->allowAttribute('width', allowedElements: ['img', 'video', 'source'])
                ->allowAttribute('height', allowedElements: ['img', 'video', 'source'])
                ->allowAttribute('autoplay', allowedElements: 'video')
                ->allowAttribute('poster', allowedElements: 'video')
                ->allowElement('iframe', [
                    'src', 'width', 'height', 'allow', 'allowfullscreen',
                    'class', 'style', 'title', 'loading', 'frameborder', 'scrolling',
                ]);

            return new HtmlSanitizer($config);
        });
    }

    public function boot(): void
    {
        View::composer('layouts.app', function ($view): void {
            $view->with('menuItems', MenuItem::navigation());
            $view->with('navPostCategory', ContentCache::remember(
                'post_categories:first',
                fn () => PostCategory::query()->first(),
            ));
        });

        foreach ([
            Brand::class,
            Category::class,
            Comment::class,
            MenuItem::class,
            Page::class,
            Post::class,
            PostCategory::class,
            Product::class,
            ProductImage::class,
            Redirect::class,
            Setting::class,
        ] as $model) {
            $model::saved(fn () => ContentCache::flush());
            $model::deleted(fn () => ContentCache::flush());
        }

        Event::listen(RequestHandled::class, function (RequestHandled $event): void {
            if (! in_array($event->request->method(), ['GET', 'HEAD', 'OPTIONS'], true) && $event->response->isSuccessful()) {
                ContentCache::flush();
            }
        });

        FileUpload::configureUsing(function (FileUpload $component): void {
            $component->getUploadedFileNameForStorageUsing(function (TemporaryUploadedFile $file): string {
                $mimeType = (string) $file->getMimeType();
                $originalExtension = strtolower($file->getClientOriginalExtension());
                $extension = $originalExtension;

                if (str_starts_with($mimeType, 'image/')
                    && ! in_array($originalExtension, MimeTypes::getDefault()->getExtensions($mimeType), true)) {
                    $extension = $file->extension() ?: $originalExtension;
                }

                return Str::ulid().'.'.$extension;
            });
        }, isImportant: true);
    }
}
