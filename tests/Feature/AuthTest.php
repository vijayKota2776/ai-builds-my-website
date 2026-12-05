<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_is_redirected_to_businesses(): void
    {
        $response = $this->post('/register', [
            'name' => 'Asha Rao',
            'email' => 'asha@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect(route('businesses.index'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'asha@example.com']);
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'owner@example.com',
            'password' => 'secret-pass',
        ]);

        $loginResponse = $this->post('/login', [
            'email' => 'owner@example.com',
            'password' => 'secret-pass',
        ]);

        $loginResponse->assertRedirect(route('businesses.index'));
        $this->assertAuthenticatedAs($user);

        $logoutResponse = $this->post('/logout');
        $logoutResponse->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_invalid_login_shows_error(): void
    {
        User::factory()->create([
            'email' => 'owner@example.com',
            'password' => 'correct-password',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'owner@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
