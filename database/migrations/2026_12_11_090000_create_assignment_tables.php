<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Group 09 — Assignments and submissions (Blueprint §6.7).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_offering_id')->constrained()->restrictOnDelete();
            $table->foreignId('course_section_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('instructions')->nullable();
            $table->timestamp('available_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->decimal('max_score', 7, 2);
            $table->string('submission_type', 20)->default('text');
            $table->boolean('allow_late')->default(true);
            $table->unsignedTinyInteger('max_attempts')->default(1);
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'class_offering_id', 'status']);
        });

        // When present, only these students get the assignment; otherwise the whole class.
        Schema::create('assignment_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();

            $table->unique(['assignment_id', 'student_id']);
            $table->index(['school_id', 'student_id']);
        });

        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('attempt_number');
            $table->longText('text_response')->nullable();
            $table->timestamp('submitted_at');
            $table->boolean('is_late')->default(false);
            $table->string('status', 20)->default('submitted');
            $table->timestamps();

            $table->unique(['assignment_id', 'student_id', 'attempt_number'], 'assignment_submissions_attempt_unique');
            $table->index(['school_id', 'student_id']);
        });

        Schema::create('submission_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('submission_id')->constrained('assignment_submissions')->cascadeOnDelete();
            $table->string('storage_key');
            $table->string('original_filename');
            $table->string('mime_type', 150);
            $table->unsignedBigInteger('file_size');
            $table->timestamps();

            $table->index(['school_id', 'submission_id']);
        });

        Schema::create('assignment_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('submission_id')->unique()->constrained('assignment_submissions')->cascadeOnDelete();
            $table->foreignId('grader_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->decimal('score', 7, 2);
            $table->text('feedback')->nullable();
            $table->timestamp('graded_at');
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'released_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_grades');
        Schema::dropIfExists('submission_files');
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignment_targets');
        Schema::dropIfExists('assignments');
    }
};
