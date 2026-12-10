<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make(Str::random(32)),
            'role' => User::ROLE_UNION_REVIEWER,
            'title' => 'Case Reviewer',
            'can_view_sensitive' => false,
            'is_active' => true,
            'activated_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    public function unionLead(): static
    {
        return $this->state(fn () => [
            'role' => User::ROLE_UNION_LEAD,
            'title' => 'Union Lead',
            'can_view_sensitive' => true,
        ]);
    }

    public function independentOversight(): static
    {
        return $this->state(fn () => [
            'role' => User::ROLE_INDEPENDENT_OVERSIGHT,
            'title' => 'University Ombuds',
            'can_view_sensitive' => true,
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => [
            'email_verified_at' => null,
        ]);
    }
}
