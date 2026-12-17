<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageSettings;
use App\Filament\Resources\MenuItems\Pages\CreateMenuItem;
use App\Filament\Resources\MenuItems\Pages\ListMenuItems;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Redirects\Pages\EditRedirect;
use App\Filament\Resources\Redirects\RedirectResource;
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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_dashboard_and_all_resources(): void
    {
        $user = User::factory()->create();

        $category = Category::factory()->create();
        $menuItem = MenuItem::factory()->create();
        $brand = Brand::factory()->create();
        $product = Product::factory()->create(['brand_id' => $brand->id]);
        $product->categories()->attach($category);
        $postCategory = PostCategory::factory()->create();
        $post = Post::factory()->create(['post_category_id' => $postCategory->id]);
        $page = Page::factory()->create();
        $redirect = Redirect::create(['from_path' => '/old', 'to_path' => '/new', 'status_code' => 301]);

        Setting::set('site_name', 'الکترومهتاب');

        $this->actingAs($user);

        $urls = [
            '/admin',
            '/admin/products',
            '/admin/products/create',
            "/admin/products/{$product->id}/edit",
            '/admin/categories',
            '/admin/categories/create',
            "/admin/categories/{$category->id}/edit",
            '/admin/brands',
            '/admin/brands/create',
            "/admin/brands/{$brand->id}/edit",
            '/admin/posts',
            '/admin/posts/create',
            "/admin/posts/{$post->id}/edit",
            '/admin/post-categories',
            '/admin/post-categories/create',
            "/admin/post-categories/{$postCategory->id}/edit",
            '/admin/pages',
            '/admin/pages/create',
            "/admin/pages/{$page->id}/edit",
            '/admin/redirects',
            '/admin/redirects/create',
            "/admin/redirects/{$redirect->id}/edit",
            '/admin/menu-items',
            '/admin/menu-items/create',
            "/admin/menu-items/{$menuItem->id}/edit",
            '/admin/manage-settings',
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_admin_can_create_and_reorder_menu_items(): void
    {
        $this->actingAs(User::factory()->create());
        MenuItem::factory()->create();

        $this->get('/admin/menu-items')
            ->assertOk()
            ->assertSee('منوها')
            ->assertSee('چیدمان با درگ و دراپ');

        Livewire::test(CreateMenuItem::class)
            ->fillForm([
                'title' => 'آیتم جدید',
                'url' => '/آیتم-جدید/',
                'sort_order' => 1,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $first = MenuItem::query()->where('title', 'آیتم جدید')->firstOrFail();

        $second = MenuItem::factory()->create(['title' => 'آیتم دوم', 'sort_order' => 2]);
        $child = MenuItem::factory()->create(['parent_id' => $first->id, 'title' => 'زیرمنوی آزمایشی', 'sort_order' => 1]);
        $secondChild = MenuItem::factory()->create(['parent_id' => $first->id, 'title' => 'زیرمنوی دوم', 'sort_order' => 2]);

        $this->get('/admin/menu-items')
            ->assertOk()
            ->assertSee('آیتم جدید')
            ->assertSee('آیتم دوم')
            ->assertSee('زیرمنوی آزمایشی')
            ->assertSee('زیرمنوی دوم');

        Livewire::test(ListMenuItems::class)
            ->call('reorderChildren', $first->id, [$secondChild->id, $child->id])
            ->call('reorderParents', [$second->id, $first->id]);

        $this->assertSame(1, $secondChild->fresh()->sort_order);
        $this->assertSame(2, $child->fresh()->sort_order);
        $this->assertSame(1, $second->fresh()->sort_order);
        $this->assertSame(2, $first->fresh()->sort_order);
    }

    public function test_product_create_form_includes_rich_editor_features(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get('/admin/products/create')->assertOk();

        $response->assertSee('rich-editor', false);
    }

    public function test_settings_page_saves_values(): void
    {
        $this->actingAs(User::factory()->create());
        Category::factory()->create(['title' => 'لوله پلی آمید برق', 'slug' => 'لوله-پلی-آمید-برق']);

        Livewire::test(ManageSettings::class)
            ->set('data.site_name', 'نام تست')
            ->set('data.phone', '021-00000000')
            ->set('data.home_intro_title', 'عنوان جدید صفحه اصلی')
            ->set('data.home_category_links', [['slug' => 'لوله-پلی-آمید-برق']])
            ->set('data.footer_quick_links', [['label' => 'لینک تست', 'url' => '/لینک-تست/']])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('نام تست', Setting::get('site_name'));
        $this->assertSame('021-00000000', Setting::get('phone'));
        $this->assertSame('عنوان جدید صفحه اصلی', Setting::get('home_intro_title'));
        $this->assertSame('["لوله-پلی-آمید-برق"]', Setting::get('home_category_links'));
        $this->assertSame('[{"label":"لینک تست","url":"\/لینک-تست\/"}]', Setting::get('footer_quick_links'));
    }

    public function test_new_product_upload_uses_year_month_wp_uploads_path(): void
    {
        Storage::fake('wp_uploads');

        $this->actingAs(User::factory()->create());

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'title' => 'محصول آزمایشی',
                'slug' => 'محصول-آزمایشی',
                'body' => '<p>توضیح آزمایشی</p>',
                'image' => UploadedFile::fake()->image('product.jpg', 100, 100),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::query()->where('slug', 'محصول-آزمایشی')->firstOrFail();

        $this->assertMatchesRegularExpression('#^\d{4}/\d{2}/[A-Z0-9]+\.jpg$#', $product->image);
        Storage::disk('wp_uploads')->assertExists($product->image);
        $this->assertSame('<p>توضیح آزمایشی</p>', $product->body);
    }

    public function test_editing_redirect_returns_to_previous_list_url_with_query(): void
    {
        $this->actingAs(User::factory()->create());

        $redirect = Redirect::create([
            'from_path' => '/old-path',
            'to_path' => '/new-path',
            'status_code' => 301,
        ]);
        $listUrl = RedirectResource::getUrl('index');

        Livewire::withHeaders(['referer' => $listUrl.'?search=old&page=2'])
            ->test(EditRedirect::class, ['record' => $redirect->getRouteKey()])
            ->fillForm([
                'from_path' => '/old-path',
                'to_path' => '/updated-path',
                'status_code' => 301,
                'hits' => 12,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect($listUrl.'?search=old&page=2');

        $this->assertSame('/updated-path', $redirect->fresh()->to_path);
        $this->assertSame(12, $redirect->fresh()->hits);

        Livewire::withHeaders(['referer' => RedirectResource::getUrl('edit', ['record' => $redirect])])
            ->test(EditRedirect::class, ['record' => $redirect->getRouteKey()])
            ->fillForm([
                'from_path' => '/old-path',
                'to_path' => '/updated-path-again',
                'status_code' => 301,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect($listUrl);
    }

    public function test_admin_uploaded_product_image_is_resized(): void
    {
        Storage::fake('wp_uploads');

        $this->actingAs(User::factory()->create());

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'title' => 'محصول با تصویر بزرگ',
                'slug' => 'محصول-با-تصویر-بزرگ',
                'body' => '<p>توضیح آزمایشی</p>',
                'image' => UploadedFile::fake()->image('product.jpg', 1600, 1200),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::query()->where('slug', 'محصول-با-تصویر-بزرگ')->firstOrFail();
        $info = getimagesize(Storage::disk('wp_uploads')->path($product->image));

        $this->assertSame([800, 600], [$info[0], $info[1]]);
    }
}
