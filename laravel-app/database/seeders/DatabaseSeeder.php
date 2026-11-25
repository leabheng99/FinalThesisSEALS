<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Only the initial administrator is seeded (from ADMIN_* environment values).
     * No sample data is created.
     */
    public function run(): void
    {
        Artisan::call('app:create-admin', ['--from-env' => true], $this->command?->getOutput());
    }
}
