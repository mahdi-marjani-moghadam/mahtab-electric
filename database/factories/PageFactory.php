<?php

namespace Database\Factories;

use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    protected $model = Page::class;

    public function definition(): array
    {
        return [
            'title' => 'صفحه '.fake()->unique()->numberBetween(1, 99999),
            'slug' => 'page-'.fake()->unique()->numberBetween(1, 99999),
            'body' => '<h1>عنوان</h1><p>متن آزمایشی صفحه</p>',
            'is_published' => true,
        ];
    }
}
