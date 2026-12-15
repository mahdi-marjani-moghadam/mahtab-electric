<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class SyncLegacyMediaCommand extends Command
{
    protected $signature = 'media:sync-legacy {--chunk=10 : Concurrent downloads per batch} {--source=wordpress : WordPress database connection}';

    protected $description = 'Download missing legacy /wp-content/uploads files from the old site into public/wp-content/uploads';

    public function handle(): int
    {
        $paths = $this->collectPaths((string) $this->option('source'));

        $missing = $paths->reject(fn (string $path): bool => Storage::disk('wp_uploads')->exists($path))->values();

        if ($missing->isEmpty()) {
            $this->info('All legacy media files already exist locally.');

            return self::SUCCESS;
        }

        $this->info('Missing files: '.$missing->count());
        $downloaded = 0;
        $failed = 0;
        $base = rtrim((string) config('app.legacy_media_url'), '/');
        $chunkSize = max(1, (int) $this->option('chunk'));

        foreach ($missing->chunk($chunkSize) as $chunk) {
            $chunk = $chunk->values();

            /** @var array<int, Response> $responses */
            $responses = Http::pool(function (Pool $pool) use ($chunk, $base): array {
                return $chunk->map(fn (string $path) => $pool->timeout(40)->get($base.'/'.$this->encodeUrlPath($path)))->all();
            });

            foreach ($chunk as $index => $path) {
                $response = $responses[$index] ?? null;

                if ($response instanceof Response && $response->successful() && $response->body() !== '') {
                    Storage::disk('wp_uploads')->put($path, $response->body());
                    $downloaded++;
                } else {
                    $failed++;
                    $this->warn('Failed: '.$path);
                }
            }
        }

        $this->info("Downloaded: {$downloaded}, failed: {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return Collection<int, string>
     */
    private function collectPaths(string $source): Collection
    {
        $paths = collect();

        try {
            $rows = DB::connection($source)
                ->table('wp_postmeta')
                ->where('meta_key', '_wp_attached_file')
                ->pluck('meta_value');

            $paths = $paths->merge($rows->filter()->map(fn (string $path): string => $this->normalizePath($path)));
        } catch (\Throwable) {
            // Source database is optional when media files are already present.
        }

        $texts = collect();

        Product::query()->select(['body', 'excerpt', 'image'])->chunk(100, function ($products) use ($texts): void {
            foreach ($products as $product) {
                $texts->push($product->body, $product->excerpt, $product->image);
            }
        });

        ProductImage::query()->pluck('path')->each(fn ($path) => $texts->push($path));
        Post::query()->select(['body', 'excerpt', 'image'])->chunk(100, function ($posts) use ($texts): void {
            foreach ($posts as $post) {
                $texts->push($post->body, $post->excerpt, $post->image);
            }
        });
        Page::query()->select(['body', 'image'])->chunk(100, function ($pages) use ($texts): void {
            foreach ($pages as $page) {
                $texts->push($page->body, $page->image);
            }
        });
        Category::query()->select(['description', 'body'])->chunk(100, function ($categories) use ($texts): void {
            foreach ($categories as $category) {
                $texts->push($category->description, $category->body);
            }
        });

        foreach ($texts->filter()->all() as $text) {
            $decoded = html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

            if (preg_match_all('~/wp-content/uploads/([^\s"\'<>)]+)~u', $decoded, $matches)) {
                foreach ($matches[1] as $path) {
                    $paths->push($this->normalizePath($path));
                }
            }
        }

        return $paths
            ->filter(fn (string $path): bool => $path !== '' && ! str_contains($path, '..'))
            ->unique()
            ->values();
    }

    private function normalizePath(string $path): string
    {
        $path = trim($path, " \t\n\r\0\x0B/");
        $path = preg_replace('/[?#].*$/', '', $path) ?? $path;

        return ltrim(rawurldecode($path), '/');
    }

    private function encodeUrlPath(string $path): string
    {
        return implode('/', array_map('rawurlencode', explode('/', $path)));
    }
}
