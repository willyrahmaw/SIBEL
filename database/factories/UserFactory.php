<?php

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'role' => UserRole::Tutor,
            'phone' => fake()->unique()->numerify('08##########'),
            'status' => AccountStatus::Active,
            'email_verified_at' => now(),
            'activated_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function tutor(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Tutor,
            'status' => AccountStatus::Active,
            'activated_at' => now(),
        ]);
    }

    public function parent(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Parent,
            'status' => AccountStatus::Active,
            'activated_at' => now(),
        ]);
    }

    public function pendingActivation(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Parent,
            'status' => AccountStatus::PendingActivation,
            'password' => null,
            'activated_at' => null,
            'email_verified_at' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AccountStatus::Inactive,
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
