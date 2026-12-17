<?php

/*
 * Infografis cadangan untuk teori tanpa gambar Commons yang cocok (paket gambar-teori-2026-12):
 *     php infografis.php KERJA PAKET --site=https://unifisika.hsskab.id [--only=slug,slug] [--chrome=PATH]
 *
 * Isi HANYA dari graf yang sudah ada di basis data (docs/20: tidak mengarang isi fisika): nama id/en, rumpun,
 * kategori, tahun, status bukti, ringkasan id/en, sampai dua persamaan pertama (KaTeX), dan tetangga relasi menurut
 * pengelompokan kartu teori (TheoryCard: prasyarat, dipakai oleh, limit, konflik). Tanda `unverified` tidak
 * disembunyikan (docs/20): relasi yang belum `verified` (bersumber atau belum diverifikasi) digambar putus-putus, persamaan membawa label statusnya,
 * dan tanggal cuplikan tercetak karena gambar statis bisa tertinggal dari graf.
 *
 * Alur: KERJA/infografis/{slug}.html -> Chrome headless -> {slug}.png -> GD -> PAKET/berkas/{slug}.webp, lalu
 * baris kind=infografis ditambahkan ke PAKET/gambar.json untuk teori yang belum punya baris commons.
 */

use App\Models\Claim;
use App\Models\Relation;
use App\Models\Theory;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\App;

$root = dirname(__DIR__, 4);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
App::setLocale('id');

$args = array_values(array_filter(array_slice($argv, 1), fn ($a) => ! str_starts_with($a, '--')));
$opts = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z]+)=(.*)$/', $a, $m)) {
        $opts[$m[1]] = $m[2];
    }
}
[$work, $package] = $args + [null, null];
$site = rtrim($opts['site'] ?? '', '/');
if (! $work || ! $package || ! preg_match('#^https://#', $site)) {
    fwrite(STDERR, "pakai: php infografis.php KERJA PAKET --site=https://… [--only=a,b]\n");
    exit(1);
}
$chrome = $opts['chrome'] ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
$license = config('app.data_license');
if (! $license) {
    fwrite(STDERR, "UNIFISIKA_DATA_LICENSE kosong: lisensi infografis mengikuti lisensi data (docs/22).\n");
    exit(1);
}
// Tanggal cuplikan menurut WITA (pemilik di Kalimantan Selatan); app.timezone UTC.
$snapshot = now('Asia/Makassar')->format('Y-m-d');
$katex = "{$root}/node_modules/katex/dist";
@mkdir("{$work}/infografis", 0775, true);
@mkdir("{$package}/berkas", 0775, true);

$manifestPath = "{$package}/gambar.json";
$manifest = is_file($manifestPath) ? json_decode(file_get_contents($manifestPath), true) : ['images' => []];
$rows = [];
foreach ($manifest['images'] as $row) {
    $rows[$row['theory_slug']] = $row;
}

$only = isset($opts['only']) ? explode(',', $opts['only']) : null;
$theories = Theory::with(['branch', 'equations', 'claims', 'outgoingRelations.to', 'outgoingRelations.claims', 'incomingRelations.from', 'incomingRelations.claims'])
    ->orderBy('id')->get()
    ->filter(fn (Theory $t) => $only ? in_array($t->slug, $only, true) : (($rows[$t->slug]['kind'] ?? null) !== 'commons'));

// Warna kategori = nilai terang tokens.css (--cat-*); inti dibagi per pilar seperti simpul graf.
$color = fn (Theory $t) => match ($t->category === 'core' ? 'core-'.($t->pillar === 'qm' ? 'qm' : 'gr') : $t->category) {
    'math' => '#0f766e', 'classical' => '#5b47c9', 'old_quantum' => '#9a3fa6',
    'core-gr' => '#2b2f8f', 'core-qm' => '#8b1e4f', default => '#1d5fbf',
};
$e = fn (?string $s) => htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$status = fn ($claims, string $field = Claim::WHOLE_ROW) => $claims->first(fn ($c) => $c->field === $field && $c->locale === null)?->review_status
    ?? $claims->first(fn ($c) => $c->field === Claim::WHOLE_ROW && $c->locale === null)?->review_status ?? 'unverified';
$labels = [
    'category' => ['math' => 'Matematika · Mathematics', 'classical' => 'Klasik · Classical', 'old_quantum' => 'Kuantum lama · Old quantum', 'core' => 'Inti · Core', 'extension' => 'Perluasan · Extension'],
    'evidence' => ['established' => 'Mapan · Established', 'partial' => 'Sebagian · Partial', 'speculative' => 'Spekulatif · Speculative', 'refuted' => 'Terbantah · Refuted'],
    'review' => ['unverified' => 'Belum diverifikasi · Unverified', 'sourced' => 'Bersumber · Sourced', 'verified' => 'Terverifikasi · Verified'],
    // Label sama dengan kartu teori (theory.card.*): limit_of keluar = "Limitnya", masuk = "Limit dari".
    'groups' => ['prerequisites' => 'Prasyarat · Prerequisites', 'limit_of' => 'Limit dari · Limit of', 'used_by' => 'Dipakai oleh · Used by', 'reduces_to' => 'Limitnya · Its limit', 'conflicts' => 'Konflik · Conflicts'],
];

foreach ($theories as $theory) {
    // Pengelompokan sama dengan TheoryCard: keluar = dipakai oleh; masuk = prasyarat; limit_of dan konflik terpisah.
    $groups = ['prerequisites' => [], 'limit_of' => [], 'used_by' => [], 'reduces_to' => [], 'conflicts' => []];
    $edges = $theory->outgoingRelations->map(fn (Relation $r) => [$r, $r->to, true])
        ->concat($theory->incomingRelations->map(fn (Relation $r) => [$r, $r->from, false]));
    foreach ($edges as [$relation, $other, $outgoing]) {
        if (! $other) {
            continue; // teori tetangga ter-soft-delete
        }
        $group = match (true) {
            $relation->type === 'limit_of' => $outgoing ? 'reduces_to' : 'limit_of',
            $relation->type === 'conflicts_with' => 'conflicts',
            $outgoing => 'used_by',
            default => 'prerequisites',
        };
        $groups[$group][] = ['name' => $other->t('name'), 'color' => $color($other), 'verified' => $status($relation->claims) === 'verified'];
    }
    $equations = $theory->equations->take(2);
    $name = $theory->t('name');
    $nameEn = $theory->translation('name', 'en');
    $subtitle = ! $nameEn['fallback'] && $nameEn['text'] !== $name ? $nameEn['text'] : '';
    // Ringkasan bersumber dari graf; terjemahan en hanya bila ada (bukan fallback), dengan status tinjauannya.
    $summary = $theory->t('summary');
    $summaryEn = $theory->translation('summary', 'en');
    $summaryEn = $summaryEn['fallback'] ? '' : $summaryEn['text'];
    $meta = array_filter([$labels['category'][$theory->category], $theory->branch?->t('name'), $theory->year_label]);

    // Satu lajur paling banyak lima simpul, dibagi bergiliran antarkelompok (tiap kelompok minimal satu).
    $column = function (array $keys, string $side) use ($groups, $labels, $e) {
        $keys = array_values(array_filter($keys, fn ($k) => $groups[$k] !== []));
        $quota = array_fill_keys($keys, 0);
        for ($left = 5; $left > 0 && $keys !== [];) {
            $moved = false;
            foreach ($keys as $k) {
                if ($left > 0 && $quota[$k] < count($groups[$k])) {
                    $quota[$k]++;
                    $left--;
                    $moved = true;
                }
            }
            if (! $moved) {
                break;
            }
        }
        $html = '';
        foreach ($keys as $key) {
            $items = $groups[$key];
            $html .= "<div class=\"col col--{$side}\"><p class=\"col__title\">{$e($labels['groups'][$key])}</p>";
            foreach (array_slice($items, 0, $quota[$key]) as $item) {
                $html .= "<div class=\"node\" data-side=\"{$side}\" data-dashed=\"".($item['verified'] ? '0' : '1')."\" style=\"--c:{$item['color']}\">{$e($item['name'])}</div>";
            }
            if (count($items) > $quota[$key]) {
                $html .= '<p class="more">+'.(count($items) - $quota[$key]).' lainnya · more</p>';
            }
            $html .= '</div>';
        }

        return $html;
    };
    $left = $column(['prerequisites', 'limit_of'], 'left');
    $right = $column(['used_by', 'reduces_to', 'conflicts'], 'right');
    $hasRelations = $left !== '' || $right !== '';
    $eqStatus = $status($theory->claims, 'equations');
    $eqHtml = '';
    foreach ($equations as $eq) {
        $eqHtml .= '<div class="eq" data-latex="'.$e($eq->latex).'"></div>';
    }
    $c = $color($theory);
    $evidence = $labels['evidence'][$theory->evidence_status] ?? $theory->evidence_status;
    $review = $labels['review'][$status($theory->claims)];
    $url = "{$site}/teori/{$theory->slug}";
    $html = <<<HTML
<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">
<link rel="stylesheet" href="file://{$katex}/katex.min.css">
<script src="file://{$katex}/katex.min.js"></script>
<style>
*{box-sizing:border-box}html,body{margin:0}
body{width:1200px;height:675px;background:#fff;color:#000c1a;font-family:system-ui,-apple-system,'Segoe UI',Roboto,Arial,sans-serif;display:flex}
.bar{width:14px;background:{$c}}
main{flex:1;display:flex;flex-direction:column;padding:36px 48px 24px 40px;min-width:0}
.meta{margin:0;color:#476485;font-size:18px;letter-spacing:.02em}
h1{margin:6px 0 0;font-family:Georgia,'Times New Roman',serif;font-size:50px;line-height:1.1;color:{$c}}
.sub{margin:4px 0 0;font-family:Georgia,serif;font-style:italic;font-size:24px;color:#476485}
.badges{display:flex;gap:10px;margin-top:14px;flex-wrap:wrap}
.badge{border:1.5px solid #c9d2de;border-radius:999px;padding:4px 14px;font-size:16px;color:#000c1a}
.stage{flex:1;display:flex;flex-direction:column;justify-content:center;gap:16px;padding:14px 0 12px;min-height:0;position:relative}
.eqs{display:flex;flex-direction:column;align-items:center;gap:6px}
.eq{font-size:30px;max-width:100%;white-space:nowrap}
.eq-status{font-size:14px;color:#476485}
.graph{position:relative;display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:72px}
.cols{display:flex;flex-direction:column;gap:8px}
.col__title{margin:0 0 4px;font-size:13px;color:#476485;text-transform:uppercase;letter-spacing:.06em}
.col--right .col__title{text-align:left}
.node{border:1.5px solid var(--c);border-left:6px solid var(--c);border-radius:9px;padding:5px 12px;margin-bottom:6px;font-family:Georgia,serif;font-size:16px;line-height:1.25;background:#f9f9fa;max-width:330px}
.center{border:2.5px solid {$c};background:{$c};color:#fff;border-radius:12px;padding:14px 22px;font-family:Georgia,serif;font-weight:700;font-size:22px;text-align:center;max-width:300px}
.more{margin:0;font-size:14px;color:#476485}
svg.links{position:absolute;inset:0;pointer-events:none;overflow:visible}
.empty{color:#476485;font-size:16px;text-align:center}
.summary{margin:14px 0 0;max-width:1040px}
.summary p{margin:0;font-size:20px;line-height:1.4;display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:2;overflow:hidden}
.summary p.en{margin-top:4px;font-size:17px;font-style:italic;color:#476485;-webkit-line-clamp:1}
.summary.big p{font-size:26px;-webkit-line-clamp:4}.summary.big p.en{font-size:21px;-webkit-line-clamp:3}
footer{display:flex;justify-content:space-between;align-items:flex-end;gap:18px;border-top:1px solid #e5e6e8;padding-top:10px;font-size:13px;color:#476485;white-space:nowrap}
footer>span:first-child{overflow:hidden;text-overflow:ellipsis;min-width:0}
footer b{font-family:Georgia,serif;color:#000c1a;letter-spacing:.04em}
.legend{display:flex;gap:14px;align-items:center}
.legend i{display:inline-block;width:22px;border-top:2px solid #476485;vertical-align:middle;margin-right:6px}
.legend i.d{border-top-style:dashed}
</style></head><body><div class="bar"></div><main>
<p class="meta">{$e(implode(' · ', $meta))}</p>
<h1>{$e($name)}</h1>
HTML;
    $html .= $subtitle !== '' ? "<p class=\"sub\">{$e($subtitle)}</p>" : '';
    $html .= "<div class=\"badges\"><span class=\"badge\">{$e($evidence)}</span><span class=\"badge\">{$e($review)}</span>"
        .($theory->is_candidate ? '<span class="badge">Kandidat ToE · ToE candidate</span>' : '').'</div>';
    // Tanpa relasi dan persamaan, ringkasan menjadi isi utama (lebih besar) agar gambar tetap informatif.
    $bare = ! $hasRelations && $eqHtml === '';
    $html .= '<div class="summary'.($bare ? ' big' : '').'"><p>'.$e($summary).'</p>'.($summaryEn !== '' ? '<p class="en">'.$e($summaryEn).'</p>' : '').'</div><div class="stage">';
    if ($eqHtml !== '') {
        $html .= "<div class=\"eqs\">{$eqHtml}<span class=\"eq-status\">{$e($labels['review'][$eqStatus])}</span></div>";
    }
    if ($hasRelations) {
        $html .= "<div class=\"graph\"><div class=\"cols\">{$left}</div><div class=\"center\" id=\"center\">{$e($name)}</div><div class=\"cols\">{$right}</div><svg class=\"links\"></svg></div>";
    } elseif ($bare) {
        $html .= '<p class="empty">Belum ada relasi atau persamaan tercatat di graf · No relations or equations recorded yet</p>';
    }
    $html .= "</div><footer><span><b>UNIFISIKA</b> · {$e($url)}</span>"
        .($hasRelations ? '<span class="legend"><span><i></i>terverifikasi · verified</span><span><i class="d"></i>bersumber/belum diverifikasi · sourced/unverified</span></span>' : '')
        ."<span>Cuplikan · Snapshot {$snapshot}</span></footer></main>";
    $html .= <<<'HTML'
<script>
document.querySelectorAll('.eq').forEach((el) => {
  try { katex.render(el.dataset.latex, el, { displayMode: false, throwOnError: false }); } catch (e) { el.textContent = el.dataset.latex; }
  const max = el.parentElement.clientWidth;
  if (el.scrollWidth > max) { el.style.fontSize = Math.max(14, 30 * max / el.scrollWidth) + 'px'; }
});
const graph = document.querySelector('.graph');
if (graph) {
  const svg = graph.querySelector('svg.links');
  const box = graph.getBoundingClientRect();
  const c = document.getElementById('center').getBoundingClientRect();
  graph.querySelectorAll('.node').forEach((n) => {
    const r = n.getBoundingClientRect();
    const left = n.dataset.side === 'left';
    const x1 = (left ? r.right : r.left) - box.left, y1 = r.top + r.height / 2 - box.top;
    const x2 = (left ? c.left : c.right) - box.left, y2 = c.top + c.height / 2 - box.top;
    const p = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    const mx = (x1 + x2) / 2;
    p.setAttribute('d', `M${x1},${y1} C${mx},${y1} ${mx},${y2} ${x2},${y2}`);
    p.setAttribute('fill', 'none');
    p.setAttribute('stroke', '#7d8fa6');
    p.setAttribute('stroke-width', '2');
    if (n.dataset.dashed === '1') p.setAttribute('stroke-dasharray', '7 6');
    svg.appendChild(p);
  });
}
</script></body></html>
HTML;
    $htmlPath = "{$work}/infografis/{$theory->slug}.html";
    $pngPath = "{$work}/infografis/{$theory->slug}.png";
    file_put_contents($htmlPath, $html);
    @unlink($pngPath);
    exec(escapeshellarg($chrome).' --headless=new --disable-gpu --hide-scrollbars --allow-file-access-from-files --window-size=1200,675 --virtual-time-budget=3000 '
        .escapeshellarg('--screenshot='.$pngPath).' '.escapeshellarg('file://'.$htmlPath).' 2>/dev/null');
    $png = @imagecreatefrompng($pngPath);
    if (! $png) {
        fwrite(STDERR, "{$theory->slug}: tangkapan Chrome gagal\n");

        continue;
    }
    $file = "berkas/{$theory->slug}.webp";
    imagewebp($png, "{$package}/{$file}", 88);
    $rows[$theory->slug] = [
        'theory_slug' => $theory->slug,
        'kind' => 'infografis',
        'file' => $file,
        'license' => $license,
        'attribution' => "UNIFISIKA — infografis dari data graf (cuplikan {$snapshot})",
        'source_url' => $url,
        'width' => imagesx($png),
        'height' => imagesy($png),
    ];
    echo "{$theory->slug}: infografis ".round(filesize("{$package}/{$file}") / 1024)." KB\n";
}

ksort($rows);
file_put_contents($manifestPath, json_encode(['format' => 'unifisika.theory-images.v1', 'images' => array_values($rows)], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
