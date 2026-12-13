<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Profil tokoh diperluas (docs/07 people; Mode Pembaruan, keputusan pemilik 2026-12-13): biodata, riwayat akademik,
// kontribusi dwibahasa, penghargaan, dan tautan identitas. Kolom lama tidak diubah; semua kolom baru NULL-able.
return new class extends Migration
{
    private const COLUMNS = [
        'full_name', 'birth_date', 'death_date', 'birth_place', 'fields', 'contributions',
        'affiliations', 'education', 'doctoral_advisors', 'awards', 'website_url', 'wikidata_qid',
    ];

    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->string('full_name', 200)->nullable()->after('name');
            $table->date('birth_date')->nullable()->after('died_year');
            $table->date('death_date')->nullable()->after('birth_date');
            $table->string('birth_place', 160)->nullable()->after('death_date');
            $table->json('fields')->nullable()->after('bio');
            $table->json('contributions')->nullable()->after('fields');
            $table->json('affiliations')->nullable()->after('contributions');
            $table->json('education')->nullable()->after('affiliations');
            $table->json('doctoral_advisors')->nullable()->after('education');
            $table->json('awards')->nullable()->after('doctoral_advisors');
            $table->string('website_url', 500)->nullable()->after('awards');
            $table->string('wikidata_qid', 20)->nullable()->after('website_url');
        });
    }

    public function down(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->dropColumn(self::COLUMNS);
        });
    }
};
