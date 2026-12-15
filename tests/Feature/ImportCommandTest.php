<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Redirect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_wordpress_dump_imports_clean_data(): void
    {
        $this->artisan('wp:import')->assertSuccessful();

        $this->assertSame(244, Product::count());
        $this->assertSame(40, Category::count());
        $this->assertSame(22, Post::count());
        $this->assertSame(3, Page::count());
        $this->assertSame(11, MenuItem::query()->whereNull('parent_id')->count());
        $this->assertSame(34, MenuItem::count());

        $product = Product::query()->where('wp_id', 555)->firstOrFail();
        $this->assertSame('شیر-آبگرمکن-برقی-فوری', $product->slug);
        $this->assertSame('2025/02/شیر-آبگرمکن-برقی-1024x1024-1.webp', $product->image);
        $this->assertStringContainsString('/wp-content/uploads/', (string) $product->body);

        $category = Category::query()->where('slug', 'لوله-پلی-آمید-برق')->firstOrFail();
        $this->assertNull($category->description);
        $this->assertStringContainsString('لوله پلی آمید برق', (string) $category->body);

        $this->assertNotNull(Redirect::query()->where('from_path', '/شیر-آبگرمکن-برقی-فوری-چیست-و-چه-کاربردی')->first());

        $page = Page::query()->where('wp_id', 65)->firstOrFail();
        $this->assertSame('home', $page->slug);
        $this->assertStringNotContainsString('elementor', strtolower((string) $page->body));
        $this->assertStringContainsString('خرید لوازم برق صنعتی از الکترومهتاب', (string) $page->body);

        $this->get('/'.rawurlencode('شیر-آبگرمکن-برقی-فوری-چیست-و-چه-کاربردی'))
            ->assertStatus(301)
            ->assertRedirect('/'.rawurlencode('شیر-آبگرمکن-برقی-فوری').'/');

        $this->get('/'.rawurlencode('شیر-آبگرمکن-برقی-فوری').'/')
            ->assertOk()
            ->assertSee('شیر آبگرمکن برقی فوری')
            ->assertSee('شیر-آبگرمگن-برقی-فوری', false)
            ->assertSee('data-gallery-thumb', false);
        $this->get('/')->assertOk()->assertSee('href="'.content_url('شیر-آبگرمکن-برقی-فوری').'"', false);

        $this->get('/'.rawurlencode('خانه').'/')->assertRedirect('/');
        $this->get('/'.rawurlencode('لوله-برق-پلی-امید-سایز-13-5').'/')
            ->assertRedirect('/'.rawurlencode('لوله-پلی-آمید-برق').'/');
        $this->get('/'.rawurlencode('راهنمای-جامع-خرید-کابلشو-از-انتخاب-تا-ن').'/')
            ->assertRedirect('/'.rawurlencode('راهنمای-جامع-خرید-کابلشو').'/');
        $this->get('/product-tag/'.rawurlencode('شیرآبگرمکن-دار').'/')
            ->assertRedirect('/'.rawurlencode('شیر-آبگرمکن-برقی-فوری').'/');
        $this->get('/'.rawurlencode('برند').'/ksm/')->assertOk()->assertSee('KSM');
        $this->get('/'.rawurlencode('وبلاگ').'/page/2/')->assertOk();
        $this->get('/shop/page/2/')->assertRedirect('/');
        $this->get('/page/2/')->assertRedirect('/');
        $this->get('/feed/')->assertRedirect('/');
        $this->get('/sitemap_index.xml')->assertRedirect('/sitemap.xml');
    }
}
