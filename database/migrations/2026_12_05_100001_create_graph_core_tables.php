<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Tabel inti graf (docs/07): rumpun, teori, persamaan, eksperimen, masalah terbuka, variabel,
// relasi teori→teori, dan pivot tepinya.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->json('name');
            $table->decimal('weight', 4, 2)->default(1);
            $table->smallInteger('sort_order')->default(0);
        });

        Schema::create('theories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->string('slug', 120)->unique();
            $table->json('name');
            $table->json('summary');
            $table->json('problem')->nullable();
            $table->json('idea')->nullable();
            $table->json('postulates')->nullable();
            $table->json('gap')->nullable();
            $table->string('year_label', 60)->nullable();
            $table->smallInteger('year_sort')->nullable()->index();
            $table->enum('category', ['math', 'classical', 'old_quantum', 'core', 'extension']);
            $table->enum('pillar', ['gr', 'qm', 'shared'])->nullable()->index();
            $table->enum('evidence_status', ['established', 'partial', 'speculative', 'refuted'])->default('established');
            $table->boolean('is_candidate')->default(false);
            $table->boolean('is_framework_root')->default(false);
            $table->smallInteger('map_col')->nullable();
            $table->smallInteger('map_row')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('equations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('theory_id')->constrained('theories')->cascadeOnDelete();
            $table->json('name')->nullable();
            $table->text('latex');
            $table->json('note')->nullable();
            $table->smallInteger('sort_order')->default(0);
        });

        Schema::create('variables', function (Blueprint $table) {
            $table->id();
            // Peka huruf besar-kecil: seed memakai slug seperti G dan g untuk variabel yang berbeda.
            $table->string('slug', 60)->collation('utf8mb4_bin')->unique();
            $table->string('symbol', 40);
            $table->json('name');
            $table->string('unit', 80);
            $table->string('dimension', 60);
            $table->string('value', 120)->nullable();
            $table->enum('kind', ['constant', 'quantity', 'tensor', 'operator', 'dimensionless']);
            $table->boolean('is_generic')->default(false);
            $table->json('evolution')->nullable();
            $table->timestamps();
        });

        Schema::create('theory_variable', function (Blueprint $table) {
            $table->foreignId('theory_id')->constrained('theories')->cascadeOnDelete();
            $table->foreignId('variable_id')->constrained('variables')->cascadeOnDelete();
            $table->json('note')->nullable();
            $table->smallInteger('sort_order')->default(0);

            $table->primary(['theory_id', 'variable_id']);
        });

        Schema::create('experiments', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->json('name');
            $table->json('summary')->nullable();
            $table->json('result')->nullable();
            $table->string('precision', 120)->nullable();
            $table->string('year_label', 60)->nullable();
            $table->smallInteger('year_sort')->nullable()->index();
            $table->enum('pillar', ['gr', 'qm', 'shared'])->nullable();
            $table->smallInteger('map_col')->nullable();
            $table->smallInteger('map_row')->nullable();
            $table->timestamps();
        });

        Schema::create('experiment_theory', function (Blueprint $table) {
            $table->foreignId('experiment_id')->constrained('experiments')->cascadeOnDelete();
            $table->foreignId('theory_id')->constrained('theories')->cascadeOnDelete();
            $table->enum('outcome', ['tests', 'refutes', 'motivates', 'enabled_by']);
            $table->json('label')->nullable();

            $table->primary(['experiment_id', 'theory_id', 'outcome']);
        });

        Schema::create('open_problems', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->json('name');
            $table->json('description');
            $table->enum('severity', ['low', 'medium', 'high'])->default('medium');
            $table->enum('status', ['open', 'partly_resolved', 'resolved'])->default('open');
            $table->smallInteger('map_col')->nullable();
            $table->smallInteger('map_row')->nullable();
            $table->timestamps();
        });

        Schema::create('problem_theory', function (Blueprint $table) {
            $table->foreignId('problem_id')->constrained('open_problems')->cascadeOnDelete();
            $table->foreignId('theory_id')->constrained('theories')->cascadeOnDelete();
            $table->enum('role', ['involves', 'addresses'])->default('involves');
            $table->json('label')->nullable();

            $table->primary(['problem_id', 'theory_id', 'role']);
        });

        Schema::create('relations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_theory_id')->constrained('theories')->cascadeOnDelete();
            $table->foreignId('to_theory_id')->constrained('theories')->cascadeOnDelete();
            $table->enum('type', ['inherits', 'math_prerequisite', 'challenges', 'limit_of', 'unifies', 'conflicts_with']);
            $table->json('label')->nullable();
            $table->enum('basis', ['author_claim', 'independent', 'experimental'])->nullable();
            $table->timestamps();

            $table->unique(['from_theory_id', 'to_theory_id', 'type']);
        });

        DB::statement('ALTER TABLE relations ADD CONSTRAINT relations_from_not_to CHECK (from_theory_id <> to_theory_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('relations');
        Schema::dropIfExists('problem_theory');
        Schema::dropIfExists('open_problems');
        Schema::dropIfExists('experiment_theory');
        Schema::dropIfExists('experiments');
        Schema::dropIfExists('theory_variable');
        Schema::dropIfExists('variables');
        Schema::dropIfExists('equations');
        Schema::dropIfExists('theories');
        Schema::dropIfExists('branches');
    }
};
