<?php

/*
 * Olah kandidat Commons menjadi berkas paket (gambar-teori-2026-12), hanya PHP + GD:
 *     php olah.php KERJA PAKET
 * KERJA/kandidat.json + KERJA/mentah/* -> PAKET/berkas/{slug}.webp dan PAKET/gambar.json (baris commons).
 * Latar transparan diratakan ke putih (diagram garis hitam tetap terbaca di mode gelap), sisi terpanjang
 * dibatasi 960x720, WebP mutu 82; berkas di atas 2 MB ditolak (docs/21 §Unggah media).
 * Baris infografis di gambar.json (dibuat infografis.php) dipertahankan.
 *
 * Kurasi (PAKET/kurasi.json, hasil tinjauan visual satu per satu): {"tolak": {slug: alasan}} menolak gambar yang
 * tidak tepat (generik, metafora, menyesatkan). Berkas yang menjadi gambar utama >= 3 artikel adalah gambar kotak
 * samping/navigasi (mis. peta CMB "Kosmologi fisik"), ditolak untuk semua teori kecuali yang tercantum di
 * {"izinkan": {slug: alasan}}. Selain itu satu berkas Commons hanya untuk satu teori: pemakai berikutnya ditolak
 * sebagai duplikat. Teori yang ditolak diberi infografis oleh infografis.php.
 */

[$self, $work, $package] = $argv + [null, null, null];
if (! $work || ! $package) {
    fwrite(STDERR, "pakai: php olah.php KERJA PAKET\n");
    exit(1);
}
@mkdir("{$package}/berkas", 0775, true);
$candidates = json_decode(file_get_contents("{$work}/kandidat.json"), true);
$manifestPath = "{$package}/gambar.json";
$manifest = is_file($manifestPath) ? json_decode(file_get_contents($manifestPath), true) : ['images' => []];
$rows = [];
foreach ($manifest['images'] as $row) {
    $rows[$row['theory_slug']] = $row;
}
$curation = is_file("{$package}/kurasi.json") ? json_decode(file_get_contents("{$package}/kurasi.json"), true) : [];
$rejected = $curation['tolak'] ?? [];
$allowed = $curation['izinkan'] ?? [];
$usedFiles = [];
$fileCount = array_count_values(array_map(fn ($c) => $c['commons_file'], array_filter($candidates, fn ($c) => ($c['status'] ?? '') === 'ok')));

foreach ($candidates as $slug => $c) {
    if (($c['status'] ?? '') !== 'ok') {
        continue;
    }
    $duplicateOf = $usedFiles[$c['commons_file']] ?? null;
    if (! isset($allowed[$slug]) && $fileCount[$c['commons_file']] >= 3) {
        $rejected[$slug] ??= "gambar kotak samping dipakai {$fileCount[$c['commons_file']]} artikel";
    }
    if (isset($rejected[$slug]) || $duplicateOf !== null) {
        // Baris commons lama (bila ada) dibuang agar infografis.php mengisinya.
        if (($rows[$slug]['kind'] ?? null) === 'commons') {
            unset($rows[$slug]);
            @unlink("{$package}/berkas/{$slug}.webp");
        }
        echo "{$slug}: ditolak (".($rejected[$slug] ?? "duplikat {$duplicateOf}").")\n";

        continue;
    }
    $usedFiles[$c['commons_file']] = $slug;
    $raw = "{$work}/mentah/{$c['raw']}";
    $image = @imagecreatefromstring(file_get_contents($raw));
    if (! $image) {
        fwrite(STDERR, "{$slug}: berkas mentah tidak terbaca\n");

        continue;
    }
    [$w, $h] = [imagesx($image), imagesy($image)];
    $scale = min(1, 960 / $w, 720 / $h);
    [$nw, $nh] = [max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))];
    $canvas = imagecreatetruecolor($nw, $nh);
    imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
    imagealphablending($canvas, true);
    imagecopyresampled($canvas, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $file = "berkas/{$slug}.webp";
    imagewebp($canvas, "{$package}/{$file}", 82);
    if (filesize("{$package}/{$file}") > 2 * 1024 * 1024) {
        unlink("{$package}/{$file}");
        fwrite(STDERR, "{$slug}: lebih dari 2 MB, dilewati\n");

        continue;
    }
    $author = $c['artist'] !== '' ? $c['artist'] : ($c['credit'] !== '' ? $c['credit'] : 'Penulis tidak disebut');
    $suffix = ' / Wikimedia Commons';
    $attribution = mb_strlen($author) + mb_strlen($suffix) > 255 ? mb_substr($author, 0, 254 - mb_strlen($suffix)).'…' : $author;
    $rows[$slug] = [
        'theory_slug' => $slug,
        'kind' => 'commons',
        'file' => $file,
        'license' => $c['license'],
        'attribution' => $attribution.$suffix,
        'source_url' => $c['source_url'],
        'commons_file' => $c['commons_file'],
        'description_en' => $c['description_en'],
        'width' => $nw,
        'height' => $nh,
    ];
    echo "{$slug}: {$nw}x{$nh} ".round(filesize("{$package}/{$file}") / 1024)." KB\n";
}

ksort($rows);
file_put_contents($manifestPath, json_encode(['format' => 'unifisika.theory-images.v1', 'images' => array_values($rows)], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
