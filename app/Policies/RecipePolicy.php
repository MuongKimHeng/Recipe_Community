<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Recipe;
use App\Models\User;

class RecipePolicy
{
    /**
     * Runs before every other check: admins may do anything.
     * Returning null means "no opinion, continue with the normal method".
     */
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function create(User $user): bool
    {
        return true; // any logged-in user may create recipes
    }

    public function update(User $user, Recipe $recipe): bool
    {
        return (int) $user->id === (int) $recipe->user_id;
    }

    public function delete(User $user, Recipe $recipe): bool
    {
        return (int) $user->id === (int) $recipe->user_id;
    }

    /** Authors may not rate their own recipe (it would inflate their average). */
    public function rate(User $user, Recipe $recipe): bool
    {
        return (int) $user->id !== (int) $recipe->user_id;
    }
}