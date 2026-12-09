<?php

/*
 * Parameter Indeks ToE. Rumah tunggal rumus dan nilai bawaannya: docs/06_BUSINESS_PROCESS.md §P5.
 * Nilai di sini hanya salinan tabel "Parameter bawaan" itu; riwayat perubahan bobot tercatat di git
 * (docs/08_ARCHITECTURE.md), bukan di basis data.
 */

$inti = [
    'S01' => 1, 'S02' => 1, 'S03' => 1, 'S04' => 1,
    'S05' => 0, 'S06' => 0, 'S07' => 0, 'S08' => 0, 'S09' => 0,
    'S10' => 0, 'S11' => 0, 'S12' => 0, 'S13' => 0,
];

return [
    'alpha' => 0.5,
    'beta' => 0.5,

    // Bobot tingkat bukti; `relations.basis` NULL diperlakukan author_claim (docs/07).
    'basis_weight_r' => ['author_claim' => 0.25, 'independent' => 1.0, 'experimental' => 1.0],
    'basis_weight_p' => ['author_claim' => 0.25, 'independent' => 0.5, 'experimental' => 1.0],

    // Profil `inti` adalah jangkar dan tidak diubah; `ketat` = inti + S08–S12 [ASUMSI docs/06 P5].
    'profiles' => [
        'inti' => $inti,
        'ketat' => array_replace($inti, ['S08' => 1, 'S09' => 1, 'S10' => 1, 'S11' => 1, 'S12' => 1]),
    ],

    // Ambang kelengkapan kurasi garis dasar [ASUMSI docs/06 P5].
    'thresholds' => ['connectedness' => 0.9, 'branch_coverage' => 0.8],

    'max_selection' => 12,
];
