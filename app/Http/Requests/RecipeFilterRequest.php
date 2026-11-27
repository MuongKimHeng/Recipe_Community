<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the search query string (?q=...&category=...&tags[]=...&ingredient=...).
 */
class RecipeFilterRequest extends FormRequest
{
    /**
     * On invalid input go to the clean index page, NOT "back": a bad link that
     * points to itself would otherwise redirect in a loop.
     */
    protected $redirectRoute = 'recipes.index';

    public function authorize(): bool
    {
        return true; // searching is public
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'ingredient' => ['nullable', 'string', 'max:100'],
            'tags' => ['nullable', 'array', 'max:10'],
            'tags.*' => ['integer', 'exists:tags,id'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'q' => 'keyword',
            'tags.*' => 'tag',
        ];
    }

    /** @return array<string, mixed> */
    public function filters(): array
    {
        return $this->validated();
    }
}