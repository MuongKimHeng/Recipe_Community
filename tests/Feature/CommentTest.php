<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_post_a_comment(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        $this->actingAs($user)
            ->post(route('comments.store', $recipe), ['body' => 'Looks delicious!'])
            ->assertRedirect(route('recipes.show', $recipe).'#comments')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('comments', [
            'user_id' => $user->id,
            'recipe_id' => $recipe->id,
            'body' => 'Looks delicious!',
        ]);
    }

    public function test_empty_or_too_short_comment_fails_validation(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        $this->actingAs($user)->post(route('comments.store', $recipe), ['body' => ''])->assertSessionHasErrors('body');
        $this->actingAs($user)->post(route('comments.store', $recipe), ['body' => 'a'])->assertSessionHasErrors('body');

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_owner_can_edit_and_delete_their_own_comment(): void
    {
        $owner = User::factory()->create();
        $comment = Comment::factory()->create(['user_id' => $owner->id, 'body' => 'First version']);

        $this->actingAs($owner)
            ->put(route('comments.update', $comment), ['body' => 'Edited version'])
            ->assertRedirect(route('recipes.show', $comment->recipe_id).'#comments');
        $this->assertDatabaseHas('comments', ['id' => $comment->id, 'body' => 'Edited version']);

        $this->actingAs($owner)->delete(route('comments.destroy', $comment))->assertRedirect();
        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }

    public function test_non_owner_cannot_edit_or_delete_someone_elses_comment(): void
    {
        $author = User::factory()->create();
        $intruder = User::factory()->create();
        $comment = Comment::factory()->create(['user_id' => $author->id, 'body' => 'Original']);

        $this->actingAs($intruder);

        $this->get(route('comments.edit', $comment))->assertForbidden();
        $this->put(route('comments.update', $comment), ['body' => 'Hacked text'])->assertForbidden();
        $this->delete(route('comments.destroy', $comment))->assertForbidden();

        $this->assertDatabaseHas('comments', ['id' => $comment->id, 'body' => 'Original']);
    }

    public function test_admin_can_moderate_any_comment(): void
    {
        $admin = User::factory()->admin()->create();
        $comment = Comment::factory()->create(['body' => 'Rude comment']);

        $this->actingAs($admin)
            ->put(route('comments.update', $comment), ['body' => 'Removed by moderator'])
            ->assertRedirect();
        $this->assertDatabaseHas('comments', ['id' => $comment->id, 'body' => 'Removed by moderator']);

        $this->actingAs($admin)->delete(route('comments.destroy', $comment))->assertRedirect();
        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }

    public function test_guest_cannot_comment(): void
    {
        $recipe = Recipe::factory()->create();

        $this->post(route('comments.store', $recipe), ['body' => 'Anonymous comment'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_html_in_a_comment_is_escaped(): void
    {
        $recipe = Recipe::factory()->create();
        $payload = '<b onclick="steal()">hi</b>';
        Comment::factory()->create(['recipe_id' => $recipe->id, 'body' => $payload]);

        $this->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertDontSee($payload, false)
            ->assertSee(e($payload), false);
    }
}