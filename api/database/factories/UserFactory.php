<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'locale' => 'de',
            'joined_at' => now(),
        ];
    }

    public function invited(): static
    {
        return $this->state(fn () => [
            'password' => null,
            'invited_at' => now(),
            'joined_at' => null,
        ]);
    }

    public function withTotp(string $secret = 'JBSWY3DPEHPK3PXP'): static
    {
        return $this->state(fn () => [
            'totp_secret' => $secret,
            'totp_confirmed_at' => now(),
        ]);
    }
}
