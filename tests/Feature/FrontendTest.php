<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class FrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_successfully(): void
    {
        Setting::set('site_name', 'الکترومهتاب');
        Setting::set('site_description', 'تجهیزات برق صنعتی');

        $category = Category::factory()->create(['title' => 'گلند کابل', 'slug' => 'گلند-کابل']);
        $childCategory = Category::factory()->create(['title' => 'گلند کابل فلزی', 'slug' => 'گلند-کابل-فلزی', 'parent_id' => $category->id]);
        $brand = Brand::factory()->create(['title' => 'تهران باکس']);
        $product = Product::factory()->create([
            'title' => 'گلند فلزی',
            'slug' => 'گلند-فلزی',
            'brand_id' => $brand->id,
        ]);
        $product->categories()->attach($category);

        $postCategory = PostCategory::factory()->create(['title' => 'وبلاگ', 'slug' => 'وبلاگ']);
        $post = Post::factory()->create([
            'title' => 'راهنمای خرید گلند',
            'slug' => 'راهنمای-خرید-گلند',
            'post_category_id' => $postCategory->id,
        ]);

        Page::factory()->create(['title' => 'خانه', 'slug' => 'home']);
        $menuItem = MenuItem::factory()->create(['title' => 'لینک منوی تست', 'url' => '/'.$category->slug.'/']);
        MenuItem::factory()->create(['parent_id' => $menuItem->id, 'title' => 'زیرمنوی تست', 'url' => '/'.$childCategory->slug.'/']);
        Page::factory()->create(['title' => 'درباره ما', 'slug' => 'درباره-ما']);

        $this->get('/')->assertOk()->assertSee('لینک منوی تست')->assertSee('زیرمنوی تست')->assertSee(content_url($category->slug), false)->assertSee(content_url($childCategory->slug), false)->assertSee('گلند کابل')->assertSee('9305fc9e47bd4aa3bc74614ec80aae7d', false)->assertSee('aria-controls="mobile-menu"', false)->assertSee('<style>', false)->assertDontSee('rel="stylesheet"', false)->assertSee('as="font"', false)->assertDontSee('type="module" src=', false);

        $this->get('/shop/')->assertRedirect('/');
        $this->get('/'.rawurlencode($category->slug).'/')->assertOk()->assertSee('گلند فلزی');
        $this->get('/'.rawurlencode($product->slug).'/')->assertOk()->assertSee('گلند فلزی')->assertSee('تهران باکس')->assertSee(brand_url($brand->slug), false);
        $this->get('/'.rawurlencode('برند').'/'.$brand->slug.'/')->assertOk()->assertSee('گلند فلزی');
        $this->get('/'.rawurlencode($post->slug).'/')->assertOk()->assertSee('راهنمای خرید گلند');
        $this->get('/'.rawurlencode($postCategory->slug).'/')->assertOk()->assertSee('راهنمای خرید گلند');
        $this->get('/'.rawurlencode('درباره-ما').'/')->assertOk()->assertSee('درباره ما');
        $this->get('/search/?q='.rawurlencode('گلند'))->assertOk()->assertSee('گلند فلزی');
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee(url('sitemap-main.xml'), false)
            ->assertSee(url('sitemap-products.xml'), false)
            ->assertSee(url('sitemap-categories.xml'), false)
            ->assertSee(url('sitemap-pages.xml'), false)
            ->assertSee(url('sitemap-posts.xml'), false)
            ->assertSee(url('sitemap-brands.xml'), false);
        $this->get('/sitemap-products.xml')->assertOk()->assertSee(rawurlencode($product->slug), false);
        $this->get('/sitemap-categories.xml')->assertOk()->assertSee(rawurlencode($category->slug), false);
        $this->get('/sitemap-pages.xml')->assertOk()->assertSee(rawurlencode('درباره-ما'), false);
        $this->get('/sitemap-posts.xml')->assertOk()->assertSee(rawurlencode($post->slug), false)->assertSee(rawurlencode($postCategory->slug), false);
        $this->get('/sitemap-brands.xml')->assertOk()->assertSee(brand_url($brand->slug), false);
        $this->get('/sitemap-main.xml')->assertOk()->assertDontSee(brand_url($brand->slug), false)->assertDontSee(rawurlencode($post->slug), false);
        $this->get('/product_brand-sitemap.xml')->assertRedirect('/sitemap-brands.xml');
        $this->get('/post-sitemap.xml')->assertRedirect('/sitemap-posts.xml');
        $this->get('/article-sitemap.xml')->assertRedirect('/sitemap-posts.xml');
        $this->get('/robots.txt')->assertOk();
        $this->get('/not-a-real-page/')->assertNotFound();
    }

    public function test_seo_tags_schema_and_pagination_boundaries(): void
    {
        Setting::set('site_name', 'الکترومهتاب');
        Setting::set('site_description', 'تجهیزات برق صنعتی');

        $category = Category::factory()->create(['title' => 'گلند کابل', 'slug' => 'گلند-کابل']);
        $brand = Brand::factory()->create(['title' => 'تهران باکس', 'slug' => 'تهران-باکس']);
        $product = Product::factory()->create([
            'title' => 'گلند فلزی',
            'slug' => 'گلند-فلزی',
            'brand_id' => $brand->id,
            'body' => '<h2>سوالات متداول</h2><details class="faq-item"><summary>سوال تست؟</summary><p>پاسخ تست.</p></details>',
        ]);
        $product->categories()->attach($category);

        $postCategory = PostCategory::factory()->create(['title' => 'وبلاگ', 'slug' => 'وبلاگ']);
        $post = Post::factory()->create([
            'title' => 'راهنمای خرید گلند',
            'slug' => 'راهنمای-خرید-گلند',
            'post_category_id' => $postCategory->id,
        ]);

        Page::factory()->create(['title' => 'خانه', 'slug' => 'home', 'body' => null]);
        Page::factory()->create(['title' => 'درباره ما', 'slug' => 'درباره-ما']);

        $this->get('/')
            ->assertOk()
            ->assertSee('<h1 class="mb-5 text-2xl font-bold text-slate-900 sm:text-3xl">خرید لوازم برق صنعتی از الکترومهتاب</h1>', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@context":"https://schema.org"', false)
            ->assertDontSee('__contextArgs', false)
            ->assertSee('"@type":"WebPage"', false)
            ->assertSee('"@type":"WebSite"', false)
            ->assertSee('"@type":["Organization","LocalBusiness"]', false)
            ->assertDontSee('"@type":"Product"', false)
            ->assertSee('property="og:image"', false)
            ->assertSee('name="twitter:card"', false);

        $this->get('/'.rawurlencode($product->slug).'/')
            ->assertOk()
            ->assertSee('<title>گلند فلزی | مهتاب الکتریک</title>', false)
            ->assertDontSee('"@type":"Product"', false)
            ->assertSee('"@type":"ImageObject"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('"@type":"Question"', false)
            ->assertSee('"name":"سوال تست؟"', false)
            ->assertSee('"text":"پاسخ تست."', false)
            ->assertSee('property="og:image"', false);

        $this->get('/'.rawurlencode($post->slug).'/')
            ->assertOk()
            ->assertSee('property="og:type" content="article"', false)
            ->assertSee('"@type":["Article","BlogPosting"]', false)
            ->assertSee('"@type":"BreadcrumbList"', false);

        $this->get('/search/?q='.rawurlencode('گلند'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<link rel="canonical" href="'.search_url().'">', false);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /admin')
            ->assertSee('Sitemap: '.url('sitemap.xml'));

        $this->get('/shop/page/999/')->assertRedirect('/');
        $this->get('/shop/page/1/')->assertRedirect('/');
        $this->get('/'.rawurlencode($category->slug).'/page/999/')->assertNotFound();
        $this->get('/'.rawurlencode($category->slug).'/page/1/')->assertRedirect(content_url($category->slug));
        $this->get('/'.rawurlencode($postCategory->slug).'/page/999/')->assertNotFound();
        $this->get('/'.rawurlencode($product->slug).'/page/2/')->assertRedirect(content_url($product->slug));
        $this->get('/'.rawurlencode($post->slug).'/page/2/')->assertRedirect(content_url($post->slug));
        $this->get('/'.rawurlencode('درباره-ما').'/page/2/')->assertRedirect(content_url('درباره-ما'));
        $this->get('/'.rawurlencode('برند').'/'.$brand->slug.'/page/1/')->assertRedirect(brand_url($brand->slug));

        $this->get('/'.rawurlencode('برند').'/'.$brand->slug.'/')
            ->assertOk()
            ->assertSee('"@type":"BreadcrumbList"', false);
    }

    public function test_category_description_is_only_shown_on_first_page(): void
    {
        $category = Category::factory()->create([
            'title' => 'گلند کابل',
            'slug' => 'گلند-کابل',
            'description' => '<p>خلاصه معرفی دسته‌بندی</p>',
            'body' => '<p>متن کامل معرفی دسته‌بندی</p>',
        ]);

        foreach (range(1, 13) as $index) {
            $product = Product::factory()->create([
                'title' => 'محصول '.$index,
                'slug' => 'محصول-'.$index,
            ]);
            $product->categories()->attach($category);
        }

        $this->get('/'.rawurlencode($category->slug).'/')
            ->assertOk()
            ->assertSee('rich-content mt-4 max-w-4xl', false)
            ->assertSee('متن کامل معرفی دسته‌بندی');

        $this->get('/'.rawurlencode($category->slug).'/page/2/')
            ->assertOk()
            ->assertDontSee('rich-content mt-4 max-w-4xl', false)
            ->assertDontSee('category-description is-collapsed', false)
            ->assertDontSee('متن کامل معرفی دسته‌بندی');
    }

    public function test_category_breadcrumb_includes_all_ancestors(): void
    {
        $root = Category::factory()->create(['title' => 'محصولات', 'slug' => 'محصولات']);
        $parent = Category::factory()->create(['title' => 'لوله فلکسیبل برق', 'slug' => 'لوله-فلکسیبل-برق', 'parent_id' => $root->id]);
        $child = Category::factory()->create([
            'title' => 'لوله فلکسیبل روکش دار',
            'slug' => 'لوله-فلکسیبل-روکش-دار',
            'parent_id' => $parent->id,
            'meta_description' => null,
            'description' => null,
            'body' => "<p>\n\n   لوله فلکسیبل روکشدار\n\n   محافظ سیم و کابل است.\n</p>",
        ]);

        $this->get('/'.rawurlencode($child->slug).'/')
            ->assertOk()
            ->assertSee('<meta name="description" content="لوله فلکسیبل روکشدار محافظ سیم و کابل است.">', false)
            ->assertSee('data-collapsible-toggle', false)
            ->assertSee('نمایش بیشتر')
            ->assertSee('محافظ سیم و کابل است.')
            ->assertSeeInOrder([
                '>خانه</a>',
                '>محصولات</a>',
                '>لوله فلکسیبل برق</a>',
                '>لوله فلکسیبل روکش دار</span>',
            ], false);
    }

    public function test_content_cache_is_invalidated_when_content_changes(): void
    {
        Setting::set('site_name', 'نام اول');
        Page::factory()->create(['title' => 'خانه', 'slug' => 'home']);
        $menu = MenuItem::factory()->create(['title' => 'منوی اول', 'url' => '/']);

        $this->get('/')->assertOk()->assertSee('نام اول')->assertSee('منوی اول');

        Setting::set('site_name', 'نام دوم');
        $menu->update(['title' => 'منوی دوم']);

        $this->get('/')->assertOk()->assertSee('نام دوم')->assertSee('منوی دوم');

        $product = Product::factory()->create(['title' => 'محصول کش‌شده', 'slug' => 'محصول-کش-شده']);
        $this->get('/'.rawurlencode($product->slug).'/')->assertOk()->assertSee('محصول کش‌شده');

        $product->update(['title' => 'محصول به‌روزرسانی‌شده']);
        $this->get('/'.rawurlencode($product->slug).'/')->assertOk()->assertSee('محصول به‌روزرسانی‌شده');
    }

    public function test_logged_in_admin_sees_edit_buttons_on_frontend_pages(): void
    {
        $user = User::factory()->create();

        $category = Category::factory()->create(['title' => 'گلند کابل', 'slug' => 'گلند-کابل']);
        $product = Product::factory()->create(['title' => 'محصول تست', 'slug' => 'محصول-تست']);
        $product->categories()->attach($category);
        $home = Page::factory()->create(['title' => 'خانه', 'slug' => 'home']);

        $this->get('/')->assertDontSee('ویرایش صفحه اصلی');

        $this->actingAs($user);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('شما به عنوان مدیر وارد شده‌اید')
            ->assertSee('ویرایش صفحه اصلی')
            ->assertSee(route('filament.admin.resources.pages.edit', ['record' => $home]), false);

        $this->get('/'.rawurlencode($product->slug).'/')
            ->assertOk()
            ->assertSee('ویرایش محصول')
            ->assertSee(route('filament.admin.resources.products.edit', ['record' => $product]), false);

        $this->get('/'.rawurlencode($category->slug).'/')
            ->assertOk()
            ->assertSee('ویرایش دسته‌بندی')
            ->assertSee(route('filament.admin.resources.categories.edit', ['record' => $category]), false);
    }

    public function test_homepage_category_links_and_intro_title_come_from_settings(): void
    {
        $first = Category::factory()->create(['title' => 'دسته اول تست', 'slug' => 'دسته-اول-تست']);
        $second = Category::factory()->create(['title' => 'دسته دوم تست', 'slug' => 'دسته-دوم-تست']);
        Page::factory()->create([
            'title' => 'خانه',
            'slug' => 'home',
            'body' => '<h1>عنوان قدیمی</h1><p>متن معرفی</p>',
        ]);

        Setting::set('home_category_links', json_encode([$second->slug, $first->slug], JSON_UNESCAPED_UNICODE));
        Setting::set('home_intro_title', 'عنوان قابل ویرایش');

        $this->get('/')
            ->assertOk()
            ->assertSee('عنوان قابل ویرایش')
            ->assertDontSee('عنوان قدیمی')
            ->assertSeeInOrder(['دسته دوم تست', 'دسته اول تست']);
    }

    public function test_related_products_use_most_specific_category(): void
    {
        $root = Category::factory()->create(['title' => 'محصولات', 'slug' => 'محصولات']);
        $parent = Category::factory()->create(['title' => 'گلند کابل', 'slug' => 'گلند-کابل', 'parent_id' => $root->id]);
        $leaf = Category::factory()->create(['title' => 'گلند کابل پلاستیکی', 'slug' => 'گلند-کابل-پلاستیکی', 'parent_id' => $parent->id]);
        $other = Category::factory()->create(['title' => 'لوله فلکسیبل', 'slug' => 'لوله-فلکسیبل', 'parent_id' => $root->id]);

        $product = Product::factory()->create(['title' => 'محصول اصلی', 'slug' => 'محصول-اصلی']);
        $product->categories()->attach([$root->id, $parent->id, $leaf->id]);

        $related = Product::factory()->create(['title' => 'محصول مرتبط', 'slug' => 'محصول-مرتبط']);
        $related->categories()->attach([$root->id, $parent->id, $leaf->id]);

        $unrelated = Product::factory()->create(['title' => 'محصول نامرتبط', 'slug' => 'محصول-نامرتبط']);
        $unrelated->categories()->attach([$root->id, $other->id]);

        $this->get('/'.rawurlencode($product->slug).'/')
            ->assertOk()
            ->assertSee('محصول مرتبط')
            ->assertDontSee('محصول نامرتبط');
    }

    public function test_footer_quick_links_come_from_settings(): void
    {
        Setting::set('footer_quick_links', json_encode([
            ['label' => 'لینک تست فوتر', 'url' => '/لینک-تست/'],
        ], JSON_UNESCAPED_UNICODE));

        $this->get('/')
            ->assertOk()
            ->assertSee('لینک تست فوتر')
            ->assertSee('/لینک-تست/', false);
    }

    public function test_legacy_wordpress_urls_redirect_permanently(): void
    {
        $category = Category::factory()->create(['title' => 'بست کمربندی فلزی', 'slug' => 'بست-کمربندی-فلزی']);
        $product = Product::factory()->create(['title' => 'کابلشو مسی', 'slug' => 'کابلشو-مسی']);
        $product->categories()->attach($category);

        $this->get('/2026/09/03/')->assertRedirect('/'.rawurlencode('وبلاگ').'/');
        $this->get('/2026/09/')->assertRedirect('/'.rawurlencode('وبلاگ').'/');
        $this->get('/author/mahtab-admin/')->assertRedirect('/');
        $this->get('/feed/')->assertRedirect('/');
        $this->get('/'.rawurlencode($category->slug).'/feed/')
            ->assertRedirect('/'.rawurlencode($category->slug).'/');
        $this->get('/'.rawurlencode($product->slug).'/?add-to-cart=1277')
            ->assertRedirect('/'.rawurlencode($product->slug).'/');
        $this->get('/'.rawurlencode($product->slug).'?add-to-cart=1277')
            ->assertRedirect('/'.rawurlencode($product->slug).'/');
    }

    public function test_index_php_urls_redirect_to_clean_urls(): void
    {
        $this->get('/index.php')->assertRedirect('/');
        $this->get('/index.php/')->assertRedirect('/');
        $this->get('/index.php/search/?q='.rawurlencode('گلند'))
            ->assertRedirect('/search/?q='.rawurlencode('گلند'));
    }

    public function test_reported_legacy_404_urls_redirect_to_valid_pages(): void
    {
        $this->get('/'.rawurlencode('جبه-تقسیم-ip-دار').'/')
            ->assertRedirect('/'.rawurlencode('جعبه-تقسیم-ip-دار').'/');
        $this->get('/'.rawurlencode('لوله-خرطومی-شیلدددار').'/')
            ->assertRedirect('/'.rawurlencode('لوله-خرطومی-شیلددار').'/');
        $this->get('/cart/')->assertRedirect('/'.rawurlencode('محصولات').'/');
        $this->get('/'.implode('/', array_map('rawurlencode', ['p-c', 'محصولات', 'لوله-فلکسیبل', 'لوله-فلکسیبل-گالوانیزه'])).'/')
            ->assertRedirect('/'.rawurlencode('لوله-فلکسیبل-گالوانیزه').'/');
        $this->get('/'.implode('/', array_map('rawurlencode', ['p-c', 'لوله-خرطومی', 'لوله-پلی-آمید', 'لوله-پلی-آمید-برق'])).'/')
            ->assertRedirect('/'.rawurlencode('لوله-پلی-آمید-برق').'/');
    }

    public function test_urls_without_trailing_slash_redirect_permanently(): void
    {
        $category = Category::factory()->create(['title' => 'گلند کابل', 'slug' => 'گلند-کابل']);
        $product = Product::factory()->create(['title' => 'محصول تست', 'slug' => 'محصول-تست']);
        $product->categories()->attach($category);
        Brand::factory()->create(['title' => 'KSM', 'slug' => 'ksm']);

        $this->get('/shop')->assertRedirect('/');
        $this->get('/shop/')->assertRedirect('/');
        $this->get('/shop/page/2')->assertRedirect('/');
        $this->get('/shop/page/2/')->assertRedirect('/');
        $this->assertFalse(Route::has('catalog.index'));
        $response = $this->get('/'.rawurlencode($product->slug))->assertStatus(301);
        $this->assertSame('/'.rawurlencode($product->slug).'/', $response->headers->get('Location'));
        $response = $this->get('/'.rawurlencode($category->slug))->assertStatus(301);
        $this->assertSame('/'.rawurlencode($category->slug).'/', $response->headers->get('Location'));
        $response = $this->get('/'.rawurlencode('برند').'/ksm')->assertStatus(301);
        $this->assertSame('/'.rawurlencode('برند').'/ksm/', $response->headers->get('Location'));
        $response = $this->get('/search?q='.rawurlencode('گلند'))->assertStatus(301);
        $this->assertSame('/search/?q='.rawurlencode('گلند'), $response->headers->get('Location'));
        $this->get('/sitemap.xml')->assertOk();
        $this->get('/robots.txt')->assertOk();
    }

    public function test_old_urls_redirect_with_301_and_increment_hits(): void
    {
        $redirect = Redirect::create([
            'from_path' => '/شیر-آبگرمکن-دار-برقی',
            'to_path' => '/شیر-آبگرمکن-برقی-فوری',
            'status_code' => 301,
        ]);

        $this->get('/'.rawurlencode('شیر-آبگرمکن-دار-برقی'))
            ->assertRedirect('/'.rawurlencode('شیر-آبگرمکن-برقی-فوری').'/')
            ->assertStatus(301);

        $this->assertSame(1, $redirect->fresh()->hits);
    }
}
