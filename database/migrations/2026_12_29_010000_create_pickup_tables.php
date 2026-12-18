<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // People allowed to collect a student, and students who left early (Phase 38).
        Schema::create('pickup_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('full_name', 120);
            $table->string('relationship', 50);
            $table->string('phone', 30);
            $table->string('note', 200)->nullable();
            $table->foreignId('added_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('early_departures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->timestamp('left_at');
            $table->string('collected_by', 120);
            $table->boolean('on_pickup_list');
            $table->string('reason', 200);
            $table->foreignId('recorded_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'left_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('early_departures');
        Schema::dropIfExists('pickup_contacts');
    }
};
