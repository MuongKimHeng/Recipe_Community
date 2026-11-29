<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Recipe;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\Support\PlaceholderImageGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

            foreach ($this->imagePaths($data, $index) as $i => $path) {
                $recipe->images()->create(['path' => $path, 'position' => $i + 1]);
            }
        }
    }

    /**
     * Real photos listed under 'images' are copied to the public disk (a new copy per
     * recipe, so deleting one recipe never breaks another). Missing or unlisted
     * images fall back to a generated placeholder.
     *
     * @param  array<string, mixed>  $data
     * @return list<string> paths relative to the public disk
     */
    private function imagePaths(array $data, int $index): array
    {
        $paths = [];

        foreach ($data['images'] ?? [] as $file) {
            $source = database_path('seeders/images/'.$file);

            if (! is_file($source)) {
                continue;
            }

            $extension = Str::lower(pathinfo($file, PATHINFO_EXTENSION));
            $path = 'seed/'.Str::uuid()->toString().'.'.$extension;
            Storage::disk('public')->put($path, (string) file_get_contents($source));
            $paths[] = $path;
        }

        if ($paths === []) {
            $count = random_int(1, 3);
            for ($i = 0; $i < $count; $i++) {
                $paths[] = PlaceholderImageGenerator::make($data['title'], $index + $i);
            }
        }

        return $paths;
    }
}