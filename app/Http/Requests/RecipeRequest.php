<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Recipe;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validation for creating AND updating a recipe, so the rules exist only once.
 */
class RecipeRequest extends FormRequest
{
    /** Maximum number of images a single recipe may have in total. */
    public const MAX_IMAGES = 10;

    /**
     * Authorization is done by the route middleware ("auth" and "can:update,recipe"),
     * which runs before this request is even built.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** Drop completely empty ingredient/step rows so unused form rows do not cause errors. */
    protected function prepareForValidation(): void
    {
        $ingredients = $this->input('ingredients');
        $steps = $this->input('steps');

        $this->merge([
            'ingredients' => is_array($ingredients) ? $this->withoutBlankIngredientRows($ingredients) : $ingredients,
            'steps' => is_array($steps) ? $this->withoutBlankSteps($steps) : $steps,
        ]);
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'servings' => ['required', 'integer', 'min:1', 'max:100'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],

            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', 'distinct', 'exists:tags,id'],

            'ingredients' => ['required', 'array', 'min:1', 'max:50'],
            'ingredients.*.name' => ['required', 'string', 'max:120'],
            'ingredients.*.quantity' => ['required', 'string', 'max:50'],
            'ingredients.*.unit' => ['nullable', 'string', 'max:30'],

            'steps' => ['required', 'array', 'min:1', 'max:50'],
            'steps.*' => ['required', 'string', 'max:2000'],

            // New uploads: every file must be a real image of an allowed type, max 2 MB (2048 KB).
            'images' => ['nullable', 'array', 'max:'.self::MAX_IMAGES],
            'images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            // Ids of existing images to delete (edit form only).
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'category_id' => 'category',
            'tags.*' => 'tag',
            'ingredients' => 'ingredient list',
            'ingredients.*.name' => 'ingredient name',
            'ingredients.*.quantity' => 'ingredient quantity',
            'ingredients.*.unit' => 'ingredient unit',
            'steps' => 'preparation steps',
            'steps.*' => 'step',
            'images' => 'images',
            'images.*' => 'image',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'images.*.image' => 'Each uploaded file must be an image.',
            'images.*.mimes' => 'Images must be JPG, PNG or WebP files.',
            'images.*.max' => 'Each image must be 2 MB or smaller.',
            'images.*.uploaded' => 'An image could not be uploaded. It may be larger than the server allows.',
        ];
    }

    /**
     * Extra rule that needs the database: existing images - removed images + new images
     * must not exceed MAX_IMAGES.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $recipe = $this->route('recipe');
            $existing = 0;
            $removed = 0;

            if ($recipe instanceof Recipe) {
                $existing = $recipe->images()->count();
                $removed = $recipe->images()->whereIn('id', $this->removeImageIds())->count();
            }

            $files = $this->file('images');
            $new = is_array($files) ? count($files) : 0;

            if ($existing - $removed + $new > self::MAX_IMAGES) {
                $validator->errors()->add('images', 'A recipe can have at most '.self::MAX_IMAGES.' images.');
            }
        });
    }

    /** @return array<int, int> */
    private function removeImageIds(): array
    {
        $ids = $this->input('remove_images');

        if (! is_array($ids)) {
            return [];
        }

        return array_values(array_map(
            fn (mixed $id): int => (int) $id,
            array_filter($ids, fn (mixed $id): bool => is_scalar($id))
        ));
    }

    /**
     * @param  array<int|string, mixed>  $rows
     * @return array<int, mixed>
     */
    private function withoutBlankIngredientRows(array $rows): array
    {
        $kept = array_filter($rows, function (mixed $row): bool {
            if (! is_array($row)) {
                return true; // not a proper row: keep it so validation rejects it
            }

            return ! $this->isBlank($row['name'] ?? null)
                || ! $this->isBlank($row['quantity'] ?? null)
                || ! $this->isBlank($row['unit'] ?? null);
        });

        return array_values($kept);
    }

    /**
     * @param  array<int|string, mixed>  $steps
     * @return array<int, mixed>
     */
    private function withoutBlankSteps(array $steps): array
    {
        return array_values(array_filter($steps, fn (mixed $step): bool => ! $this->isBlank($step)));
    }

    private function isBlank(mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }
}