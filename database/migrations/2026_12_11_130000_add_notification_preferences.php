<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Group 14 — Notification preferences (Blueprint §5.3 J). Kept per school
 * membership: {"email": {"<kind>": false}}. In-app notifications are
 * always kept; only email can be turned off.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_memberships', function (Blueprint $table) {
            $table->json('notification_preferences_json')->nullable()->after('joined_at');
        });
    }

    public function down(): void
    {
        Schema::table('school_memberships', function (Blueprint $table) {
            $table->dropColumn('notification_preferences_json');
        });
    }
};
