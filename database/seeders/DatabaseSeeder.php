<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Always seeds core structure (roles, permissions, 6 SBUs).
     * Demo B2B data is seeded ONLY when BEL_DEMO_MODE=true (never in strict production).
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            SbuSeeder::class,
        ]);

        if (config('bel.demo_mode')) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
