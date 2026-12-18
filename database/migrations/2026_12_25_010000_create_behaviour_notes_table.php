<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Praise and concerns recorded by teachers about a student (Phase 34).
        Schema::create('behaviour_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('class_offering_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20);
            $table->string('category', 30);
            $table->date('noted_on');
            $table->text('note');
            $table->boolean('shared_with_family')->default(false);
            $table->foreignId('written_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'student_id', 'noted_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('behaviour_notes');
    }
};
