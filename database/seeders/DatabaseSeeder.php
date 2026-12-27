<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Production-clean seeding: ONLY roles, dynamic permissions, and the 6 SBUs.
     * NO demo accounts or hardcoded passwords are seeded.
     * Run `php artisan bel:create-super-admin` afterwards to create your real admin.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            SbuSeeder::class,
        ]);
    }
}
