<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 54: short checks at the end of lessons, and timed online quizzes
 * with saved answers, shuffled questions and explanations.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->text('question_text');
            $table->json('options_json');
            $table->unsignedTinyInteger('correct_option');
            $table->text('explanation')->nullable();
            $table->unsignedInteger('sequence')->default(1);
            $table->timestamps();
            $table->index(['school_id', 'lesson_id', 'sequence']);
        });

        Schema::create('lesson_check_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('score');
            $table->unsignedSmallInteger('total');
            $table->unsignedSmallInteger('best_score');
            $table->unsignedSmallInteger('attempts')->default(1);
            // The latest answers, keyed by question id: chosen option index.
            $table->json('answers_json');
            $table->timestamp('passed_at')->nullable();
            $table->timestamp('last_taken_at');
            $table->timestamps();
            $table->unique(['lesson_id', 'student_id']);
            $table->index(['school_id', 'student_id']);
        });

        Schema::table('assessments', function (Blueprint $table) {
            $table->unsignedSmallInteger('time_limit_minutes')->nullable()->after('closes_at');
            $table->boolean('shuffle_questions')->default(false)->after('time_limit_minutes');
            $table->boolean('reveal_answers')->default(true)->after('shuffle_questions');
        });

        Schema::table('assessment_questions', function (Blueprint $table) {
            $table->text('explanation')->nullable()->after('answer_key_json');
        });

        Schema::table('assessment_attempts', function (Blueprint $table) {
            $table->timestamp('deadline_at')->nullable()->after('started_at');
            $table->timestamp('saved_at')->nullable()->after('deadline_at');
        });
    }

    public function down(): void
    {
        Schema::table('assessment_attempts', fn (Blueprint $table) => $table->dropColumn(['deadline_at', 'saved_at']));
        Schema::table('assessment_questions', fn (Blueprint $table) => $table->dropColumn('explanation'));
        Schema::table('assessments', fn (Blueprint $table) => $table->dropColumn(['time_limit_minutes', 'shuffle_questions', 'reveal_answers']));
        Schema::dropIfExists('lesson_check_results');
        Schema::dropIfExists('lesson_questions');
    }
};
