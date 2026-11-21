<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\RecipeController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/recipes');

// --- Authentication -------------------------------------------------------
Route::middleware('guest')->group(function (): void {
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store']);

    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:5,1');
});

Route::post('logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// --- Recipes ---------------------------------------------------------------
// Logged-in routes are declared first so "recipes/create" is not read as {recipe}.
Route::middleware('auth')->group(function (): void {
    Route::get('recipes/create', [RecipeController::class, 'create'])->name('recipes.create');
    Route::post('recipes', [RecipeController::class, 'store'])->name('recipes.store');

    Route::get('recipes/{recipe}/edit', [RecipeController::class, 'edit'])
        ->middleware('can:update,recipe')->name('recipes.edit');
    Route::put('recipes/{recipe}', [RecipeController::class, 'update'])
        ->middleware('can:update,recipe')->name('recipes.update');
    Route::delete('recipes/{recipe}', [RecipeController::class, 'destroy'])
        ->middleware('can:delete,recipe')->name('recipes.destroy');
});

// Public: guests can browse and view.
Route::get('recipes', [RecipeController::class, 'index'])->name('recipes.index');
Route::get('recipes/{recipe}', [RecipeController::class, 'show'])->name('recipes.show');