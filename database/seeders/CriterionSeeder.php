<?php

namespace Database\Seeders;

use App\Models\Criterion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Seed tetap 13 syarat ToE (docs/07 §Seed tetap). Nama `id` disalin dari dokumen itu; `en` kosong sampai
 * dikurasi (preseden BranchSeeder). Baris yang sudah ada tidak ditimpa agar hasil kurasi tidak hilang.
 * Bobot tiap syarat bukan kolom: profil hidup di docs/06 P5.
 */
class CriterionSeeder extends Seeder
{
    /** kode => [nama id, lapis, skala] */
    public const CRITERIA = [
        'S01' => ['singularitas', 2, 'evidence'],
        'S02' => ['entropi lubang hitam dan paradoks informasi', 2, 'evidence'],
        'S03' => ['ruang-waktu skala Planck dan masalah waktu', 2, 'evidence'],
        'S04' => ['nilai konstanta kosmologi', 2, 'evidence'],
        'S05' => ['materi gelap', 2, 'evidence'],
        'S06' => ['asimetri materi–antimateri', 2, 'evidence'],
        'S07' => ['massa neutrino', 2, 'evidence'],
        'S08' => ['tanpa parameter bebas', 3, 'fraction'],
        'S09' => ['unik', 3, 'evidence'],
        'S10' => ['kondisi awal alam semesta', 3, 'evidence'],
        'S11' => ['masalah pengukuran', 3, 'evidence'],
        'S12' => ['jumlah dimensi ruang', 3, 'evidence'],
        'S13' => ['gravitasi dikuantisasi', 3, 'binary'],
    ];

    public function run(): void
    {
        $order = 0;
        foreach (self::CRITERIA as $code => [$name, $layer, $scale]) {
            Criterion::firstOrCreate(['code' => $code], [
                'name' => ['id' => Str::ucfirst($name), 'en' => null],
                'layer' => $layer,
                'scale' => $scale,
                'sort_order' => $order++,
            ]);
        }
    }
}
