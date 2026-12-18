<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Phase 49: the national exam dates Nataye sets, and each student's
        // chosen exam and weekly goal.
        Schema::create('academy_exam_dates', function (Blueprint $table) {
            $table->id();
            $table->string('exam_level', 20)->unique();
            $table->date('exam_on');
            $table->string('label', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('academy_study_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('exam_level', 20);
            $table->unsignedTinyInteger('weekly_goal')->default(5);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_study_plans');
        Schema::dropIfExists('academy_exam_dates');
    }
};
