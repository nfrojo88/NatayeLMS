<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Group 11 — Grading scales, results and report cards (Blueprint §6.8).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grading_scales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->boolean('is_default')->default(false);
            // At most one default scale per school.
            $table->unsignedTinyInteger('default_key')->nullable()->storedAs('IF(is_default, 1, NULL)');
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['school_id', 'default_key']);
            $table->unique(['school_id', 'name']);
        });

        Schema::create('grading_scale_bands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('grading_scale_id')->constrained()->cascadeOnDelete();
            $table->string('label', 20);
            $table->decimal('min_percent', 5, 2);
            $table->decimal('max_percent', 5, 2);
            $table->decimal('grade_point', 4, 2)->nullable();
            $table->string('remark')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'grading_scale_id', 'min_percent'], 'grading_scale_bands_scale_index');
        });

        Schema::create('student_subject_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_offering_id')->constrained()->restrictOnDelete();
            $table->foreignId('term_id')->constrained()->restrictOnDelete();
            $table->decimal('raw_score', 8, 2);
            $table->decimal('maximum_score', 8, 2);
            $table->decimal('percentage', 5, 2);
            $table->string('grade_label', 20)->nullable();
            $table->string('teacher_remark')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('calculated_at');
            $table->foreignId('approved_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'class_offering_id', 'term_id'], 'student_subject_results_unique');
            $table->index(['school_id', 'class_offering_id', 'term_id'], 'student_subject_results_offering_term_index');
        });

        Schema::create('report_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('term_id')->constrained()->restrictOnDelete();
            $table->foreignId('section_id')->nullable()->constrained()->nullOnDelete();
            // generating → ready → published; "failed" when the PDF could not be made.
            $table->string('status', 20)->default('generating');
            $table->string('storage_key')->nullable();
            $table->json('summary_json')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'term_id']);
            $table->index(['school_id', 'term_id', 'status']);
        });

        Schema::create('report_card_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('report_card_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->decimal('score', 5, 2);
            $table->string('grade_label', 20)->nullable();
            $table->string('remark')->nullable();

            $table->index(['school_id', 'report_card_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_card_items');
        Schema::dropIfExists('report_cards');
        Schema::dropIfExists('student_subject_results');
        Schema::dropIfExists('grading_scale_bands');
        Schema::dropIfExists('grading_scales');
    }
};
