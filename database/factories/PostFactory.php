<?php

namespace Database\Factories;

use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    protected $model = Post::class;

    public function definition(): array
    {
        return [
            'title' => 'مقاله '.fake()->unique()->numberBetween(1, 99999),
            'slug' => 'post-'.fake()->unique()->numberBetween(1, 99999),
            'excerpt' => fake()->sentence(),
            'body' => '<p>متن آزمایشی مقاله</p>',
            'is_published' => true,
            'published_at' => now(),
        ];
    }
}
