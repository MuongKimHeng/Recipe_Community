<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Rating;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rating>
 */
class RatingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'recipe_id' => Recipe::factory(),
            // Weighted towards good scores, like real recipe sites.
            'score' => fake()->randomElement([2, 3, 4, 4, 5, 5, 5]),
        ];
    }
}