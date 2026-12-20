<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 56: the weekly summary for families. Assessments remember when
 * their marks were released, and each child's summary is sent once a week.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            $table->timestamp('published_at')->nullable()->after('status');
        });
        DB::table('assessments')->where('status', 'published')->update(['published_at' => DB::raw('updated_at')]);

        Schema::create('weekly_summary_sends', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('week_start');
            $table->unsignedSmallInteger('recipients')->default(0);
            $table->timestamp('sent_at');
            $table->timestamps();
            $table->unique(['student_id', 'week_start']);
            $table->index(['school_id', 'week_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_summary_sends');
        Schema::table('assessments', fn (Blueprint $table) => $table->dropColumn('published_at'));
    }
};
