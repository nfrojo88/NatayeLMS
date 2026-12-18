<?php

use Database\Seeders\AccessSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // School transport: bus routes, stops and riders (Phase 41).
        Schema::create('bus_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('vehicle', 50)->nullable();
            $table->string('driver_name', 120)->nullable();
            $table->string('driver_phone', 30)->nullable();
            $table->string('assistant_name', 120)->nullable();
            $table->string('assistant_phone', 30)->nullable();
            $table->unsignedSmallInteger('seats')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'name']);
        });

        Schema::create('bus_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('bus_route_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->unsignedSmallInteger('position');
            $table->string('morning_time', 5)->nullable();
            $table->string('afternoon_time', 5)->nullable();
            $table->timestamps();
        });

        Schema::create('bus_riders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('bus_route_id')->constrained()->restrictOnDelete();
            $table->foreignId('bus_stop_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('student_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('added_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('bus_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('bus_route_id')->constrained()->cascadeOnDelete();
            $table->string('body', 500);
            $table->foreignId('posted_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamps();

            $table->index(['bus_route_id', 'created_at']);
        });

        // Adds transport.manage to the permission list and the Registrar role.
        (new AccessSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('bus_notices');
        Schema::dropIfExists('bus_riders');
        Schema::dropIfExists('bus_stops');
        Schema::dropIfExists('bus_routes');
    }
};
