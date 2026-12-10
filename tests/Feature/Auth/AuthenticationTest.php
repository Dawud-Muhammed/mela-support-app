<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unlisted_staff_login_screen_renders_with_noindex_and_generic_login_is_hidden(): void
    {
        $this->get('/login')->assertNotFound();

        $this->get('/')
            ->assertOk()
            ->assertDontSeeText('Union Sign In')
            ->assertDontSee('/union/access');

        $response = $this->get(route('login'));
        $response->assertStatus(200);
        $this->assertStringContainsString('noindex', (string) $response->headers->get('X-Robots-Tag'));
    }

    public function test_public_registration_route_is_removed(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Test',
            'email' => 'test@bit.edu.et',
            'password' => 'StrongPass123',
        ])->assertNotFound();
    }

    #[DataProvider('loginRoles')]
    public function test_authorized_users_can_authenticate_and_reach_inbox(string $role): void
    {
        $user = User::factory()->create([
            'role' => $role,
            'password' => Hash::make('StrongPass123'),
        ]);

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'StrongPass123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirectToRoute('union.cases.index');

        $this->get('/union')
            ->assertOk()
            ->assertSeeText($user->name);
    }

    public static function loginRoles(): array
    {
        return [
            'union lead' => [User::ROLE_UNION_LEAD],
            'union reviewer' => [User::ROLE_UNION_REVIEWER],
            'independent oversight' => [User::ROLE_INDEPENDENT_OVERSIGHT],
        ];
    }

    public function test_inactive_users_cannot_authenticate(): void
    {
        $user = User::factory()->create([
            'is_active' => false,
            'password' => Hash::make('StrongPass123'),
        ]);

        $this->from(route('login'))->post(route('login'), [
            'email' => $user->email,
            'password' => 'StrongPass123',
        ])->assertRedirectToRoute('login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('StrongPass123'),
        ]);

        $this->from(route('login'))->post(route('login'), [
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
        $this->get('/union')->assertRedirectToRoute('login');
    }
}
