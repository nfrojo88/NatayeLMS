<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Permission slips for trips and events, answered by guardians (Phase 37).
        Schema::create('consent_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->text('details');
            $table->date('event_date');
            $table->date('respond_by');
            $table->boolean('closed')->default(false);
            $table->timestamp('reminded_at')->nullable();
            $table->foreignId('created_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'event_date']);
        });

        Schema::create('consent_request_sections', function (Blueprint $table) {
            $table->foreignId('consent_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->primary(['consent_request_id', 'section_id']);
        });

        Schema::create('consent_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('consent_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->boolean('agreed');
            $table->string('note', 300)->nullable();
            $table->foreignId('responded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['consent_request_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consent_responses');
        Schema::dropIfExists('consent_request_sections');
        Schema::dropIfExists('consent_requests');
    }
};
