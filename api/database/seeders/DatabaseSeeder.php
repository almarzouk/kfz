<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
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
