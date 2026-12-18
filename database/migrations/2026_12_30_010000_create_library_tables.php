<?php

use Database\Seeders\AccessSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The school library: books and loans to students (Phase 39).
        Schema::create('library_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('title', 200);
            $table->string('author', 150)->nullable();
            $table->string('isbn', 20)->nullable();
            $table->string('category', 60)->nullable();
            $table->string('shelf', 30)->nullable();
            $table->unsignedSmallInteger('copies');
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('added_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'title']);
        });

        Schema::create('library_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('library_book_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('lent_on');
            $table->date('due_on');
            $table->date('returned_on')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->foreignId('lent_by_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->foreignId('returned_to_membership_id')->nullable()->constrained('school_memberships')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'returned_on', 'due_on']);
        });

        // Adds library.manage to the permission list and the Registrar role.
        (new AccessSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('library_loans');
        Schema::dropIfExists('library_books');
    }
};
