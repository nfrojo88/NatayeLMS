<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The school calendar: holidays, closures, exam periods and events (Phase 10).
        Schema::create('school_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('category', 20);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('audience', 20)->default('everyone');
            $table->foreignId('created_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'starts_on']);
            $table->index(['school_id', 'ends_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_events');
    }
};
