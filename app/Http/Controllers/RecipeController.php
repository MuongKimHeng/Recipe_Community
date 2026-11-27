<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\RecipeFilterRequest;
use App\Http\Requests\RecipeRequest;
use App\Models\Category;
use App\Models\Recipe;
use App\Models\Tag;
use App\Services\RecipeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecipeController extends Controller
{
    public function index(RecipeFilterRequest $request): View
    {
        $filters = $request->filters();

        $recipes = Recipe::query()
            ->forCards()
            ->filter($filters)
            ->latest()
            ->latest('id')
            ->paginate(12)
            ->withQueryString(); // page links keep ?q=...&category=...

        return view('recipes.index', [
            'recipes' => $recipes,
            'filters' => $filters,
            'selectedTags' => array_map('intval', $filters['tags'] ?? []),
            'hasFilters' => array_filter($filters, fn (mixed $value): bool => filled($value)) !== [],
        ] + $this->formOptions());
    }

    public function show(Request $request, Recipe $recipe): View
    {
        $recipe->load([
            'user',
            'category',
            'tags',
            'ingredients',
            'steps',
            'images',
            'comments' => fn ($query) => $query->with('user')->latest(),
        ])->loadCount(['ratings', 'favoritedBy'])->loadAvg('ratings', 'score');

        // The show page is public, so the user may be a guest (null).
        $user = $request->user();

        return view('recipes.show', [
            'recipe' => $recipe,
            'userScore' => $user
                ? $recipe->ratings()->where('user_id', $user->id)->value('score')
                : null,
            'isFavorite' => $user
                ? $user->favoriteRecipes()->where('recipes.id', $recipe->id)->exists()
                : false,
        ]);
    }

    public function create(): View
    {
        return view('recipes.create', $this->formOptions());
    }

    public function store(RecipeRequest $request, RecipeService $recipes): RedirectResponse
    {
        $recipe = $recipes->create($request->user(), $request->validated());

        return redirect()->route('recipes.show', $recipe)->with('success', 'Recipe created.');
    }

    public function edit(Recipe $recipe): View
    {
        $recipe->load(['ingredients', 'steps', 'tags', 'images']);

        return view('recipes.edit', ['recipe' => $recipe] + $this->formOptions());
    }

    public function update(RecipeRequest $request, Recipe $recipe, RecipeService $recipes): RedirectResponse
    {
        $recipes->update($recipe, $request->validated());

        return redirect()->route('recipes.show', $recipe)->with('success', 'Recipe updated.');
    }

    public function destroy(Recipe $recipe, RecipeService $recipes): RedirectResponse
    {
        $recipes->delete($recipe);

        return redirect()->route('recipes.index')->with('success', 'Recipe deleted.');
    }

    /** @return array{categories: \Illuminate\Support\Collection<int, Category>, tags: \Illuminate\Support\Collection<int, Tag>} */
    private function formOptions(): array
    {
        return [
            'categories' => Category::query()->orderBy('name')->get(),
            'tags' => Tag::query()->orderBy('name')->get(),
        ];
    }
}