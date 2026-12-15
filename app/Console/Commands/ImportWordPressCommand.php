<?php

namespace App\Console\Commands;

use App\Models\Brand;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\User;
use App\Support\ContentCache;
use App\Support\ElementorTextExtractor;
use App\Support\RichContent;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImportWordPressCommand extends Command
{
    protected $signature = 'wp:import {--source=wordpress : Source database connection name}';

    protected $description = 'Import products, posts, pages, categories, images, SEO meta and redirects from the WordPress dump into the clean schema';

    /**
     * @var array<int, array<string, mixed>>
     */
    private array $postmeta = [];

    public function handle(): int
    {
        $source = (string) $this->option('source');

        try {
            DB::connection($source)->table('wp_posts')->limit(1)->get();
        } catch (\Throwable $exception) {
            $this->error('Cannot read WordPress database: '.$exception->getMessage());

            return self::FAILURE;
        }

        DB::transaction(function () use ($source): void {
            $this->clearCatalog();
            $this->importAdmin();
            $categoryMap = $this->importCategories($source);
            $brandMap = $this->importBrands($source);
            $postCategoryMap = $this->importPostCategories($source);
            MenuItem::seedDefaultItems();
            $this->importProducts($source, $categoryMap, $brandMap);
            $this->importPosts($source, $postCategoryMap);
            $this->importPages($source);
            $this->importRedirects($source);
            $this->seedSettings($source);
        });

        ContentCache::flush();

        $this->table(['Entity', 'Rows'], [
            ['Categories', Category::count()],
            ['Brands', Brand::count()],
            ['Products', Product::count()],
            ['Product images', ProductImage::count()],
            ['Post categories', PostCategory::count()],
            ['Menu items', MenuItem::count()],
            ['Posts', Post::count()],
            ['Pages', Page::count()],
            ['Redirects', Redirect::count()],
            ['Settings', Setting::count()],
            ['Users', User::count()],
        ]);

        $this->info('WordPress import completed.');

        return self::SUCCESS;
    }

    private function clearCatalog(): void
    {
        ProductImage::query()->delete();
        DB::table('category_product')->delete();
        Product::query()->delete();
        Post::query()->delete();
        Page::query()->delete();
        Category::query()->update(['parent_id' => null]);
        Category::query()->delete();
        Brand::query()->delete();
        PostCategory::query()->delete();
        Redirect::query()->delete();
    }

    private function importAdmin(): void
    {
        $email = (string) config('app.admin_email', env('ADMIN_EMAIL', 'hamideakhzari@gmail.com'));

        $user = User::query()->firstOrNew(['email' => $email]);
        $user->name = 'مدیر الکترومهتاب';
        $user->password = $user->exists ? $user->password : Hash::make((string) env('ADMIN_PASSWORD', 'password'));
        $user->save();
    }

    /**
     * @return array<int, int> term_id => category id
     */
    private function importCategories(string $source): array
    {
        $terms = DB::connection($source)
            ->table('wp_terms as t')
            ->join('wp_term_taxonomy as tt', 'tt.term_id', '=', 't.term_id')
            ->where('tt.taxonomy', 'product_cat')
            ->orderBy('tt.parent')
            ->orderBy('t.term_id')
            ->get(['t.term_id', 't.name', 't.slug', 'tt.parent', 'tt.description']);

        $map = [];
        $parentMap = [];

        foreach ($terms as $term) {
            $slug = $this->decodeSlug((string) $term->slug);
            $category = Category::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'title' => (string) $term->name,
                    'description' => null,
                    'body' => $this->cleanHtml((string) $term->description),
                    'parent_id' => null,
                    'is_active' => true,
                ],
            );
            $map[(int) $term->term_id] = $category->id;
            $parentMap[(int) $term->term_id] = (int) $term->parent;
        }

        foreach ($parentMap as $termId => $parentTermId) {
            if ($parentTermId > 0 && isset($map[$parentTermId])) {
                Category::query()->whereKey($map[$termId])->update(['parent_id' => $map[$parentTermId]]);
            }
        }

        return $map;
    }

    /**
     * @return array<int, int> term_id => brand id
     */
    private function importBrands(string $source): array
    {
        $terms = DB::connection($source)
            ->table('wp_terms as t')
            ->join('wp_term_taxonomy as tt', 'tt.term_id', '=', 't.term_id')
            ->where('tt.taxonomy', 'product_brand')
            ->get(['t.term_id', 't.name', 't.slug']);

        $map = [];

        foreach ($terms as $term) {
            $brand = Brand::query()->updateOrCreate(
                ['slug' => $this->decodeSlug((string) $term->slug)],
                ['title' => (string) $term->name],
            );
            $map[(int) $term->term_id] = $brand->id;
        }

        return $map;
    }

    /**
     * @return array<int, int> term_id => post category id
     */
    private function importPostCategories(string $source): array
    {
        $terms = DB::connection($source)
            ->table('wp_terms as t')
            ->join('wp_term_taxonomy as tt', 'tt.term_id', '=', 't.term_id')
            ->where('tt.taxonomy', 'category')
            ->get(['t.term_id', 't.name', 't.slug', 'tt.description']);

        $map = [];

        foreach ($terms as $term) {
            $category = PostCategory::query()->updateOrCreate(
                ['slug' => $this->decodeSlug((string) $term->slug)],
                [
                    'title' => (string) $term->name,
                    'description' => trim((string) $term->description) ?: null,
                ],
            );
            $map[(int) $term->term_id] = $category->id;
        }

        return $map;
    }

    /**
     * @param  array<int, int>  $categoryMap
     * @param  array<int, int>  $brandMap
     */
    private function importProducts(string $source, array $categoryMap, array $brandMap): void
    {
        $posts = DB::connection($source)
            ->table('wp_posts')
            ->where('post_type', 'product')
            ->where('post_status', 'publish')
            ->orderBy('ID')
            ->get(['ID', 'post_title', 'post_name', 'post_excerpt', 'post_content', 'post_date', 'post_modified']);

        $ids = $posts->pluck('ID')->map(fn ($id): int => (int) $id)->all();
        $this->loadPostmeta($source, $ids);

        $relationships = $this->loadTermRelationships($source, $ids);

        foreach ($posts as $row) {
            $id = (int) $row->ID;
            $meta = $this->meta($id);
            $slug = $this->uniqueSlug(Product::class, $this->decodeSlug((string) $row->post_name), $id);

            $brandId = null;
            $categoryIds = [];

            foreach ($relationships[$id] ?? [] as $termId => $taxonomy) {
                if ($taxonomy === 'product_brand' && isset($brandMap[$termId])) {
                    $brandId ??= $brandMap[$termId];
                }

                if ($taxonomy === 'product_cat' && isset($categoryMap[$termId])) {
                    $categoryIds[] = $categoryMap[$termId];
                }
            }

            $imageId = (int) ($meta['_thumbnail_id'] ?? 0);
            $image = $imageId ? $this->attachmentPath($source, $imageId) : null;
            $imageAlt = $imageId ? $this->attachmentAlt($source, $imageId) : null;

            $product = Product::query()->updateOrCreate(
                ['wp_id' => $id],
                [
                    'title' => $this->cleanTitle((string) $row->post_title),
                    'slug' => $slug,
                    'brand_id' => $brandId,
                    'excerpt' => $this->cleanHtml((string) $row->post_excerpt),
                    'body' => $this->cleanHtml((string) $row->post_content),
                    'image' => $image,
                    'image_alt' => $imageAlt,
                    'meta_title' => $this->seoTitle($meta),
                    'meta_description' => $this->seoDescription($meta),
                    'focus_keyword' => $this->focusKeyword($meta),
                    'is_published' => true,
                    'published_at' => Carbon::parse($row->post_date),
                ],
            );

            $product->categories()->sync(array_values(array_unique($categoryIds)));

            $gallery = array_filter(array_map('intval', explode(',', (string) ($meta['_product_image_gallery'] ?? ''))));

            foreach (array_values($gallery) as $index => $attachmentId) {
                $path = $this->attachmentPath($source, $attachmentId);

                if ($path) {
                    ProductImage::query()->updateOrCreate(
                        ['product_id' => $product->id, 'path' => $path],
                        ['alt' => $this->attachmentAlt($source, $attachmentId), 'sort_order' => $index],
                    );
                }
            }
        }
    }

    /**
     * @param  array<int, int>  $postCategoryMap
     */
    private function importPosts(string $source, array $postCategoryMap): void
    {
        $posts = DB::connection($source)
            ->table('wp_posts')
            ->where('post_type', 'post')
            ->where('post_status', 'publish')
            ->orderBy('ID')
            ->get(['ID', 'post_title', 'post_name', 'post_excerpt', 'post_content', 'post_date']);

        $ids = $posts->pluck('ID')->map(fn ($id): int => (int) $id)->all();
        $this->loadPostmeta($source, $ids);
        $relationships = $this->loadTermRelationships($source, $ids);

        foreach ($posts as $row) {
            $id = (int) $row->ID;
            $meta = $this->meta($id);
            $slug = $this->uniqueSlug(Post::class, $this->decodeSlug((string) $row->post_name), $id);

            $categoryId = null;
            foreach ($relationships[$id] ?? [] as $termId => $taxonomy) {
                if ($taxonomy === 'category' && isset($postCategoryMap[$termId])) {
                    $categoryId ??= $postCategoryMap[$termId];
                }
            }
            $categoryId ??= array_values($postCategoryMap)[0] ?? null;

            $body = $this->cleanHtml((string) $row->post_content);
            if (trim(strip_tags($body)) === '') {
                $body = ElementorTextExtractor::extract($meta['_elementor_data'] ?? null);
            }

            $excerpt = trim((string) $row->post_excerpt);
            if ($excerpt === '') {
                $excerpt = Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($body)) ?? ''), 220);
            }

            $imageId = (int) ($meta['_thumbnail_id'] ?? 0);

            Post::query()->updateOrCreate(
                ['wp_id' => $id],
                [
                    'post_category_id' => $categoryId,
                    'title' => $this->cleanTitle((string) $row->post_title),
                    'slug' => $slug,
                    'excerpt' => $excerpt,
                    'body' => $body,
                    'image' => $imageId ? $this->attachmentPath($source, $imageId) : null,
                    'image_alt' => $imageId ? $this->attachmentAlt($source, $imageId) : null,
                    'meta_title' => $this->seoTitle($meta),
                    'meta_description' => $this->seoDescription($meta) ?? Str::limit(strip_tags($excerpt), 160),
                    'focus_keyword' => $this->focusKeyword($meta),
                    'is_published' => true,
                    'published_at' => Carbon::parse($row->post_date),
                ],
            );
        }
    }

    private function importPages(string $source): void
    {
        $posts = DB::connection($source)
            ->table('wp_posts')
            ->where('post_type', 'page')
            ->where('post_status', 'publish')
            ->whereNotIn('post_name', ['shop'])
            ->orderBy('ID')
            ->get(['ID', 'post_title', 'post_name', 'post_content']);

        $ids = $posts->pluck('ID')->map(fn ($id): int => (int) $id)->all();
        $this->loadPostmeta($source, $ids);

        foreach ($posts as $row) {
            $id = (int) $row->ID;
            $meta = $this->meta($id);
            $isHome = $id === 65;
            $slug = $isHome ? 'home' : $this->decodeSlug((string) $row->post_name);

            $body = ElementorTextExtractor::extract($meta['_elementor_data'] ?? null);
            if (trim(strip_tags($body)) === '') {
                $body = $this->cleanHtml((string) $row->post_content);
            }

            if ($isHome) {
                $body = str_replace(
                    [
                        "<h2>پرفروش ترین محصولات الکترومهتاب</h2>\n",
                        "<h2>گلند کابل</h2>\n",
                        "<h2>لوله فلکسیبل</h2>\n",
                    ],
                    '',
                    (string) $body,
                );
            }

            Page::query()->updateOrCreate(
                ['wp_id' => $id],
                [
                    'title' => $this->cleanTitle((string) $row->post_title),
                    'slug' => $this->uniqueSlug(Page::class, $slug, $id),
                    'body' => $body,
                    'meta_title' => $this->seoTitle($meta),
                    'meta_description' => $this->seoDescription($meta),
                    'is_published' => true,
                ],
            );
        }
    }

    private function importRedirects(string $source): void
    {
        $rows = DB::connection($source)
            ->table('wp_redirection_items')
            ->where('status', 'enabled')
            ->get(['url', 'action_data', 'action_code']);

        foreach ($rows as $row) {
            $from = $this->normalizePath((string) $row->url);
            $to = $this->normalizeTarget((string) $row->action_data);

            if ($from === '' || $to === '' || $this->samePath($from, $to)) {
                $to = $to === '' ? '' : $this->legacyFallbackPath($from, '', $to);
            }

            if ($from === '' || $to === '' || $this->samePath($from, $to)) {
                continue;
            }

            Redirect::query()->updateOrCreate(
                ['from_path' => $from],
                ['to_path' => $to, 'status_code' => (int) ($row->action_code ?: 301)],
            );
        }

        $rankMathRows = DB::connection($source)
            ->table('wp_rank_math_redirections')
            ->where('status', 'active')
            ->get(['sources', 'url_to', 'header_code']);

        foreach ($rankMathRows as $row) {
            $sources = @unserialize((string) $row->sources);

            if (! is_array($sources)) {
                continue;
            }

            foreach ($sources as $sourceRule) {
                $pattern = is_array($sourceRule) ? (string) ($sourceRule['pattern'] ?? '') : '';

                if ($pattern === '' || str_contains($pattern, '$') || str_contains($pattern, '^')) {
                    continue;
                }

                $from = $this->normalizePath('/'.$pattern);
                $to = $this->normalizeTarget((string) $row->url_to);

                if ($from === '' || $to === '' || $this->samePath($from, $to)) {
                    continue;
                }

                Redirect::query()->updateOrCreate(
                    ['from_path' => $from],
                    ['to_path' => $to, 'status_code' => (int) ($row->header_code ?: 301)],
                );
            }
        }

        $this->importLegacyRedirects($source);
    }

    private function importLegacyRedirects(string $source): void
    {
        $this->addLegacyRedirect('/'.rawurldecode('خانه'), '/');

        $tags = DB::connection($source)
            ->table('wp_terms as t')
            ->join('wp_term_taxonomy as tt', 'tt.term_id', '=', 't.term_id')
            ->where('tt.taxonomy', 'product_tag')
            ->get(['t.term_id', 'tt.term_taxonomy_id', 't.slug']);

        foreach ($tags as $tag) {
            $old = $this->decodeSlug((string) $tag->slug);

            $productWpId = DB::connection($source)
                ->table('wp_term_relationships')
                ->where('term_taxonomy_id', $tag->term_taxonomy_id)
                ->value('object_id');

            $targetSlug = $productWpId
                ? Product::query()->where('wp_id', (int) $productWpId)->value('slug')
                : null;

            $to = $targetSlug ? '/'.$targetSlug : '/shop';

            $this->addLegacyRedirect('/'.$old, $to);
            $this->addLegacyRedirect('/product-tag/'.$old, $to);
        }

        $rows = DB::connection($source)
            ->table('wp_postmeta as pm')
            ->join('wp_posts as p', 'p.ID', '=', 'pm.post_id')
            ->where('pm.meta_key', '_wp_old_slug')
            ->whereIn('p.post_type', ['product', 'post', 'page'])
            ->get(['p.ID', 'p.post_type', 'p.post_status', 'pm.meta_value']);

        foreach ($rows as $row) {
            $old = rawurldecode(trim((string) $row->meta_value, '/'));

            if ($old === '' || str_contains($old, '__trashed')) {
                continue;
            }

            $slug = match ($row->post_type) {
                'product' => Product::query()->where('wp_id', (int) $row->ID)->value('slug'),
                'post' => Post::query()->where('wp_id', (int) $row->ID)->value('slug'),
                'page' => Page::query()->where('wp_id', (int) $row->ID)->value('slug'),
                default => null,
            };

            $to = $slug ? '/'.$slug : $this->legacyFallbackPath('/'.$old, (string) $row->post_type);

            $this->addLegacyRedirect('/'.$old, $to);
        }
    }

    private function addLegacyRedirect(string $from, string $to): void
    {
        $from = $this->normalizePath($from);
        $to = $to === '/' ? '/' : $this->normalizePath($to);

        if ($from === '' || $from === '/' || $to === '' || $this->samePath($from, $to)) {
            return;
        }

        Redirect::query()->firstOrCreate(
            ['from_path' => $from],
            ['to_path' => $to, 'status_code' => 301],
        );
    }

    private function legacyFallbackPath(string $path, string $postType = '', ?string $fallback = null): string
    {
        $decoded = rawurldecode($path);

        if (str_contains($decoded, 'خانه')) {
            return '/';
        }

        if (str_contains($decoded, 'پلی-امید') || str_contains($decoded, 'پلی-آمید')) {
            return '/لوله-پلی-آمید-برق';
        }

        if ($postType === 'product') {
            return '/shop';
        }

        if ($postType === 'post') {
            return '/وبلاگ';
        }

        return $fallback ?? '/';
    }

    private function seedSettings(string $source): void
    {
        $siteName = (string) DB::connection($source)->table('wp_options')->where('option_name', 'blogname')->value('option_value');

        $defaults = [
            'site_name' => $siteName ?: 'الکترومهتاب',
            'site_description' => 'تأمین و فروش تجهیزات برق صنعتی و ساختمانی',
            'phone' => '021-33114994',
            'mobile' => '09125010227',
            'email' => 'EmadAdeli2910@gmail.com',
            'address' => 'تهران، لاله زار جنوبی، پاساژ اخوان، طبقه همکف، پلاک 18',
            'fax' => '021-33905687',
        ];

        foreach ($defaults as $key => $value) {
            if (! Setting::query()->where('key', $key)->exists()) {
                Setting::query()->create(['key' => $key, 'value' => $value]);
            }
        }
    }

    /**
     * @param  array<int, int>  $ids
     */
    private function loadPostmeta(string $source, array $ids): void
    {
        $this->postmeta = [];

        foreach (array_chunk($ids, 500) as $chunk) {
            $rows = DB::connection($source)
                ->table('wp_postmeta')
                ->whereIn('post_id', $chunk)
                ->get(['post_id', 'meta_key', 'meta_value']);

            foreach ($rows as $row) {
                $this->postmeta[(int) $row->post_id][(string) $row->meta_key] ??= (string) $row->meta_value;
            }
        }
    }

    /**
     * @return array<int, string>
     */
    private function meta(int $postId): array
    {
        return $this->postmeta[$postId] ?? [];
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, array<int, string>> post_id => [term_id => taxonomy]
     */
    private function loadTermRelationships(string $source, array $ids): array
    {
        $map = [];

        foreach (array_chunk($ids, 500) as $chunk) {
            $rows = DB::connection($source)
                ->table('wp_term_relationships as tr')
                ->join('wp_term_taxonomy as tt', 'tt.term_taxonomy_id', '=', 'tr.term_taxonomy_id')
                ->whereIn('tr.object_id', $chunk)
                ->get(['tr.object_id', 'tr.term_taxonomy_id', 'tt.term_id', 'tt.taxonomy']);

            foreach ($rows as $row) {
                $map[(int) $row->object_id][(int) $row->term_id] = (string) $row->taxonomy;
            }
        }

        return $map;
    }

    private function attachmentPath(string $source, int $attachmentId): ?string
    {
        $file = DB::connection($source)
            ->table('wp_postmeta')
            ->where('post_id', $attachmentId)
            ->where('meta_key', '_wp_attached_file')
            ->value('meta_value');

        return $file ? ltrim((string) $file, '/') : null;
    }

    private function attachmentAlt(string $source, int $attachmentId): ?string
    {
        $alt = DB::connection($source)
            ->table('wp_postmeta')
            ->where('post_id', $attachmentId)
            ->where('meta_key', '_wp_attachment_image_alt')
            ->value('meta_value');

        return $alt !== null && trim((string) $alt) !== '' ? trim((string) $alt) : null;
    }

    private function decodeSlug(string $slug): string
    {
        $decoded = rawurldecode(trim($slug, '/'));

        return trim($decoded) !== '' ? $decoded : Str::random(8);
    }

    private function uniqueSlug(string $modelClass, string $slug, ?int $wpId = null): string
    {
        $existing = $modelClass::query()->where('slug', $slug)->when($wpId, fn ($query) => $query->where('wp_id', '!=', $wpId))->first();

        if (! $existing) {
            return $slug;
        }

        return $slug.'-'.$wpId;
    }

    private function cleanTitle(string $title): string
    {
        return trim(html_entity_decode(strip_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function cleanHtml(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        $html = preg_replace('/<!--\s*\/?wp:.*?-->/s', '', $html) ?? $html;
        $html = RichContent::rewriteLegacyUrls($html);
        $html = preg_replace("/\n{3,}/", "\n\n", $html) ?? $html;

        return trim($html) !== '' ? trim($html) : null;
    }

    /**
     * @param  array<string, string>  $meta
     */
    private function seoTitle(array $meta): ?string
    {
        $value = $meta['_yoast_wpseo_title'] ?? $meta['rank_math_title'] ?? null;

        if ($value && str_contains($value, '%%')) {
            $value = null;
        }

        return $value ? Str::limit($this->cleanTitle($value), 255, '') : null;
    }

    /**
     * @param  array<string, string>  $meta
     */
    private function seoDescription(array $meta): ?string
    {
        $value = $meta['_yoast_wpseo_metadesc'] ?? $meta['rank_math_description'] ?? null;

        if ($value && str_contains($value, '%%')) {
            $value = null;
        }

        return $value ? $this->cleanTitle($value) : null;
    }

    /**
     * @param  array<string, string>  $meta
     */
    private function focusKeyword(array $meta): ?string
    {
        $value = $meta['_yoast_wpseo_focuskw'] ?? $meta['rank_math_focus_keyword'] ?? null;

        return $value ? trim(explode(',', $value)[0]) : null;
    }

    private function normalizePath(string $path): string
    {
        $path = trim($path);

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            $parsed = parse_url($path);
            $path = (string) ($parsed['path'] ?? '');
        }

        $path = rawurldecode($path);
        $path = '/'.ltrim($path, '/');
        $path = rtrim($path, '/');

        return $path === '' ? '/' : $path;
    }

    private function samePath(string $from, string $to): bool
    {
        if (str_starts_with($to, 'http://') || str_starts_with($to, 'https://')) {
            return false;
        }

        return rtrim($from, '/') === rtrim($to, '/');
    }

    private function normalizeTarget(string $target): string
    {
        $target = trim($target);

        if ($target === '') {
            return '';
        }

        if (str_starts_with($target, 'http://') || str_starts_with($target, 'https://')) {
            $host = parse_url($target, PHP_URL_HOST);

            if ($host && ! in_array($host, ['mahtab-electric.com', 'www.mahtab-electric.com'], true)) {
                return $target;
            }

            return $this->normalizePath($target);
        }

        return $this->normalizePath($target);
    }
}
