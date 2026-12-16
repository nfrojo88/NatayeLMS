<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The homeroom (class) teacher in charge of a section (Phase 26).
        Schema::table('sections', function (Blueprint $table) {
            $table->foreignId('homeroom_membership_id')->nullable()->after('room')
                ->constrained('school_memberships')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->dropConstrainedForeignId('homeroom_membership_id');
        });
    }
};
