<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Syarat ToE dan skor capaian per teori (docs/07 criteria, candidate_scores; F-13). Hanya menambah tabel.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('criteria', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->json('name');
            $table->tinyInteger('layer');
            $table->enum('scale', ['evidence', 'fraction', 'binary'])->default('evidence');
            $table->foreignId('open_problem_id')->nullable()->constrained('open_problems')->nullOnDelete();
            $table->smallInteger('sort_order')->nullable();
        });

        Schema::create('candidate_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('theory_id')->constrained('theories')->cascadeOnDelete();
            $table->foreignId('criterion_id')->constrained('criteria')->cascadeOnDelete();
            $table->decimal('achievement', 3, 2)->default(1);
            $table->enum('basis', ['author_claim', 'independent', 'experimental'])->default('author_claim');
            $table->foreignId('source_id')->nullable()->constrained('sources')->nullOnDelete();
            $table->json('note')->nullable();
            $table->timestamps();

            $table->unique(['theory_id', 'criterion_id']);
        });

        DB::statement('ALTER TABLE candidate_scores ADD CONSTRAINT candidate_scores_achievement_range CHECK (achievement >= 0 AND achievement <= 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_scores');
        Schema::dropIfExists('criteria');
    }
};
