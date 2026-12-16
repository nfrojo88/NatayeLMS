<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What was taught in a class on a day, and the homework (Phase 25).
        Schema::create('class_diary_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_offering_id')->constrained()->cascadeOnDelete();
            $table->date('entry_date');
            $table->string('topic', 200);
            $table->text('notes')->nullable();
            $table->text('homework')->nullable();
            $table->foreignId('written_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamps();

            $table->unique(['class_offering_id', 'entry_date']);
            $table->index(['school_id', 'entry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_diary_entries');
    }
};
