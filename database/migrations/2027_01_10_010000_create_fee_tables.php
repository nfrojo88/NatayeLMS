<?php

use Database\Seeders\AccessSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // School fees: charges, the bill each student gets, and payments (Phase 51).
        Schema::create('fee_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('grade_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->unsignedInteger('amount_birr');
            $table->date('due_on');
            $table->foreignId('created_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'academic_year_id', 'due_on']);
        });

        Schema::create('fee_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('fee_charge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount_birr');
            $table->unsignedInteger('discount_birr')->default(0);
            $table->string('discount_reason', 150)->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();

            $table->unique(['fee_charge_id', 'student_id']);
            $table->index(['school_id', 'student_id']);
        });

        Schema::create('fee_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('receipt_number');
            $table->unsignedInteger('amount_birr');
            $table->string('method', 20);
            $table->string('reference', 100)->nullable();
            $table->date('paid_on');
            $table->string('note', 200)->nullable();
            $table->foreignId('recorded_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason', 200)->nullable();
            $table->foreignId('voided_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'receipt_number']);
            $table->index(['school_id', 'paid_on']);
            $table->index(['school_id', 'student_id']);
        });

        // Adds fees.manage and the Accountant role.
        (new AccessSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_payments');
        Schema::dropIfExists('fee_bills');
        Schema::dropIfExists('fee_charges');
    }
};
