<?php

use Database\Seeders\BranchSeeder;

// Logo "Simpul Bertemu" (docs/26 §Logo, keputusan pemilik 2026-12-16): favicon dan token merek.

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

it('menautkan favicon SVG dan ICO di kepala halaman', function () {
    $this->withoutVite()
        ->get('/')
        ->assertOk()
        ->assertSee('<link rel="icon" href="/favicon.svg" type="image/svg+xml">', false)
        ->assertSee('<link rel="icon" href="/favicon.ico" sizes="32x32">', false);
});

it('menyimpan favicon.svg sebagai XML yang sah', function () {
    // Komentar XML yang memuat "--" membuat peramban menolak seluruh berkas.
    $previous = libxml_use_internal_errors(true);
    $svg = simplexml_load_file(public_path('favicon.svg'));
    libxml_use_internal_errors($previous);

    expect($svg)->not->toBeFalse()
        ->and($svg->getName())->toBe('svg');
});

it('menyimpan favicon.ico berisi ikon, bukan berkas kosong', function () {
    $bytes = file_get_contents(public_path('favicon.ico'));
    $header = unpack('vreserved/vtype/vcount', substr($bytes, 0, 6));

    expect($header['reserved'])->toBe(0)
        ->and($header['type'])->toBe(1)
        ->and($header['count'])->toBeGreaterThanOrEqual(1);
});

it('mendefinisikan setiap token merek yang dipakai BrandMark', function () {
    $tokens = file_get_contents(resource_path('css/tokens.css'));
    $mark = file_get_contents(resource_path('js/Components/BrandMark.vue'));

    preg_match_all('/var\((--brand-[a-z-]+)\)/', $mark, $used);

    expect($used[1])->toHaveCount(6);
    foreach ($used[1] as $token) {
        expect($tokens)->toContain("{$token}:");
    }
});
