<?php

namespace Tests\Feature;

use App\Filament\Widgets\TopViewedPages;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\PageView;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ViewsTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_increment_views_and_daily_totals(): void
    {
        $home = Page::factory()->create(['title' => 'خانه', 'slug' => 'home']);
        $page = Page::factory()->create(['title' => 'درباره ما', 'slug' => 'درباره-ما']);
        $category = Category::factory()->create(['title' => 'دسته تست', 'slug' => 'دسته-تست']);
        $product = Product::factory()->create(['title' => 'محصول تست', 'slug' => 'محصول-تست']);
        $product->categories()->attach($category);
        $postCategory = PostCategory::factory()->create(['title' => 'وبلاگ', 'slug' => 'وبلاگ']);
        $post = Post::factory()->create([
            'title' => 'نوشته تست',
            'slug' => 'نوشته-تست',
            'post_category_id' => $postCategory->id,
        ]);
        $brand = Brand::factory()->create(['title' => 'برند تست', 'slug' => 'برند-تست']);

        $this->get('/')->assertOk();
        $this->get(content_url($page->slug))->assertOk();
        $this->get(content_url($category->slug))->assertOk();
        $this->get(content_url($product->slug))->assertOk();
        $this->get(content_url($post->slug))->assertOk();
        $this->get(content_url($postCategory->slug))->assertOk();
        $this->get(brand_url($brand->slug))->assertOk();

        $this->assertSame(1, $home->fresh()->views);
        $this->assertSame(1, $page->fresh()->views);
        $this->assertSame(1, $category->fresh()->views);
        $this->assertSame(1, $product->fresh()->views);
        $this->assertSame(1, $post->fresh()->views);
        $this->assertSame(1, $postCategory->fresh()->views);
        $this->assertSame(1, $brand->fresh()->views);

        $this->assertDatabaseHas('page_views', [
            'viewable_type' => $product->getMorphClass(),
            'viewable_id' => $product->id,
            'viewed_on' => now()->toDateString(),
            'views' => 1,
        ]);

        $this->get(content_url($product->slug))->assertOk();

        $this->assertSame(2, $product->fresh()->views);
        $this->assertDatabaseHas('page_views', [
            'viewable_type' => $product->getMorphClass(),
            'viewable_id' => $product->id,
            'viewed_on' => now()->toDateString(),
            'views' => 2,
        ]);
    }

    public function test_category_second_page_does_not_increment_views(): void
    {
        $category = Category::factory()->create(['title' => 'دسته تست', 'slug' => 'دسته-تست']);

        Product::factory()->count(13)->create(['is_published' => true])
            ->each(fn (Product $product) => $product->categories()->attach($category));

        $this->get(content_url($category->slug))->assertOk();
        $this->assertSame(1, $category->fresh()->views);

        $this->get(content_url($category->slug, 2))->assertOk();
        $this->assertSame(1, $category->fresh()->views);
    }

    public function test_top_viewed_pages_widget_lists_this_months_top_pages(): void
    {
        $product = Product::factory()->create(['title' => 'محصول پربازدید', 'slug' => 'محصول-پربازدید']);
        $category = Category::factory()->create(['title' => 'دسته کم‌بازدید', 'slug' => 'دسته-کم‌بازدید']);

        PageView::create([
            'viewable_type' => $product->getMorphClass(),
            'viewable_id' => $product->id,
            'viewed_on' => now()->toDateString(),
            'views' => 12,
        ]);
        PageView::create([
            'viewable_type' => $category->getMorphClass(),
            'viewable_id' => $category->id,
            'viewed_on' => now()->subDay()->toDateString(),
            'views' => 8,
        ]);
        PageView::create([
            'viewable_type' => $category->getMorphClass(),
            'viewable_id' => $category->id,
            'viewed_on' => now()->subMonthNoOverflow()->toDateString(),
            'views' => 100,
        ]);

        $top = PageView::topThisMonth();

        $this->assertCount(2, $top);
        $this->assertSame('محصول پربازدید', $top[0]->viewable->title);
        $this->assertSame(12, (int) $top[0]->total_views);
        $this->assertSame('دسته کم‌بازدید', $top[1]->viewable->title);
        $this->assertSame(8, (int) $top[1]->total_views);

        $this->actingAs(User::factory()->create());

        Livewire::test(TopViewedPages::class)
            ->assertSee('۱۰ صفحه پربازدید این ماه')
            ->assertSee('محصول پربازدید')
            ->assertSee('دسته کم‌بازدید');
    }
}
