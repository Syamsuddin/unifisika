<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Gambar teori (docs/07 theories.image_media_id; Mode Pembaruan, keputusan pemilik 2026-12-17): satu gambar
// berlisensi per teori dari tabel media, seperti foto tokoh. Kolom baru NULL-able; kolom lama tidak diubah.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('theories', function (Blueprint $table) {
            $table->foreignId('image_media_id')->nullable()->after('map_row')->constrained('media')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('theories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('image_media_id');
        });
    }
};
