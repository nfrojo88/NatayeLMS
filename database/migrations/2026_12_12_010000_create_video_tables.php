<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Group 13 — Video library (Blueprint §6.10, §7). School-owned videos,
 * either uploaded to private storage or embedded from YouTube, with
 * learning metadata, watch progress and viewer reports.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            // The owning school (Blueprint: owner_school_id). Platform-wide
            // public videos are not part of this release.
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('video_provider', 20);          // upload | youtube
            $table->string('provider_video_id', 64)->nullable();
            $table->string('storage_key')->nullable();
            $table->string('original_filename')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('language_code', 10)->nullable();
            $table->string('visibility', 20)->default('school'); // private | school
            $table->string('status', 20)->default('draft');      // draft | published | blocked
            $table->string('blocked_reason')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'status', 'visibility']);
        });

        Schema::create('video_learning_metadata', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('video_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('grade_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->string('topic')->nullable();
            $table->string('curriculum_reference')->nullable();

            $table->index(['school_id', 'subject_id', 'grade_id']);
        });

        Schema::create('video_watch_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('last_position_seconds')->default(0);
            $table->boolean('completed')->default(false);
            $table->timestamp('last_watched_at')->nullable();
            $table->timestamps();

            $table->unique(['video_id', 'user_id']);
        });

        Schema::create('video_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reported_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 30);   // inappropriate | inaccurate | copyright | other
            $table->text('details')->nullable();
            $table->string('status', 20)->default('open'); // open | blocked | dismissed
            $table->foreignId('resolved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->string('resolution_note')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'status']);
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->foreign('video_id')->references('id')->on('videos')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->dropForeign(['video_id']);
        });
        Schema::dropIfExists('video_reports');
        Schema::dropIfExists('video_watch_progress');
        Schema::dropIfExists('video_learning_metadata');
        Schema::dropIfExists('videos');
    }
};
