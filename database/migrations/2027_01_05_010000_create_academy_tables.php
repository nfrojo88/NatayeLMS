<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nataye Academy (Phase 45): courses and videos that Nataye itself
        // publishes for every school, opened by a school or family subscription.
        // These tables belong to the platform, not to one school.
        Schema::create('academy_courses', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('exam_level', 20);
            $table->string('subject', 60);
            $table->string('language_code', 5)->default('en');
            $table->boolean('is_free')->default(false);
            $table->boolean('is_published')->default(false);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_published', 'exam_level', 'subject']);
        });

        Schema::create('academy_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academy_course_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->text('body')->nullable();
            $table->string('video_provider', 20)->nullable();
            $table->string('provider_video_id', 20)->nullable();
            $table->string('storage_key')->nullable();
            $table->string('original_filename')->nullable();
            $table->string('mime_type', 30)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->unsignedSmallInteger('sequence')->default(1);
            $table->boolean('is_free')->default(false);
            $table->timestamps();

            $table->index(['academy_course_id', 'sequence']);
        });

        Schema::create('academy_lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academy_lesson_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('completed_at');
            $table->timestamps();

            $table->unique(['academy_lesson_id', 'user_id']);
        });

        Schema::create('academy_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('audience', 10);
            $table->unsignedSmallInteger('months');
            $table->unsignedInteger('price_birr');
            $table->string('description', 200)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('academy_access_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('academy_plan_id')->constrained()->restrictOnDelete();
            $table->string('batch', 60);
            $table->date('expires_on')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->foreignId('used_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['batch']);
        });

        Schema::create('academy_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('audience', 10);
            $table->foreignId('school_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('academy_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('source', 10);
            $table->foreignId('academy_access_code_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note', 200)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'ends_on']);
            $table->index(['user_id', 'ends_on']);
        });

        Schema::create('academy_subscription_requests', function (Blueprint $table) {
            $table->id();
            $table->string('audience', 10);
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('academy_plan_id')->constrained()->restrictOnDelete();
            $table->string('phone', 30);
            $table->string('payment_reference', 60)->nullable();
            $table->string('note', 300)->nullable();
            $table->string('status', 10)->default('pending');
            $table->string('decision_note', 300)->nullable();
            $table->foreignId('academy_subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('decided_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_subscription_requests');
        Schema::dropIfExists('academy_subscriptions');
        Schema::dropIfExists('academy_access_codes');
        Schema::dropIfExists('academy_plans');
        Schema::dropIfExists('academy_lesson_progress');
        Schema::dropIfExists('academy_lessons');
        Schema::dropIfExists('academy_courses');
    }
};
