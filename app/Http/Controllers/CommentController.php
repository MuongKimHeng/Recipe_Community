<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CommentRequest;
use App\Models\Comment;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CommentController extends Controller
{
    public function store(CommentRequest $request, Recipe $recipe): RedirectResponse
    {
        $recipe->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        return $this->backToRecipe($recipe->id)->with('success', 'Comment added.');
    }

    public function edit(Comment $comment): View
    {
        return view('comments.edit', ['comment' => $comment->load('recipe')]);
    }

    public function update(CommentRequest $request, Comment $comment): RedirectResponse
    {
        $comment->update(['body' => $request->validated('body')]);

        return $this->backToRecipe($comment->recipe_id)->with('success', 'Comment updated.');
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        $recipeId = $comment->recipe_id;
        $comment->delete();

        return $this->backToRecipe($recipeId)->with('success', 'Comment deleted.');
    }

    private function backToRecipe(int $recipeId): RedirectResponse
    {
        return redirect()->to(route('recipes.show', $recipeId).'#comments');
    }
}