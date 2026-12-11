<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Group 06 — Timetable (Blueprint §6.4) and imports (Blueprint §6.12).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_timetables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('section_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_offering_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1 = Monday … 7 = Sunday (ISO-8601)
            $table->time('starts_at');
            $table->time('ends_at');
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('teacher_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->string('room', 50)->nullable();
            $table->timestamps();

            $table->index(['school_id', 'section_id', 'day_of_week']);
            $table->index(['school_id', 'teacher_membership_id', 'day_of_week'], 'class_timetables_teacher_day_index');
        });

        Schema::create('imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('import_type', 30);
            $table->string('file_path');
            $table->string('original_filename')->nullable();
            $table->string('status', 20)->default('pending');
            $table->json('summary_json')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imports');
        Schema::dropIfExists('class_timetables');
    }
};
