<?php

use Database\Seeders\AccessSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Staff attendance: one row per staff member per school day (Phase 53).
        Schema::create('staff_attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('membership_id')->constrained('school_memberships')->cascadeOnDelete();
            $table->date('date');
            $table->string('status', 10);
            $table->string('arrived_at', 5)->nullable();
            $table->string('left_at', 5)->nullable();
            $table->string('note', 200)->nullable();
            $table->boolean('self_checked_in')->default(false);
            $table->foreignId('recorded_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamps();

            $table->unique(['membership_id', 'date']);
            $table->index(['school_id', 'date']);
        });

        // Adds staff_attendance.manage to the Registrar and Academic Director.
        (new AccessSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_attendance_records');
    }
};
