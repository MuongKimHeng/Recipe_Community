<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\RatingRequest;
use App\Models\Rating;
use App\Models\Recipe;
use Illuminate\Http\JsonResponse;

class RatingController extends Controller
{
    /**
     * Saves (or changes) the logged-in user's rating and returns the new
     * average and count, so the page can update without a reload.
     */
    public function store(RatingRequest $request, Recipe $recipe): JsonResponse
    {
        // unique(user_id, recipe_id): one row per user and recipe.
        // updateOrCreate changes the score if the row exists, otherwise inserts it.
        $rating = Rating::query()->updateOrCreate(
            ['user_id' => $request->user()->id, 'recipe_id' => $recipe->id],
            ['score' => $request->integer('score')],
        );

        return response()->json([
            'message' => $rating->wasRecentlyCreated ? 'Thanks for rating!' : 'Your rating was updated.',
            'score' => $rating->score,
            'average' => round((float) $recipe->ratings()->avg('score'), 1),
            'count' => $recipe->ratings()->count(),
        ]);
    }
}