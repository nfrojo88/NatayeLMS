<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Teachers away from school, and who covers their periods (Phase 35).
        Schema::create('staff_absences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('membership_id')->constrained('school_memberships')->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('reason', 20);
            $table->string('note', 300)->nullable();
            $table->foreignId('recorded_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'starts_on', 'ends_on']);
        });

        Schema::create('cover_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('staff_absence_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_timetable_id')->constrained('class_timetables')->cascadeOnDelete();
            $table->date('cover_date');
            $table->foreignId('cover_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->foreignId('assigned_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamps();

            $table->unique(['class_timetable_id', 'cover_date']);
            $table->index(['school_id', 'cover_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cover_assignments');
        Schema::dropIfExists('staff_absences');
    }
};
