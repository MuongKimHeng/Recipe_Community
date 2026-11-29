<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Rating;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatingTest extends TestCase
{
    use RefreshDatabase;

    public function test_rating_endpoint_returns_the_expected_json(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        $response = $this->actingAs($user)
            ->postJson(route('ratings.store', $recipe), ['score' => 4]);

        $response->assertOk()->assertJsonStructure(['message', 'score', 'average', 'count']);
        $this->assertSame(4, $response->json('score'));
        $this->assertEqualsWithDelta(4.0, $response->json('average'), 0.001);
        $this->assertSame(1, $response->json('count'));

        $this->assertDatabaseHas('ratings', ['user_id' => $user->id, 'recipe_id' => $recipe->id, 'score' => 4]);
    }

    public function test_rating_again_updates_instead_of_creating_a_duplicate(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        $this->actingAs($user)->postJson(route('ratings.store', $recipe), ['score' => 2])->assertOk();
        $response = $this->actingAs($user)->postJson(route('ratings.store', $recipe), ['score' => 5])->assertOk();

        $this->assertSame(5, $response->json('score'));
        $this->assertSame(1, $response->json('count'));
        $this->assertDatabaseCount('ratings', 1);
        $this->assertDatabaseHas('ratings', ['user_id' => $user->id, 'score' => 5]);
    }

    public function test_average_and_count_include_ratings_from_all_users(): void
    {
        $recipe = Recipe::factory()->create();
        Rating::factory()->create(['recipe_id' => $recipe->id, 'score' => 4]);

        $me = User::factory()->create();
        $response = $this->actingAs($me)->postJson(route('ratings.store', $recipe), ['score' => 5]);

        $this->assertEqualsWithDelta(4.5, $response->json('average'), 0.001);
        $this->assertSame(2, $response->json('count'));
    }

    public function test_invalid_score_returns_422(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        foreach ([9, 0, 'abc', null] as $badScore) {
            $this->actingAs($user)
                ->postJson(route('ratings.store', $recipe), ['score' => $badScore])
                ->assertStatus(422)
                ->assertJsonValidationErrors('score');
        }

        $this->assertDatabaseCount('ratings', 0);
    }

    public function test_guest_gets_401_json(): void
    {
        $recipe = Recipe::factory()->create();

        $this->postJson(route('ratings.store', $recipe), ['score' => 3])->assertUnauthorized();

        $this->assertDatabaseCount('ratings', 0);
    }

    public function test_author_cannot_rate_their_own_recipe(): void
    {
        $author = User::factory()->create();
        $recipe = Recipe::factory()->create(['user_id' => $author->id]);

        $this->actingAs($author)
            ->postJson(route('ratings.store', $recipe), ['score' => 5])
            ->assertForbidden();

        $this->assertDatabaseCount('ratings', 0);
    }
}