<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\Setting;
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
        Page::factory()->create(['title' => 'درباره ما', 'slug' => 'درباره-ما']);

        $this->get('/')->assertOk()->assertSee('گلند کابل');

        $this->get('/shop')->assertOk()->assertSee('گلند فلزی');
        $this->get('/'.rawurlencode($category->slug))->assertOk()->assertSee('گلند فلزی');
        $this->get('/'.rawurlencode($product->slug))->assertOk()->assertSee('گلند فلزی')->assertSee('تهران باکس');
        $this->get('/'.rawurlencode($post->slug))->assertOk()->assertSee('راهنمای خرید گلند');
        $this->get('/'.rawurlencode($postCategory->slug))->assertOk()->assertSee('راهنمای خرید گلند');
        $this->get('/'.rawurlencode('درباره-ما'))->assertOk()->assertSee('درباره ما');
        $this->get('/search?q='.rawurlencode('گلند'))->assertOk()->assertSee('گلند فلزی');
        $this->get('/sitemap.xml')->assertOk()->assertSee(rawurlencode($product->slug), false);
        $this->get('/robots.txt')->assertOk();
        $this->get('/not-a-real-page')->assertNotFound();
    }

    public function test_old_urls_redirect_with_301_and_increment_hits(): void
    {
        $redirect = Redirect::create([
            'from_path' => '/شیر-آبگرمکن-دار-برقی',
            'to_path' => '/شیر-آبگرمکن-برقی-فوری',
            'status_code' => 301,
        ]);

        $this->get('/'.rawurlencode('شیر-آبگرمکن-دار-برقی'))
            ->assertRedirect('/'.rawurlencode('شیر-آبگرمکن-برقی-فوری'))
            ->assertStatus(301);

        $this->assertSame(1, $redirect->fresh()->hits);
    }
}
