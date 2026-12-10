<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Antrean tinjauan (docs/07 proposals F-17, intake_batches F-15/F-16). `intake_batches` dibuat lebih dulu
 * karena `proposals.batch_id` merujuknya; FK `revisions.proposal_id` (disiapkan migrasi provenance) dipasang di sini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intake_batches', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['ai', 'json']);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('provider', 40)->nullable();
            $table->string('model', 80)->nullable();
            $table->json('scope')->nullable();
            $table->enum('status', ['queued', 'running', 'done', 'failed'])->default('queued');
            $table->json('stats')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });

        Schema::create('proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->nullable()->constrained('intake_batches')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('action', ['create', 'update', 'delete']);
            $table->string('subject_type', 40);
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('payload');
            $table->json('source_refs')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('review_note', 500)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('revisions', function (Blueprint $table) {
            $table->foreign('proposal_id')->references('id')->on('proposals')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('revisions', function (Blueprint $table) {
            $table->dropForeign(['proposal_id']);
        });
        Schema::dropIfExists('proposals');
        Schema::dropIfExists('intake_batches');
    }
};
