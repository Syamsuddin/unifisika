<?php

/*
 * Muat salinan graf produksi dari endpoint publik ke basis data SEMENTARA, agar infografis.php membaca data
 * produksi tanpa dump basis data (paket gambar-teori-2026-12):
 *     DB_DATABASE=unifisika_produksi_gambar php artisan migrate:fresh --force --seed --seeder=BranchSeeder
 *     DB_DATABASE=unifisika_produksi_gambar php muat_produksi.php DATA
 * DATA berisi keluaran pengambil publik: graf.json (bahasa id), teori_en.json (GET /api/v1/teori?bahasa=en),
 * detail/{slug}.json (GET /api/v1/teori/{slug}?bahasa=id). Yang dimuat: teori (nama dan ringkasan id/en, kategori,
 * rumpun, tahun, status bukti), persamaan, relasi, dan klaim (status tinjauan) teori dan relasi.
 * Penulisan langsung ke tabel ini sah HANYA karena basis datanya salinan sementara yang dibuang setelah paket
 * dibuat; skrip menolak basis data yang namanya tidak berakhiran `_gambar`.
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

$root = dirname(__DIR__, 4);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$database = config('database.connections.'.config('database.default').'.database');
if (! str_ends_with((string) $database, '_gambar')) {
    fwrite(STDERR, "Menolak menulis ke basis data '{$database}': pakai DB_DATABASE=…_gambar (salinan sementara).\n");
    exit(1);
}
$dir = rtrim($argv[1] ?? '', '/');
$graph = json_decode(file_get_contents("{$dir}/graf.json"), true);
$english = collect(json_decode(file_get_contents("{$dir}/teori_en.json"), true))->keyBy('slug');
$now = now();
$tr = fn (?string $id, ?string $en) => json_encode(['id' => $id, 'en' => $en], JSON_UNESCAPED_UNICODE);

DB::transaction(function () use ($dir, $graph, $english, $now, $tr) {
    $branches = DB::table('branches')->pluck('id', 'slug');
    $sourceId = DB::table('sources')->insertGetId([
        'title' => 'Salinan produksi untuk pembuatan gambar (sumber asli ada di situs)', 'kind' => 'other',
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $claim = fn (string $type, int $id, string $field, ?string $locale, string $status, string $origin = 'ai') => DB::table('claims')->insert([
        'subject_type' => $type, 'subject_id' => $id, 'field' => $field, 'locale' => $locale, 'origin' => $origin,
        'review_status' => $status, 'source_id' => $status === 'verified' ? $sourceId : null,
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $ids = [];
    foreach ($graph['nodes'] as $node) {
        if ($node['kind'] !== 'theory') {
            continue;
        }
        $en = $english->get($node['slug']);
        // Isian en dianggap kosong bila API menandai fallback dan teksnya sama dengan versi id.
        $enText = fn (string $field) => $en && ! ($en['fallback'] && $en[$field] === $node[$field]) ? $en[$field] : null;
        $ids[$node['slug']] = DB::table('theories')->insertGetId([
            'branch_id' => $branches[$node['branch']],
            'slug' => $node['slug'],
            'name' => $tr($node['name'], $enText('name')),
            'summary' => $tr($node['summary'], $enText('summary')),
            'year_label' => $node['year_label'], 'year_sort' => $node['year_sort'],
            'category' => $node['category'], 'pillar' => $node['pillar'], 'evidence_status' => $node['evidence_status'],
            'is_candidate' => $node['is_candidate'], 'is_framework_root' => $node['is_framework_root'],
            'map_col' => $node['map_col'], 'map_row' => $node['map_row'],
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $detail = json_decode((string) @file_get_contents("{$dir}/detail/{$node['slug']}.json"), true);
        $claims = collect($detail['claims'] ?? []);
        if (! $claims->contains(fn ($c) => $c['field'] === '*' && $c['locale'] === null)) {
            $claim('theory', $ids[$node['slug']], '*', null, $node['review_status']);
        }
        foreach ($claims as $c) {
            $claim('theory', $ids[$node['slug']], $c['field'], $c['locale'], $c['review_status'], $c['origin']);
        }
        foreach (array_values($detail['equations'] ?? []) as $i => $eq) {
            DB::table('equations')->insert([
                'theory_id' => $ids[$node['slug']], 'latex' => $eq['latex'],
                'name' => $eq['name'] !== null ? $tr($eq['name'], null) : null,
                'note' => $eq['note'] !== null ? $tr($eq['note'], null) : null,
                'sort_order' => $i,
            ]);
        }
    }
    foreach ($graph['edges'] as $edge) {
        $from = $ids[substr($edge['source'], 2)] ?? null;
        $to = $ids[substr($edge['target'], 2)] ?? null;
        if ($edge['kind'] !== 'relation' || ! $from || ! $to) {
            continue;
        }
        $id = DB::table('relations')->insertGetId([
            'from_theory_id' => $from, 'to_theory_id' => $to, 'type' => $edge['type'], 'basis' => $edge['basis'],
            'label' => $edge['label'] !== null ? $tr($edge['label'], null) : null,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $claim('relation', $id, '*', null, $edge['review_status']);
    }
    echo 'teori '.count($ids).', relasi '.DB::table('relations')->count().', persamaan '.DB::table('equations')->count()."\n";
});
