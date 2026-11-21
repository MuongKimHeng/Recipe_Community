<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Ingredient;
use App\Models\Recipe;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ingredient>
 */
class IngredientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'recipe_id' => Recipe::factory(),
            'name' => fake()->word(),
            'quantity' => (string) fake()->numberBetween(1, 500),
            'unit' => fake()->randomElement(['g', 'ml', 'tbsp', 'tsp', 'cup', 'pcs']),
            'position' => 1,
        ];
    }
}