<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Seed tetap 13 rumpun (docs/07). Nama `id` diturunkan dari slug (keputusan pemilik, 2026-12-05);
 * `en` kosong sampai dikurasi. Baris yang sudah ada tidak ditimpa agar hasil kurasi tidak hilang.
 */
class BranchSeeder extends Seeder
{
    public const SLUGS = [
        'relativitas-umum', 'mekanika-kuantum', 'mekanika-klasik', 'termodinamika-statistik',
        'elektromagnetik-optik', 'relativitas-khusus', 'medan-kuantum-model-standar', 'atom-nuklir-partikel',
        'zat-mampat', 'kosmologi-astrofisika', 'kandidat-penyatuan', 'matematika-penopang', 'teori-terbantah',
    ];

    /** Rumpun berbobot 0 di komponen R Indeks ToE (docs/07). */
    public const ZERO_WEIGHT = ['matematika-penopang', 'kandidat-penyatuan', 'teori-terbantah'];

    public function run(): void
    {
        foreach (self::SLUGS as $order => $slug) {
            Branch::firstOrCreate(['slug' => $slug], [
                'name' => ['id' => Str::ucfirst(str_replace('-', ' ', $slug)), 'en' => null],
                'weight' => in_array($slug, self::ZERO_WEIGHT, true) ? 0 : 1,
                'sort_order' => $order,
            ]);
        }
    }
}
