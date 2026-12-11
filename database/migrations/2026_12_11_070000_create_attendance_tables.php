<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Group 07 — Attendance (Blueprint §6.5).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_offering_id')->constrained()->restrictOnDelete();
            $table->date('attendance_date');
            // NOT NULL so the unique key below also holds for unlabelled sessions (Build Plan §5).
            $table->string('session_label', 50)->default('');
            $table->string('status', 20)->default('draft');
            $table->foreignId('recorded_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['class_offering_id', 'attendance_date', 'session_label'], 'attendance_sessions_offering_date_label_unique');
            $table->index(['school_id', 'attendance_date']);
            $table->index(['school_id', 'status']);
        });

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('attendance_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->string('status', 20);
            $table->unsignedSmallInteger('minutes_late')->nullable();
            $table->string('remarks')->nullable();
            $table->foreignId('marked_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamps();

            $table->unique(['attendance_session_id', 'student_id']);
            $table->index(['school_id', 'student_id']);
        });

        Schema::create('attendance_change_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('attendance_record_id')->constrained()->cascadeOnDelete();
            $table->string('old_status', 20);
            $table->string('new_status', 20);
            $table->string('reason');
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('changed_at')->useCurrent();

            $table->index(['school_id', 'attendance_record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_change_logs');
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('attendance_sessions');
    }
};
