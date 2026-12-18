<?php

use Database\Seeders\AccessSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The visitor log at reception (Phase 43).
        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('full_name', 120);
            $table->string('phone', 30)->nullable();
            $table->string('organisation', 120)->nullable();
            $table->string('purpose', 20);
            $table->foreignId('host_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->string('visiting', 120)->nullable();
            $table->string('badge', 20)->nullable();
            $table->boolean('id_checked')->default(false);
            $table->string('note', 200)->nullable();
            $table->timestamp('signed_in_at');
            $table->timestamp('signed_out_at')->nullable();
            $table->foreignId('signed_in_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->foreignId('signed_out_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'signed_in_at']);
            $table->index(['school_id', 'signed_out_at']);
        });

        // Adds visitors.manage to the permission list and the Registrar role.
        (new AccessSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('visitors');
    }
};
