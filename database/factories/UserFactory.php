<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            // Hashed with the running configuration: a fixed hash made with
            // another bcrypt cost fails Laravel's hash verification.
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'status' => 1,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    /**
     * Give the user an existing role (the login form refuses users without one).
     */
    public function withRole(string $name): static
    {
        return $this->afterCreating(function ($user) use ($name) {
            $role = Role::where('name', $name)->firstOrFail();
            $user->forceFill(['role_id' => $role->id])->save();
            $user->assignRole($role);
        });
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
