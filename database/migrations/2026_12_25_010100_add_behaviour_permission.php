<?php

use Database\Seeders\AccessSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Adds behaviour.manage to the permission list and the Academic
        // Director role on databases set up before Phase 34.
        (new AccessSeeder)->run();
    }

    public function down(): void
    {
        // The permission is removed with the registry entry.
    }
};
