<?php

namespace Database\Factories;

use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuItem>
 */
class MenuItemFactory extends Factory
{
    protected $model = MenuItem::class;

    public function definition(): array
    {
        return [
            'parent_id' => null,
            'title' => fake()->unique()->word(),
            'url' => '/'.fake()->unique()->slug().'/',
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
