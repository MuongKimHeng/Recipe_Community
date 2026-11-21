<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Comment;
use App\Models\Recipe;
use App\Policies\CommentPolicy;
use App\Policies\RecipePolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::policy(Recipe::class, RecipePolicy::class);
        Gate::policy(Comment::class, CommentPolicy::class);
    }
}