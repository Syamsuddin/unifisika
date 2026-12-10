<?php

// Pesan amplop galat API baca v1 (docs/14). Bahasa mengikuti parameter `bahasa`.
return [
    'errors' => [
        'validation_failed' => 'Parameter tidak valid.',
        'not_found' => 'Data tidak ditemukan.',
        'method_not_allowed' => 'Metode tidak diizinkan. API v1 hanya menerima GET.',
        'too_many_requests' => 'Terlalu banyak permintaan. Coba lagi sebentar lagi.',
        'http_error' => 'Permintaan tidak dapat diproses.',
        'server_error' => 'Terjadi galat di server.',
    ],
    'set' => [
        'too_many' => 'Himpunan paling banyak :max teori.',
        'invalid' => 'Slug tidak valid: :slugs.',
        'unknown' => 'Teori tidak dikenal: :slugs.',
        'empty' => 'Himpunan hanya berisi teori matematika penopang, yang tidak dihitung.',
    ],
];
