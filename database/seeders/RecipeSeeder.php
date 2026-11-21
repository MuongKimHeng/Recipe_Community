<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Recipe;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\Support\PlaceholderImageGenerator;
use Illuminate\Database\Seeder;

class RecipeSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::query()->get();
        $demoUser = $users->firstWhere('email', 'user@example.com');
        $categories = Category::query()->pluck('id', 'name');
        $tags = Tag::query()->pluck('id', 'name');

        /** @var list<array<string, mixed>> $catalog */
        $catalog = require database_path('seeders/data/recipes.php');

        foreach ($catalog as $index => $data) {
            // The first 5 recipes belong to the demo user so ownership rules are easy to demo.
            $owner = $index < 5 ? $demoUser : $users->random();

            $recipe = Recipe::factory()->create([
                'user_id' => $owner->id,
                'category_id' => $categories[$data['category']],
                'title' => $data['title'],
                'description' => $data['description'],
                'servings' => $data['servings'],
            ]);

            $recipe->tags()->attach(
                collect($data['tags'])->map(fn (string $name): int => $tags[$name])->all()
            );

            $recipe->ingredients()->createMany(
                collect($data['ingredients'])->map(fn (array $row, int $i): array => [
                    'quantity' => $row[0],
                    'unit' => $row[1],
                    'name' => $row[2],
                    'position' => $i + 1,
                ])->all()
            );

            $recipe->steps()->createMany(
                collect($data['steps'])->map(fn (string $body, int $i): array => [
                    'body' => $body,
                    'position' => $i + 1,
                ])->all()
            );

            $imageCount = random_int(1, 3);
            for ($i = 0; $i < $imageCount; $i++) {
                $recipe->images()->create([
                    'path' => PlaceholderImageGenerator::make($data['title'], $index + $i),
                    'position' => $i + 1,
                ]);
            }
        }
    }
}