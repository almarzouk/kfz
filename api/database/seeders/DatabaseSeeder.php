<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // The dev seeders below use well-known passwords; never run them on a
        // deployed environment. Deployed demos use KfzDemoSeeder (opt-in).
        if (app()->environment(['production', 'staging'])) {
            $this->call(KfzDemoSeeder::class);

            return;
        }

        $this->call([
            DevAccountsSeeder::class,
            KbaTypesSeeder::class,
            DevDemoDataSeeder::class,
            DevTimelineSeeder::class,
            HandTestDataSeeder::class,
            DemoTenantSeeder::class,
        ]);
    }
}
