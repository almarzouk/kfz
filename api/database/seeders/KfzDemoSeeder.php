<?php

namespace Database\Seeders;

use App\Domain\Platform\Demo\DemoWorkshop;
use Illuminate\Database\Seeder;

/**
 * Demo workshop with ~100 customers plus one login per staff role and the
 * read-only demo login. Opt-in via KFZ_DEMO_SEED_ENABLED=true; idempotent.
 *
 *   php artisan db:seed --class=KfzDemoSeeder --force
 */
final class KfzDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! DemoWorkshop::enabled()) {
            $this->command?->warn('KfzDemoSeeder übersprungen: KFZ_DEMO_SEED_ENABLED ist nicht gesetzt.');

            return;
        }

        app(DemoWorkshop::class)
            ->reportUsing(function (string $line): void {
                $this->command?->line($line);
            })
            ->seed();
    }
}
