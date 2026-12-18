<?php

use Database\Seeders\AccessSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Staff leave requests (Phase 42).
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('membership_id')->constrained('school_memberships')->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('reason', 20);
            $table->string('note', 300)->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('decided_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('decision_note', 300)->nullable();
            $table->foreignId('staff_absence_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'status']);
        });

        // Adds leave.approve to the permission list and the Academic Director role.
        (new AccessSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
    }
};
