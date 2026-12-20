<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Online applications from families who want a place (Phase 52).
        Schema::create('admission_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('reference', 12);
            $table->foreignId('grade_id')->constrained()->restrictOnDelete();
            $table->string('child_first_name', 100);
            $table->string('child_middle_name', 100)->nullable();
            $table->string('child_last_name', 100);
            $table->date('date_of_birth');
            $table->string('gender', 20)->nullable();
            $table->string('previous_school', 150)->nullable();
            $table->string('guardian_name', 255);
            $table->string('relationship', 50);
            $table->string('phone', 32);
            $table->string('email', 255)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('submitted');
            $table->dateTime('interview_at')->nullable();
            $table->string('interview_note', 255)->nullable();
            $table->string('decision_note', 500)->nullable();
            $table->text('staff_note')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('decided_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'reference']);
            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_applications');
    }
};
