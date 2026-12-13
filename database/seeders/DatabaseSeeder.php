<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SchoolSeeder::class,
            SettingsSeeder::class,
            AcademicStructureSeeder::class,
            GradingAndReportsSeeder::class,
            SyncExampleSeeder::class,
            PublicSiteSeeder::class,
            PermissionSeeder::class,
        ]);
    }
}
