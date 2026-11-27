<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    /** "My favorites" page. */
    public function index(Request $request): View
    {
        $userId = $request->user()->id;

        $recipes = Recipe::query()
            ->forCards()
            ->whereHas('favoritedBy', fn (Builder $query) => $query->where('users.id', $userId))
            ->latest()
            ->latest('id')
            ->paginate(12);

        return view('favorites.index', ['recipes' => $recipes]);
    }

    /** AJAX: adds the recipe to the user's favorites, or removes it if it is already there. */
    public function toggle(Request $request, Recipe $recipe): JsonResponse
    {
        // toggle() returns ['attached' => [ids], 'detached' => [ids]].
        $changes = $request->user()->favoriteRecipes()->toggle($recipe->id);
        $favorited = $changes['attached'] !== [];

        return response()->json([
            'favorited' => $favorited,
            'count' => $recipe->favoritedBy()->count(),
            'message' => $favorited ? 'Added to your favorites.' : 'Removed from your favorites.',
        ]);
    }
}