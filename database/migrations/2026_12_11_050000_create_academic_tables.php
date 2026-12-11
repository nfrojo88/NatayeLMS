<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Group 05 — Academic structure and enrollment (Blueprint §6.4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('name', 50);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('planned');
            $table->boolean('is_current')->default(false);
            // At most one current year per school: NULL unless current, and NULLs never clash.
            $table->tinyInteger('current_key')->nullable()->storedAs('IF(is_current, 1, NULL)');
            $table->timestamps();

            $table->unique(['school_id', 'name']);
            $table->unique(['school_id', 'current_key']);
        });

        Schema::create('terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedTinyInteger('sequence');
            $table->string('status', 20)->default('planned');
            $table->timestamps();

            $table->index(['school_id', 'academic_year_id']);
            $table->unique(['academic_year_id', 'name']);
        });

        Schema::create('education_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('name', 50);
            $table->string('code', 20);
            $table->unsignedTinyInteger('sequence');
            $table->timestamps();

            $table->unique(['school_id', 'code']);
        });

        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('education_level_id')->constrained()->restrictOnDelete();
            $table->string('name', 50);
            $table->unsignedTinyInteger('grade_number')->nullable();
            $table->unsignedTinyInteger('sequence');
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['school_id', 'name']);
        });

        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('grade_id')->constrained()->restrictOnDelete();
            $table->string('name', 20);
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->string('room', 50)->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            // Blueprint §6.14 writes "section_name"; the column is "name".
            $table->unique(['school_id', 'academic_year_id', 'grade_id', 'name']);
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('code', 20);
            $table->string('description')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['school_id', 'code']);
        });

        Schema::create('class_offerings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('term_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('grade_id')->constrained()->restrictOnDelete();
            $table->foreignId('section_id')->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('teacher_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->string('status', 20)->default('active');
            // A whole-year offering has no term; 0 stands in so the unique key applies.
            $table->unsignedBigInteger('term_key')->storedAs('IFNULL(term_id, 0)');
            $table->timestamps();

            $table->unique(['school_id', 'section_id', 'subject_id', 'term_key']);
            $table->index(['school_id', 'teacher_membership_id']);
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('grade_id')->constrained()->restrictOnDelete();
            $table->foreignId('section_id')->constrained()->restrictOnDelete();
            $table->date('enrollment_date');
            $table->string('status', 20)->default('active');
            $table->date('exit_date')->nullable();
            // One active enrollment per student per year (Build Plan §5).
            $table->tinyInteger('active_key')->nullable()->storedAs("IF(status = 'active', 1, NULL)");
            $table->timestamps();

            $table->index(['school_id', 'academic_year_id', 'section_id']);
            $table->unique(['student_id', 'academic_year_id', 'active_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('class_offerings');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('sections');
        Schema::dropIfExists('grades');
        Schema::dropIfExists('education_levels');
        Schema::dropIfExists('terms');
        Schema::dropIfExists('academic_years');
    }
};
