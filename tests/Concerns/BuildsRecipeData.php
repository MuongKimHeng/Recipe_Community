<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\Models\Category;
use Illuminate\Http\UploadedFile;

/**
 * Small helpers shared by the recipe tests, so every test builds its data the same way.
 */
trait BuildsRecipeData
{
    /**
     * A complete, valid form submission. Pass overrides to break or change one part.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function validRecipeData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Test Lemon Pasta',
            'description' => 'A simple pasta with fresh lemon.',
            'servings' => 4,
            'category_id' => Category::factory()->create()->id,
            'tags' => [],
            'ingredients' => [
                ['name' => 'Spaghetti', 'quantity' => '400', 'unit' => 'g'],
                ['name' => 'Lemon', 'quantity' => '1', 'unit' => ''],
            ],
            'steps' => ['Boil the pasta.', 'Add the lemon.'],
        ], $overrides);
    }

    /**
     * A tiny valid PNG upload. It needs no GD extension.
     * $paddingBytes makes the file bigger (used to test the 2 MB limit).
     */
    protected function fakePng(string $name = 'photo.png', int $paddingBytes = 0): UploadedFile
    {
        $png = (string) base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
            true
        );

        return UploadedFile::fake()->createWithContent($name, $png.str_repeat("\0", $paddingBytes));
    }
}
