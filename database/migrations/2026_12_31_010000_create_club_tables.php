<?php

use Database\Seeders\AccessSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Clubs and activities (Phase 40).
        Schema::create('clubs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->string('meets', 150)->nullable();
            $table->foreignId('leader_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->boolean('open_to_join')->default(true);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'name']);
        });

        Schema::create('club_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('club_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('added_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['club_id', 'student_id']);
        });

        Schema::create('club_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('club_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->foreignId('posted_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamps();

            $table->index(['club_id', 'created_at']);
        });

        // Adds clubs.manage to the permission list and the Academic Director role.
        (new AccessSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('club_notices');
        Schema::dropIfExists('club_members');
        Schema::dropIfExists('clubs');
    }
};
