<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    #[DataProvider('loginRoles')]
    public function test_users_can_authenticate_using_the_login_screen(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirectToRoute('dashboard');

        $this->get('/dashboard')
            ->assertOk()
            ->assertSeeText('Welcome back, '.$user->name);
    }

    public static function loginRoles(): array
    {
        return [
            'administrator' => ['admin'],
            'technician' => ['technician'],
            'requester' => ['user'],
        ];
    }

    public function test_users_are_redirected_to_the_page_they_requested_before_signing_in(): void
    {
        $user = User::factory()->create();

        $this->get('/profile')->assertRedirectToRoute('login');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirectToRoute('profile.edit');
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertRedirectToRoute('login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
        $this->get('/dashboard')->assertRedirectToRoute('login');
    }
}
