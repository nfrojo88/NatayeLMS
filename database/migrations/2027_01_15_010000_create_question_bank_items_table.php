<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 57: the school question bank. Teachers keep questions by subject,
 * grade and topic and copy them into online quizzes; a quiz question
 * remembers the bank item it came from so results can be counted per item.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_bank_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('grade_id')->nullable()->constrained()->nullOnDelete();
            $table->string('topic', 120)->nullable();
            $table->string('difficulty', 10)->nullable();
            $table->string('question_type', 20);
            $table->text('question_text');
            $table->decimal('points', 6, 2)->default(1);
            $table->json('options_json')->nullable();
            $table->json('answer_key_json')->nullable();
            $table->text('explanation')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['school_id', 'subject_id', 'grade_id', 'topic']);
        });

        Schema::table('assessment_questions', function (Blueprint $table) {
            $table->foreignId('bank_item_id')->nullable()->after('assessment_id')
                ->constrained('question_bank_items')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('assessment_questions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bank_item_id');
        });
        Schema::dropIfExists('question_bank_items');
    }
};
