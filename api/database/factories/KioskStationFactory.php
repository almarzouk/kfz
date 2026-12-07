<?php

namespace Database\Factories;

use App\Models\KioskStation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<KioskStation>
 */
class KioskStationFactory extends Factory
{
    protected $model = KioskStation::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => 'Werkstatt-Kiosk '.$this->faker->numerify('##'),
            'token_hash' => hash('sha256', 'test-station-token'),
            'paired_at' => Carbon::now(),
        ];
    }

    public function pendingPairing(string $code = 'AB12CD34'): static
    {
        return $this->state(fn (): array => [
            'token_hash' => null,
            'pairing_code_hash' => hash('sha256', strtoupper($code)),
            'pairing_expires_at' => Carbon::now()->addMinutes(15),
            'paired_at' => null,
        ]);
    }

    public function revoked(): static
    {
        return $this->state(fn (): array => [
            'revoked_at' => Carbon::now(),
        ]);
    }
}
