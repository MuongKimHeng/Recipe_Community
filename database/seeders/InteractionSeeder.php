<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Rating;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Database\Seeder;

class InteractionSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::query()->get();
        $recipes = Recipe::query()->get();

        foreach ($recipes as $recipe) {
            // 3-7 different users (never the author) rate each recipe once.
            $raters = $users->where('id', '!=', $recipe->user_id)->random(random_int(3, 7));
            foreach ($raters as $rater) {
                Rating::factory()->create([
                    'user_id' => $rater->id,
                    'recipe_id' => $recipe->id,
                ]);
            }

            // 1-3 comments from random users.
            $commenters = $users->random(random_int(1, 3));
            foreach ($commenters as $commenter) {
                Comment::factory()->create([
                    'user_id' => $commenter->id,
                    'recipe_id' => $recipe->id,
                ]);
            }
        }

        // Every user favorites 3-6 recipes; syncWithoutDetaching never creates duplicates.
        foreach ($users as $user) {
            $ids = $recipes->pluck('id')->random(random_int(3, 6))->all();
            $user->favoriteRecipes()->syncWithoutDetaching($ids);
        }
    }
}