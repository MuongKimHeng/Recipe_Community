<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_password_is_stored_hashed(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Jane Cook',
            'email' => 'Jane@Example.com',
            'password' => 'secret-pass-1',
            'password_confirmation' => 'secret-pass-1',
        ]);

        $response->assertRedirect(route('recipes.index'));
        $this->assertAuthenticated();

        // The email is stored in lower case.
        $user = User::query()->where('email', 'jane@example.com')->firstOrFail();

        $this->assertNotSame('secret-pass-1', $user->password);
        $this->assertTrue(Hash::check('secret-pass-1', $user->password));
        $this->assertSame('user', $user->role);
    }

    public function test_registration_cannot_set_the_role(): void
    {
        $this->post(route('register'), [
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'password' => 'secret-pass-1',
            'password_confirmation' => 'secret-pass-1',
            'role' => 'admin', // must be ignored
        ]);

        $user = User::query()->where('email', 'sneaky@example.com')->firstOrFail();

        $this->assertSame('user', $user->role);
        $this->assertFalse($user->isAdmin());
    }

    public function test_registration_rejects_a_duplicate_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $response = $this->post(route('register'), [
            'name' => 'Copy Cat',
            'email' => 'taken@example.com',
            'password' => 'secret-pass-1',
            'password_confirmation' => 'secret-pass-1',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_user_can_log_in_with_correct_credentials(): void
    {
        $user = User::factory()->create(['email' => 'cook@example.com']); // factory password: "password"

        $response = $this->post(route('login'), [
            'email' => 'cook@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('recipes.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_a_wrong_password(): void
    {
        User::factory()->create(['email' => 'cook@example.com']);

        $response = $this->from(route('login'))->post(route('login'), [
            'email' => 'cook@example.com',
            'password' => 'not-the-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_can_log_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('recipes.index'));

        $this->assertGuest();
    }
}
