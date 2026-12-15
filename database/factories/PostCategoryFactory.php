<?php

namespace Database\Factories;

use App\Models\PostCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PostCategory>
 */
class PostCategoryFactory extends Factory
{
    protected $model = PostCategory::class;

    public function definition(): array
    {
        return [
            'title' => 'وبلاگ',
            'slug' => 'blog-'.fake()->unique()->numberBetween(1, 99999),
        ];
    }
}
