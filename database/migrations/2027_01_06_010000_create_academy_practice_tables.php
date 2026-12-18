<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nataye Academy exam practice (Phase 46): question sets by topic,
        // timed mock exams and past national exam papers.
        Schema::create('academy_question_sets', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 12);
            $table->string('exam_level', 20);
            $table->string('subject', 60);
            $table->string('title', 150);
            $table->string('unit', 100)->nullable();
            $table->string('year', 20)->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->text('instructions')->nullable();
            $table->boolean('is_free')->default(false);
            $table->boolean('is_published')->default(false);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_published', 'kind', 'exam_level', 'subject'], 'academy_question_sets_listing');
        });

        Schema::create('academy_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academy_question_set_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->text('body');
            $table->json('options');
            $table->unsignedTinyInteger('correct_option');
            $table->text('explanation')->nullable();
            $table->timestamps();

            $table->index(['academy_question_set_id', 'sequence']);
        });

        Schema::create('academy_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academy_question_set_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('deadline_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedSmallInteger('score')->nullable();
            $table->unsignedSmallInteger('total');
            $table->timestamps();

            $table->index(['user_id', 'academy_question_set_id']);
        });

        Schema::create('academy_attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academy_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academy_question_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('chosen_option')->nullable();
            $table->boolean('is_correct');
            $table->timestamps();

            $table->unique(['academy_attempt_id', 'academy_question_id'], 'academy_attempt_answers_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_attempt_answers');
        Schema::dropIfExists('academy_attempts');
        Schema::dropIfExists('academy_questions');
        Schema::dropIfExists('academy_question_sets');
    }
};
