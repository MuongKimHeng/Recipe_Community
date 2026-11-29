<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Rating;
use App\Models\Recipe;
use App\Models\RecipeStep;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_the_recipe_catalog(): void
    {
        Recipe::factory()->create(['title' => 'Alpha Pie']);
        Recipe::factory()->create(['title' => 'Beta Soup']);

        $this->get(route('recipes.index'))
            ->assertOk()
            ->assertSee('Alpha Pie')
            ->assertSee('Beta Soup')
            ->assertSee('Log in');
    }

    public function test_guest_can_view_a_recipe_page(): void
    {
        $recipe = Recipe::factory()->create(['title' => 'Golden Rice']);
        Ingredient::factory()->create(['recipe_id' => $recipe->id, 'name' => 'saffron threads']);
        RecipeStep::factory()->create(['recipe_id' => $recipe->id, 'body' => 'Stir gently.']);

        $this->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertSee('Golden Rice')
            ->assertSee('saffron threads')
            ->assertSee('Stir gently.')
            ->assertSee('Log in');
    }

    public function test_cards_show_average_rating_and_count(): void
    {
        $rated = Recipe::factory()->create(['title' => 'Rated Dish']);
        Rating::factory()->create(['recipe_id' => $rated->id, 'score' => 4]);
        Rating::factory()->create(['recipe_id' => $rated->id, 'score' => 5]);
        Recipe::factory()->create(['title' => 'Unrated Dish']);

        $this->get(route('recipes.index'))
            ->assertOk()
            ->assertSee('4.5')
            ->assertSee('(2)')
            ->assertSee('No ratings yet');
    }

    public function test_keyword_search_matches_title_and_description(): void
    {
        Recipe::factory()->create(['title' => 'Plain Toast', 'description' => 'Served with crunchy avocado.']);
        Recipe::factory()->create(['title' => 'Avocado Salad', 'description' => 'Fresh and light.']);
        Recipe::factory()->create(['title' => 'Beef Stew', 'description' => 'Slow cooked.']);

        $this->get(route('recipes.index', ['q' => 'avocado']))
            ->assertOk()
            ->assertSee('Plain Toast')
            ->assertSee('Avocado Salad')
            ->assertDontSee('Beef Stew');
    }

    public function test_filters_can_be_combined(): void
    {
        $lunch = Category::factory()->create(['name' => 'Lunch', 'slug' => 'lunch']);
        $dessert = Category::factory()->create(['name' => 'Dessert', 'slug' => 'dessert']);

        Recipe::factory()->create(['title' => 'Tomato Soup', 'category_id' => $lunch->id]);
        Recipe::factory()->create(['title' => 'Tomato Tart', 'category_id' => $dessert->id]);
        Recipe::factory()->create(['title' => 'Chocolate Cake', 'category_id' => $dessert->id]);

        // keyword AND category must both match
        $this->get(route('recipes.index', ['q' => 'Tomato', 'category' => $dessert->id]))
            ->assertOk()
            ->assertSee('Tomato Tart')
            ->assertDontSee('Tomato Soup')
            ->assertDontSee('Chocolate Cake');
    }

    public function test_ingredient_search_finds_recipes_by_ingredient(): void
    {
        $golden = Recipe::factory()->create(['title' => 'Golden Rice']);
        Ingredient::factory()->create(['recipe_id' => $golden->id, 'name' => 'saffron threads']);

        $white = Recipe::factory()->create(['title' => 'White Rice']);
        Ingredient::factory()->create(['recipe_id' => $white->id, 'name' => 'long grain rice']);

        $this->get(route('recipes.index', ['ingredient' => 'saffron']))
            ->assertOk()
            ->assertSee('Golden Rice')
            ->assertDontSee('White Rice');
    }

    public function test_tag_filter_requires_all_selected_tags(): void
    {
        $vegan = Tag::factory()->create(['name' => 'Vegan', 'slug' => 'vegan']);
        $quick = Tag::factory()->create(['name' => 'Quick', 'slug' => 'quick']);

        $both = Recipe::factory()->create(['title' => 'Green Bowl']);
        $both->tags()->attach([$vegan->id, $quick->id]);

        $onlyVegan = Recipe::factory()->create(['title' => 'Plain Bowl']);
        $onlyVegan->tags()->attach([$vegan->id]);

        // Both tags ticked: only the recipe that has both.
        $this->get(route('recipes.index', ['tags' => [$vegan->id, $quick->id]]))
            ->assertOk()
            ->assertSee('Green Bowl')
            ->assertDontSee('Plain Bowl');

        // One tag ticked: both recipes.
        $this->get(route('recipes.index', ['tags' => [$vegan->id]]))
            ->assertOk()
            ->assertSee('Green Bowl')
            ->assertSee('Plain Bowl');
    }

    public function test_pagination_keeps_the_query_string(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();

        Recipe::factory()->count(13)->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Pancake Stack',
        ]);
        Recipe::factory()->create(['user_id' => $user->id, 'category_id' => $category->id, 'title' => 'Other Dish']);

        $this->get(route('recipes.index', ['q' => 'Pancake']))
            ->assertOk()
            ->assertViewHas('recipes', fn ($recipes): bool => $recipes->total() === 13
                && str_contains((string) $recipes->nextPageUrl(), 'q=Pancake'));
    }

    public function test_search_input_is_not_treated_as_sql(): void
    {
        Recipe::factory()->create(['title' => 'Safe Dish']);

        $this->get(route('recipes.index', ['q' => "' OR 1=1 --"]))
            ->assertOk()
            ->assertDontSee('Safe Dish')
            ->assertViewHas('recipes', fn ($recipes): bool => $recipes->total() === 0);

        $this->get(route('recipes.index', ['q' => "'; DROP TABLE recipes; --"]))->assertOk();

        $this->assertDatabaseCount('recipes', 1); // the table still exists and is untouched
    }

    public function test_invalid_filter_value_redirects_to_a_clean_index(): void
    {
        $this->get(route('recipes.index', ['category' => 'abc']))
            ->assertRedirect(route('recipes.index'))
            ->assertSessionHasErrors('category');

        $this->get(route('recipes.index', ['category' => 99999]))
            ->assertRedirect(route('recipes.index'))
            ->assertSessionHasErrors('category');
    }

    public function test_html_in_a_title_is_escaped(): void
    {
        $payload = '<script>alert(1)</script>';
        $recipe = Recipe::factory()->create(['title' => $payload]);

        $this->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertDontSee($payload, false)       // raw tag must not be in the HTML
            ->assertSee(e($payload), false);       // escaped text is

        $this->get(route('recipes.index'))
            ->assertOk()
            ->assertDontSee($payload, false);
    }
}
