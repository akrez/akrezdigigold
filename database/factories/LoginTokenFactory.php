<?php

namespace Database\Factories;

use App\Models\LoginToken;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LoginToken>
 */
class LoginTokenFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'identifier' => fake()->unique()->safeEmail(),
            'code' => LoginToken::hashCode((string) random_int(100000, 999999)),
            'expires_at' => now()->addMinutes((int) config('auth.login.code_ttl')),
            'consumed_at' => null,
        ];
    }

    /**
     * Set the plain code the token should accept.
     */
    public function code(string $code): static
    {
        return $this->state(fn (array $attributes): array => [
            'code' => LoginToken::hashCode($code),
        ]);
    }

    /**
     * Indicate that the token has already expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'expires_at' => now()->subMinute(),
        ]);
    }

    /**
     * Indicate that the token has already been exchanged.
     */
    public function consumed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'consumed_at' => now(),
        ]);
    }
}
