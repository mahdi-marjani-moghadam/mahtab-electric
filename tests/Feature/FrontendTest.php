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

        $this->get('/')->assertOk()->assertSee('لینک منوی تست')->assertSee('زیرمنوی تست')->assertSee(content_url($category->slug), false)->assertSee(content_url($childCategory->slug), false)->assertSee('گلند کابل')->assertSee('9305fc9e47bd4aa3bc74614ec80aae7d', false)->assertSee('aria-controls="mobile-menu"', false);

        $this->get('/shop/')->assertOk()->assertSee('گلند فلزی');
        $this->get('/'.rawurlencode($category->slug).'/')->assertOk()->assertSee('گلند فلزی');
        $this->get('/'.rawurlencode($product->slug).'/')->assertOk()->assertSee('گلند فلزی')->assertSee('تهران باکس')->assertSee(brand_url($brand->slug), false);
        $this->get('/'.rawurlencode('برند').'/'.$brand->slug.'/')->assertOk()->assertSee('گلند فلزی');
        $this->get('/'.rawurlencode($post->slug).'/')->assertOk()->assertSee('راهنمای خرید گلند');
        $this->get('/'.rawurlencode($postCategory->slug).'/')->assertOk()->assertSee('راهنمای خرید گلند');
        $this->get('/'.rawurlencode('درباره-ما').'/')->assertOk()->assertSee('درباره ما');
        $this->get('/search/?q='.rawurlencode('گلند'))->assertOk()->assertSee('گلند فلزی');
        $this->get('/sitemap.xml')->assertOk()->assertSee(rawurlencode($product->slug), false);
        $this->get('/robots.txt')->assertOk();
        $this->get('/not-a-real-page/')->assertNotFound();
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

    public function test_urls_without_trailing_slash_redirect_permanently(): void
    {
        $category = Category::factory()->create(['title' => 'گلند کابل', 'slug' => 'گلند-کابل']);
        $product = Product::factory()->create(['title' => 'محصول تست', 'slug' => 'محصول-تست']);
        $product->categories()->attach($category);
        Brand::factory()->create(['title' => 'KSM', 'slug' => 'ksm']);

        $response = $this->get('/shop')->assertStatus(301);
        $this->assertSame('/shop/', $response->headers->get('Location'));
        $response = $this->get('/shop/page/2')->assertStatus(301);
        $this->assertSame('/shop/page/2/', $response->headers->get('Location'));
        $response = $this->get('/shop?filter=1')->assertStatus(301);
        $this->assertSame('/shop/?filter=1', $response->headers->get('Location'));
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
