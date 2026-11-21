<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Category;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Recipe>
 */
class RecipeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => Str::title(fake()->words(3, true)),
            'description' => fake()->paragraph(),
            'servings' => fake()->numberBetween(1, 8),
        ];
    }
}