<?php

use Database\Seeders\AccessSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Shared rooms staff can book, such as a lab or the hall (Phase 44).
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('name', 50);
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->string('description', 200)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['school_id', 'name']);
        });

        Schema::create('room_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('membership_id')->constrained('school_memberships')->cascadeOnDelete();
            $table->foreignId('section_id')->nullable()->constrained()->nullOnDelete();
            $table->date('booked_on');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('purpose', 120);
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->string('cancel_reason', 200)->nullable();
            $table->timestamps();

            $table->index(['school_id', 'room_id', 'booked_on']);
            $table->index(['school_id', 'membership_id', 'booked_on']);
        });

        // Adds rooms.manage to the permission list and the Academic Director role.
        (new AccessSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('room_bookings');
        Schema::dropIfExists('rooms');
    }
};
