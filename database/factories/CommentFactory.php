<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Comment;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comment>
 */
class CommentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'recipe_id' => Recipe::factory(),
            'body' => fake()->randomElement([
                'Made this last night and everyone loved it!',
                'Easy to follow and delicious. I will cook it again.',
                'I added a little extra seasoning and it was perfect.',
                'Great for a weeknight dinner. Thanks for sharing!',
                'The kids asked for seconds. Definitely a keeper.',
                'Turned out well, though I needed a few more minutes in the oven.',
                'Simple ingredients and a great result.',
                'Perfect recipe for beginners.',
            ]),
        ];
    }
}