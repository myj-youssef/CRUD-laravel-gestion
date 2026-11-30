<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_pages_require_authentication(): void
    {
        $this->get(route('personnes.index'))
            ->assertRedirect(route('login'));
    }

    public function test_user_can_sign_in_and_sign_out(): void
    {
        $user = User::factory()->create([
            'email' => 'personne@example.com',
            'password' => bcrypt('long-password-123'),
        ]);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'long-password-123',
        ])->assertRedirect(route('personnes.index'));

        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_registration_creates_a_user_with_a_hashed_password(): void
    {
        $this->post(route('register'), [
            'name' => 'Demo Manager',
            'email' => 'manager@example.com',
            'password' => 'secure-password-123',
            'password_confirmation' => 'secure-password-123',
        ])->assertRedirect(route('personnes.index'));

        $user = User::where('email', 'manager@example.com')->firstOrFail();
        $this->assertNotSame('secure-password-123', $user->password);
        $this->assertAuthenticatedAs($user);
    }
}
