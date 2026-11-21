<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Recipe;
use App\Models\RecipeImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecipeImage>
 */
class RecipeImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'recipe_id' => Recipe::factory(),
            'path' => 'recipes/'.fake()->uuid().'.jpg',   // file need not exist; tests use Storage::fake()
            'position' => 1,
        ];
    }
}