<?php

namespace Tests\Feature;

use App\Filament\Resources\Comments\Pages\EditComment;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_comments_display_on_product_and_category_pages(): void
    {
        $category = Category::factory()->create(['title' => 'دسته تست', 'slug' => 'دسته-تست']);
        $product = Product::factory()->create(['title' => 'محصول تست', 'slug' => 'محصول-تست']);
        $product->categories()->attach($category);

        Comment::factory()->for($product, 'commentable')->create([
            'name' => 'کاربر تاییدشده',
            'body' => 'نظر تایید شده محصول',
            'is_approved' => true,
        ]);
        Comment::factory()->for($product, 'commentable')->create([
            'name' => 'کاربر در انتظار',
            'body' => 'نظر در انتظار محصول',
            'is_approved' => false,
        ]);
        Comment::factory()->for($category, 'commentable')->create([
            'name' => 'کاربر دسته',
            'body' => 'نظر تایید شده دسته',
            'is_approved' => true,
        ]);
        Comment::factory()->for($category, 'commentable')->create([
            'name' => 'کاربر دسته در انتظار',
            'body' => 'نظر در انتظار دسته',
            'is_approved' => false,
        ]);

        $this->get('/'.rawurlencode($product->slug).'/')
            ->assertOk()
            ->assertSee('کاربر تاییدشده')
            ->assertSee('نظر تایید شده محصول')
            ->assertDontSee('کاربر در انتظار')
            ->assertDontSee('نظر در انتظار محصول')
            ->assertSee('name="commentable_type" value="product"', false)
            ->assertSee(route('comments.store'), false);

        $this->get('/'.rawurlencode($category->slug).'/')
            ->assertOk()
            ->assertSee('کاربر دسته')
            ->assertSee('نظر تایید شده دسته')
            ->assertDontSee('کاربر دسته در انتظار')
            ->assertDontSee('نظر در انتظار دسته')
            ->assertSee('name="commentable_type" value="category"', false)
            ->assertSee(route('comments.store'), false);
    }

    public function test_category_comment_form_only_shows_on_first_page(): void
    {
        $category = Category::factory()->create(['title' => 'دسته تست', 'slug' => 'دسته-تست']);

        Product::factory()->count(13)->create(['is_published' => true])
            ->each(fn (Product $product) => $product->categories()->attach($category));

        $this->get(content_url($category->slug))
            ->assertOk()
            ->assertSee('id="comments"', false)
            ->assertSee('name="commentable_type" value="category"', false);

        $this->get(content_url($category->slug, 2))
            ->assertOk()
            ->assertDontSee('id="comments"', false)
            ->assertDontSee('name="commentable_type" value="category"', false)
            ->assertDontSee(route('comments.store'), false);
    }

    public function test_comments_can_be_submitted_on_products_and_categories_for_moderation(): void
    {
        $category = Category::factory()->create(['title' => 'دسته تست', 'slug' => 'دسته-تست']);
        $product = Product::factory()->create(['title' => 'محصول تست', 'slug' => 'محصول-تست']);
        $product->categories()->attach($category);

        $this->post(route('comments.store'), [
            'commentable_type' => 'product',
            'commentable_id' => $product->id,
            'name' => 'نام کاربر',
            'email' => 'user@example.com',
            'body' => 'نظر کاربر روی محصول',
        ])
            ->assertRedirect(content_url($product->slug).'#comments')
            ->assertSessionHas('comment_status');

        $this->assertDatabaseHas('comments', [
            'commentable_type' => Product::class,
            'commentable_id' => $product->id,
            'name' => 'نام کاربر',
            'body' => 'نظر کاربر روی محصول',
            'is_approved' => false,
        ]);

        $this->get('/'.rawurlencode($product->slug).'/')
            ->assertOk()
            ->assertSee('نظر شما ثبت شد و پس از تأیید مدیر نمایش داده می‌شود.')
            ->assertDontSee('نظر کاربر روی محصول');

        $this->post(route('comments.store'), [
            'commentable_type' => 'category',
            'commentable_id' => $category->id,
            'name' => 'نام کاربر دسته',
            'body' => 'نظر کاربر روی دسته',
        ])
            ->assertRedirect(content_url($category->slug).'#comments');

        $this->assertDatabaseHas('comments', [
            'commentable_type' => Category::class,
            'commentable_id' => $category->id,
            'body' => 'نظر کاربر روی دسته',
            'is_approved' => false,
        ]);
    }

    public function test_comment_submission_validates_input_and_public_targets(): void
    {
        $product = Product::factory()->create();
        $hiddenProduct = Product::factory()->create(['is_published' => false]);

        $this->post(route('comments.store'), [
            'commentable_type' => 'product',
            'commentable_id' => $product->id,
            'name' => '',
            'email' => 'not-an-email',
            'body' => '',
        ])->assertSessionHasErrors(['name', 'email', 'body']);

        $this->post(route('comments.store'), [
            'commentable_type' => 'page',
            'commentable_id' => $product->id,
            'name' => 'کاربر',
            'body' => 'متن نظر',
        ])->assertSessionHasErrors(['commentable_type']);

        $this->post(route('comments.store'), [
            'commentable_type' => 'product',
            'commentable_id' => $hiddenProduct->id,
            'name' => 'کاربر',
            'body' => 'متن نظر',
        ])->assertNotFound();
    }

    public function test_admin_can_moderate_comments(): void
    {
        $product = Product::factory()->create();
        $comment = Comment::factory()->for($product, 'commentable')->create([
            'name' => 'کاربر منتظر',
            'body' => 'نظر در انتظار تأیید',
            'is_approved' => false,
        ]);

        $this->actingAs(User::factory()->create());

        $this->get('/admin/comments')
            ->assertOk()
            ->assertSee('کاربر منتظر')
            ->assertSee('نظر در انتظار تأیید');

        $this->get("/admin/comments/{$comment->id}/edit")->assertOk();

        Livewire::test(EditComment::class, ['record' => $comment->getRouteKey()])
            ->fillForm([
                'name' => $comment->name,
                'email' => $comment->email,
                'body' => $comment->body,
                'is_approved' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($comment->fresh()->is_approved);
    }
}
