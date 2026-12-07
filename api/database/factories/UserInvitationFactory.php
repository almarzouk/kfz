<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<UserInvitation> */
class UserInvitationFactory extends Factory
{
    protected $model = UserInvitation::class;

    public ?string $plainToken = null;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $this->plainToken ??= Str::random(64);

        return [
            'company_id' => Company::factory(),
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->name(),
            'role' => 'mechanic',
            'token_hash' => hash('sha256', $this->plainToken),
            'expires_at' => now()->addDays(7),
            'invited_by' => User::factory(),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => ['expires_at' => now()->subDay()]);
    }
}
