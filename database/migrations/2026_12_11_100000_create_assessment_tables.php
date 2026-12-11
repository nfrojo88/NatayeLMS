<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Group 10 — Assessments, online quizzes and marks (Blueprint §6.8).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_offering_id')->constrained()->restrictOnDelete();
            $table->foreignId('term_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('assessment_type', 20);
            // "online" quizzes are taken in the app; "paper" marks are entered by the teacher.
            $table->string('delivery', 20)->default('paper');
            $table->decimal('max_score', 7, 2);
            $table->decimal('weight', 5, 2);
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'class_offering_id', 'term_id']);
        });

        Schema::create('assessment_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->string('question_type', 20);
            $table->text('question_text');
            $table->decimal('points', 6, 2);
            $table->unsignedInteger('sequence')->default(1);
            $table->json('options_json')->nullable();
            // Never sent to student views (Build Plan §5).
            $table->json('answer_key_json')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'assessment_id', 'sequence']);
        });

        Schema::create('assessment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('submitted_at')->nullable();
            $table->string('status', 20)->default('in_progress');
            $table->decimal('total_score', 7, 2)->nullable();
            $table->timestamps();

            $table->unique(['assessment_id', 'student_id']);
            $table->index(['school_id', 'student_id']);
        });

        Schema::create('assessment_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('attempt_id')->constrained('assessment_attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('assessment_questions')->cascadeOnDelete();
            $table->json('answer_json')->nullable();
            $table->decimal('score_awarded', 6, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->timestamps();

            $table->unique(['attempt_id', 'question_id']);
            $table->index(['school_id', 'question_id']);
        });

        // One mark per student per assessment, entered for paper exams or
        // filled from the marked online attempt. Results are calculated from these.
        Schema::create('assessment_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->decimal('score', 7, 2)->nullable();
            $table->boolean('is_absent')->default(false);
            $table->string('remark')->nullable();
            $table->foreignId('entered_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamps();

            $table->unique(['assessment_id', 'student_id']);
            $table->index(['school_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_marks');
        Schema::dropIfExists('assessment_answers');
        Schema::dropIfExists('assessment_attempts');
        Schema::dropIfExists('assessment_questions');
        Schema::dropIfExists('assessments');
    }
};
