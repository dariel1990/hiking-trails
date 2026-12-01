<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            ActivityTypeSeeder::class,
            TownSeeder::class,
            TownSeoSeeder::class,
            ConsolidatedTrailSeeder::class,
            TownBrandingSeeder::class,
            SettingsSeeder::class,
            LegalDocumentSeeder::class,
        ]);
    }
}
