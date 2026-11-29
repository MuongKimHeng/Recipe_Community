<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_toggle_adds_and_removes_a_favorite_and_returns_json(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $recipe = Recipe::factory()->create();
        $other->favoriteRecipes()->attach($recipe->id); // someone else already likes it

        // First click: add.
        $first = $this->actingAs($user)->postJson(route('favorites.toggle', $recipe));
        $first->assertOk()->assertJsonStructure(['favorited', 'count', 'message']);
        $this->assertTrue($first->json('favorited'));
        $this->assertSame(2, $first->json('count'));
        $this->assertDatabaseHas('favorites', ['user_id' => $user->id, 'recipe_id' => $recipe->id]);

        // Second click: remove.
        $second = $this->actingAs($user)->postJson(route('favorites.toggle', $recipe));
        $second->assertOk();
        $this->assertFalse($second->json('favorited'));
        $this->assertSame(1, $second->json('count'));
        $this->assertDatabaseMissing('favorites', ['user_id' => $user->id, 'recipe_id' => $recipe->id]);
    }

    public function test_guest_gets_401_when_toggling_a_favorite(): void
    {
        $recipe = Recipe::factory()->create();

        $this->postJson(route('favorites.toggle', $recipe))->assertUnauthorized();

        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_favorites_page_lists_only_my_favorites(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();

        $mine = Recipe::factory()->create(['title' => 'Visible Pie']);
        $theirs = Recipe::factory()->create(['title' => 'Hidden Soup']);
        $notFavorited = Recipe::factory()->create(['title' => 'Ignored Cake']);

        $me->favoriteRecipes()->attach($mine->id);
        $other->favoriteRecipes()->attach($theirs->id);

        $this->actingAs($me)
            ->get(route('favorites.index'))
            ->assertOk()
            ->assertSee('Visible Pie')
            ->assertDontSee('Hidden Soup')
            ->assertDontSee('Ignored Cake');
    }

    public function test_favorites_page_requires_login(): void
    {
        $this->get(route('favorites.index'))->assertRedirect(route('login'));
    }
}