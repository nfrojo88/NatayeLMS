<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AccessSeeder::class);

        // Sample data for local development only. Never shown as real data elsewhere.
        if (app()->environment('local')) {
            $this->call(LocalDemoSeeder::class);
        }
    }
}
