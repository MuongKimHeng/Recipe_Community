<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\RecipeStep;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * All write logic for recipes lives here, so controllers stay thin.
 */
final class RecipeService
{
    private const RECIPE_FIELDS = ['category_id', 'title', 'description', 'servings'];

    public function __construct(private readonly RecipeImageService $images)
    {
    }

    /** @param array<string, mixed> $data validated request data */
    public function create(User $author, array $data): Recipe
    {
        $recipe = DB::transaction(function () use ($author, $data): Recipe {
            $recipe = $author->recipes()->create(Arr::only($data, self::RECIPE_FIELDS));
            $this->syncChildren($recipe, $data);

            return $recipe;
        });

        // Files are written after the transaction has committed.
        $this->images->store($recipe, $data['images'] ?? []);

        return $recipe;
    }

    /** @param array<string, mixed> $data validated request data */
    public function update(Recipe $recipe, array $data): Recipe
    {
        DB::transaction(function () use ($recipe, $data): void {
            $recipe->update(Arr::only($data, self::RECIPE_FIELDS));
            $this->syncChildren($recipe, $data);
        });

        $this->images->remove($recipe, array_map('intval', $data['remove_images'] ?? []));
        $this->images->store($recipe, $data['images'] ?? []);

        return $recipe;
    }

    public function delete(Recipe $recipe): void
    {
        // Read the file paths first: the database cascade removes the image rows.
        $paths = $recipe->images()->pluck('path')->all();

        $recipe->delete();

        Storage::disk('public')->delete($paths);
    }

    /**
     * Tags are synced; ingredients and steps are replaced with the submitted rows.
     * position = order in the form (1, 2, 3 ...).
     *
     * @param array<string, mixed> $data
     */
    private function syncChildren(Recipe $recipe, array $data): void
    {
        $recipe->tags()->sync($data['tags'] ?? []);

        Ingredient::query()->where('recipe_id', $recipe->id)->delete();
        $recipe->ingredients()->createMany(
            collect($data['ingredients'])->values()->map(fn (array $row, int $i): array => [
                'name' => $row['name'],
                'quantity' => $row['quantity'],
                'unit' => $row['unit'] ?? null,
                'position' => $i + 1,
            ])->all()
        );

        RecipeStep::query()->where('recipe_id', $recipe->id)->delete();
        $recipe->steps()->createMany(
            collect($data['steps'])->values()->map(fn (string $body, int $i): array => [
                'body' => $body,
                'position' => $i + 1,
            ])->all()
        );
    }
}