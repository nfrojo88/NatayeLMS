<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Phase 50: a certificate for finishing every lesson of an academy course.
        Schema::create('academy_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academy_course_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20)->unique();
            $table->string('student_name', 150);
            $table->string('course_title', 150);
            $table->unsignedSmallInteger('lessons');
            $table->timestamp('issued_at');
            $table->timestamps();

            $table->unique(['user_id', 'academy_course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_certificates');
    }
};
