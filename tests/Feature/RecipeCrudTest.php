<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsRecipeData;
use Tests\TestCase;

class RecipeCrudTest extends TestCase
{
    use BuildsRecipeData;
    use RefreshDatabase;

    public function test_storing_a_recipe_with_invalid_data_fails_validation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('recipes.store'), [])
            ->assertSessionHasErrors(['title', 'description', 'servings', 'category_id', 'ingredients', 'steps']);

        $this->assertDatabaseCount('recipes', 0);
    }

    public function test_array_inputs_are_validated(): void
    {
        $user = User::factory()->create();

        $data = $this->validRecipeData([
            'servings' => 0,
            'category_id' => 99999,
            'tags' => [99999],
            'ingredients' => [['name' => 'Flour', 'quantity' => '']], // quantity missing
            'steps' => [str_repeat('x', 2001)],                        // too long
        ]);

        $this->actingAs($user)
            ->post(route('recipes.store'), $data)
            ->assertSessionHasErrors(['servings', 'category_id', 'tags.0', 'ingredients.0.quantity', 'steps.0']);

        $this->assertDatabaseCount('recipes', 0);
    }

    public function test_user_can_create_a_recipe(): void
    {
        $user = User::factory()->create();
        $tag = Tag::factory()->create();

        $data = $this->validRecipeData([
            'tags' => [$tag->id],
            // The extra blank rows must be ignored, not rejected.
            'ingredients' => [
                ['name' => 'Spaghetti', 'quantity' => '400', 'unit' => 'g'],
                ['name' => 'Lemon', 'quantity' => '1', 'unit' => ''],
                ['name' => '', 'quantity' => '', 'unit' => ''],
            ],
            'steps' => ['Boil the pasta.', 'Add the lemon.', ''],
        ]);

        $response = $this->actingAs($user)->post(route('recipes.store'), $data);

        $recipe = Recipe::query()->firstOrFail();

        $response->assertRedirect(route('recipes.show', $recipe));
        $this->assertSame($user->id, $recipe->user_id);
        $this->assertSame('Test Lemon Pasta', $recipe->title);
        $this->assertSame(['Spaghetti', 'Lemon'], $recipe->ingredients->pluck('name')->all());
        $this->assertSame([1, 2], $recipe->ingredients->pluck('position')->all());
        $this->assertSame(['Boil the pasta.', 'Add the lemon.'], $recipe->steps->pluck('body')->all());
        $this->assertSame([$tag->id], $recipe->tags->pluck('id')->all());
    }

    public function test_owner_can_update_their_own_recipe(): void
    {
        $owner = User::factory()->create();
        $recipe = Recipe::factory()->create(['user_id' => $owner->id, 'title' => 'Original']);

        $this->actingAs($owner)
            ->put(route('recipes.update', $recipe), $this->validRecipeData(['title' => 'Updated Title']))
            ->assertRedirect(route('recipes.show', $recipe));

        $this->assertDatabaseHas('recipes', ['id' => $recipe->id, 'title' => 'Updated Title']);
        $this->assertCount(2, $recipe->fresh()->ingredients);
    }

    public function test_non_owner_cannot_update_or_delete_another_users_recipe(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $recipe = Recipe::factory()->create(['user_id' => $owner->id, 'title' => 'Original']);

        $this->actingAs($intruder);

        $this->get(route('recipes.edit', $recipe))->assertForbidden();
        $this->put(route('recipes.update', $recipe), $this->validRecipeData(['title' => 'Hacked']))->assertForbidden();
        $this->delete(route('recipes.destroy', $recipe))->assertForbidden();

        $this->assertDatabaseHas('recipes', ['id' => $recipe->id, 'title' => 'Original']);
    }

    public function test_admin_can_update_and_delete_any_recipe(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $recipe = Recipe::factory()->create(['title' => 'Original']);

        $this->actingAs($admin);

        $this->put(route('recipes.update', $recipe), $this->validRecipeData(['title' => 'Moderated']))
            ->assertRedirect(route('recipes.show', $recipe));
        $this->assertDatabaseHas('recipes', ['id' => $recipe->id, 'title' => 'Moderated']);

        $this->delete(route('recipes.destroy', $recipe))->assertRedirect(route('recipes.index'));
        $this->assertDatabaseMissing('recipes', ['id' => $recipe->id]);
    }

    public function test_guest_cannot_modify_recipes(): void
    {
        $recipe = Recipe::factory()->create();

        $this->get(route('recipes.create'))->assertRedirect(route('login'));
        $this->post(route('recipes.store'), $this->validRecipeData())->assertRedirect(route('login'));
        $this->put(route('recipes.update', $recipe), $this->validRecipeData())->assertRedirect(route('login'));
        $this->delete(route('recipes.destroy', $recipe))->assertRedirect(route('login'));

        $this->assertDatabaseCount('recipes', 1);
    }
}
