<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Phase 47: trying questions again from "My mistakes", and the
        // reminder sent before a subscription ends.
        Schema::create('academy_question_retries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academy_question_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('chosen_option');
            $table->boolean('is_correct');
            $table->timestamps();

            $table->index(['user_id', 'academy_question_id'], 'academy_question_retries_user');
        });

        Schema::table('academy_subscriptions', function (Blueprint $table) {
            $table->timestamp('reminded_at')->nullable()->after('cancelled_at');
        });
    }

    public function down(): void
    {
        Schema::table('academy_subscriptions', function (Blueprint $table) {
            $table->dropColumn('reminded_at');
        });
        Schema::dropIfExists('academy_question_retries');
    }
};
