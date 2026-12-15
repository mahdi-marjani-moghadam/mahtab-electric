<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'title' => 'محصول '.fake()->unique()->numberBetween(1, 99999),
            'slug' => 'product-'.fake()->unique()->numberBetween(1, 99999),
            'excerpt' => '<p>مشخصات آزمایشی</p>',
            'body' => '<p>توضیحات آزمایشی محصول</p>',
            'is_published' => true,
            'published_at' => now(),
        ];
    }
}
