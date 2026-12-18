<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // When the evening-before reminder for a test was sent (Phase 32).
        Schema::table('assessments', function (Blueprint $table) {
            $table->timestamp('reminded_at')->nullable()->after('closes_at');
        });
    }

    public function down(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            $table->dropColumn('reminded_at');
        });
    }
};
