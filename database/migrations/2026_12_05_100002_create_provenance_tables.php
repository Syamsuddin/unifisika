<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Asal-usul isi (docs/07, F-21): sumber, klaim per isian, dan riwayat revisi.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->string('title', 300);
            $table->string('authors', 300)->nullable();
            $table->smallInteger('year')->nullable();
            $table->string('url', 500)->nullable();
            $table->enum('kind', ['paper', 'book', 'web', 'other'])->default('web');
            $table->timestamps();
        });

        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            $table->string('subject_type', 40);
            $table->unsignedBigInteger('subject_id');
            $table->string('field', 60);
            $table->enum('locale', ['id', 'en'])->nullable();
            $table->enum('origin', ['ai', 'web', 'admin', 'user']);
            $table->enum('confidence', ['low', 'medium', 'high'])->default('medium');
            $table->enum('review_status', ['unverified', 'sourced', 'verified'])->default('unverified');
            $table->foreignId('source_id')->nullable()->constrained('sources')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['subject_type', 'subject_id', 'field', 'locale']);
        });

        Schema::create('revisions', function (Blueprint $table) {
            $table->id();
            $table->string('subject_type', 40);
            $table->unsignedBigInteger('subject_id');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // FK ke proposals (SET NULL) ditambahkan oleh migrasi F-17 yang membuat tabel proposals.
            $table->unsignedBigInteger('proposal_id')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revisions');
        Schema::dropIfExists('claims');
        Schema::dropIfExists('sources');
    }
};
