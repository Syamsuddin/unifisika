<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Tabel tokoh, media, dan wilayah berlaku (docs/07). Dibuat lebih awal di slice admin F-05 karena form
// teori memuat tab rezim dan tokoh (keputusan pemilik 2026-12-05); unggah media tetap F-04, view rezim F-10.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('path', 255);
            $table->string('mime', 60);
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->string('license', 80);
            $table->string('attribution', 255);
            $table->string('source_url', 500);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('name', 160);
            $table->smallInteger('born_year')->nullable();
            $table->smallInteger('died_year')->nullable();
            $table->string('country', 80)->nullable();
            $table->json('bio')->nullable();
            $table->foreignId('photo_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('theory_person', function (Blueprint $table) {
            $table->foreignId('theory_id')->constrained('theories')->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->enum('role', ['founder', 'contributor', 'tester', 'critic'])->default('founder');
            $table->smallInteger('sort_order')->default(0);

            $table->primary(['theory_id', 'person_id']);
        });

        Schema::create('regimes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('theory_id')->constrained('theories')->cascadeOnDelete();
            $table->enum('axis', ['length_m', 'energy_ev', 'speed_c', 'gravity_phi']);
            $table->decimal('min_exp', 6, 2);
            $table->decimal('max_exp', 6, 2);
            $table->boolean('tested');
            $table->boolean('fuzzy')->default(true);
            $table->json('note')->nullable();
        });

        DB::statement('ALTER TABLE regimes ADD CONSTRAINT regimes_max_gte_min CHECK (max_exp >= min_exp)');
    }

    public function down(): void
    {
        Schema::dropIfExists('regimes');
        Schema::dropIfExists('theory_person');
        Schema::dropIfExists('people');
        Schema::dropIfExists('media');
    }
};
