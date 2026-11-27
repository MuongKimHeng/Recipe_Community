<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Recipe;
use App\Models\RecipeImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Everything that touches image files lives here: saving uploads and deleting files.
 */
final class RecipeImageService
{
    private const DISK = 'public';
    private const DIRECTORY = 'recipes';

    /**
     * Saves each uploaded file and adds a recipe_images row for it.
     *
     * @param array<int, UploadedFile> $files already validated by RecipeRequest
     */
    public function store(Recipe $recipe, array $files): void
    {
        $position = (int) RecipeImage::query()->where('recipe_id', $recipe->id)->max('position');

        foreach ($files as $file) {
            // store() picks a random hashed file name; the user's original name is never used.
            $path = $file->store(self::DIRECTORY, self::DISK);

            if ($path === false) {
                continue;
            }

            $position++;
            $recipe->images()->create(['path' => $path, 'position' => $position]);
        }
    }

    /**
     * Deletes the chosen images (database rows and files on disk).
     * Only images that belong to THIS recipe are touched; other ids are ignored.
     *
     * @param array<int, int> $imageIds
     */
    public function remove(Recipe $recipe, array $imageIds): void
    {
        if ($imageIds === []) {
            return;
        }

        $images = RecipeImage::query()
            ->where('recipe_id', $recipe->id)
            ->whereIn('id', $imageIds)
            ->get(['id', 'path']);

        if ($images->isEmpty()) {
            return;
        }

        RecipeImage::query()->whereIn('id', $images->pluck('id')->all())->delete();

        Storage::disk(self::DISK)->delete($images->pluck('path')->all());
    }
}