<?php

use App\Models\Branch;
use App\Models\Relation;
use App\Models\Theory;
use App\Models\Variable;
use App\Services\GraphService;
use Database\Seeders\BranchSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

// F-12 — Pemeriksa konflik (docs/23). Isi uji sengaja netral (bukan fakta fisika, docs/20); harapan
// pada seed resmi diturunkan dari basis data dengan SQL, bukan dari daftar slug yang ditulis tangan.

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

function confTheory(string $slug, ?string $pillar = null, array $extra = []): Theory
{
    return Theory::create([
        'branch_id' => Branch::orderBy('id')->value('id'),
        'slug' => $slug,
        'name' => ['id' => "Nama {$slug}", 'en' => "Name {$slug}"],
        'summary' => ['id' => "Ringkasan {$slug}"],
        'category' => 'core',
        'pillar' => $pillar,
        ...$extra,
    ]);
}

function confVariable(string $slug, bool $generic = false): Variable
{
    return Variable::create([
        'slug' => $slug, 'symbol' => "sim-{$slug}", 'name' => ['id' => "Variabel {$slug}", 'en' => "Variable {$slug}"],
        'unit' => 'u', 'dimension' => 'd', 'kind' => 'quantity', 'is_generic' => $generic,
    ]);
}

function confUse(Theory $theory, Variable $variable, int $order = 0, ?array $note = null): void
{
    DB::table('theory_variable')->insert([
        'theory_id' => $theory->id, 'variable_id' => $variable->id,
        'note' => $note === null ? null : json_encode($note), 'sort_order' => $order,
    ]);
}

function confRelation(Theory $from, Theory $to, string $type = 'conflicts_with', ?array $label = null): Relation
{
    return Relation::create(['from_theory_id' => $from->id, 'to_theory_id' => $to->id, 'type' => $type, 'label' => $label]);
}

function confProps($test): array
{
    app(GraphService::class)->flush(); // tulis pivot lewat DB::table tidak memicu observer

    $props = null;
    $test->get('/konflik')->assertOk()->assertInertia(function (Assert $page) use (&$props) {
        $page->component('Analysis/Conflicts')->has('conflicts');
        $props = $page->toArray()['props']['conflicts'];
    });

    return $props;
}

function confPairs(array $conflicts): array
{
    return collect($conflicts)->map(fn ($c) => $c['from']['slug'].'>'.$c['to']['slug'])->all();
}

it('halaman publik kosong bila belum ada relasi conflicts_with', function () {
    $a = confTheory('teori-a', 'gr');
    $b = confTheory('teori-b', 'qm');
    confRelation($a, $b, 'inherits');
    confRelation($a, $b, 'challenges');

    expect(confProps($this))->toBe([]);
});

it('memuat tiap relasi conflicts_with (arah dipertahankan, termasuk sepilar) dan bukan tipe lain', function () {
    $a = confTheory('teori-a', 'gr');
    $b = confTheory('teori-b', 'qm');
    $c = confTheory('teori-c', 'gr');
    $d = confTheory('teori-d');
    confRelation($a, $b);
    confRelation($c, $a);
    confRelation($d, $b);
    confRelation($b, $c, 'unifies');
    confRelation($b, $d, 'limit_of');

    $props = confProps($this);

    expect(confPairs($props))->toBe(['teori-a>teori-b', 'teori-c>teori-a', 'teori-d>teori-b'])
        ->and(Relation::where('type', 'conflicts_with')->count())->toBe(count($props))
        ->and($props[0]['from']['pillar'])->toBe('gr')
        ->and($props[0]['to']['pillar'])->toBe('qm')
        ->and($props[2]['from']['pillar'])->toBeNull();
});

it('variabel bersama = irisan variabel non-umum kedua teori, dengan catatan tiap sisi', function () {
    $a = confTheory('teori-a', 'gr');
    $b = confTheory('teori-b', 'qm');
    $v1 = confVariable('var-satu');
    $v2 = confVariable('var-dua');
    $umum = confVariable('var-umum', generic: true);
    $hanyaA = confVariable('var-hanya-a');
    $hanyaB = confVariable('var-hanya-b');

    confUse($a, $v2, 0, ['id' => 'catatan a dua']);
    confUse($a, $umum, 1);
    confUse($a, $v1, 2, ['id' => 'catatan a satu']);
    confUse($a, $hanyaA, 3);
    confUse($b, $v1, 0, ['id' => 'catatan b satu']);
    confUse($b, $umum, 1);
    confUse($b, $v2, 2);
    confUse($b, $hanyaB, 3);
    confRelation($a, $b, label: ['id' => 'label konflik']);

    $conflict = confProps($this)[0];
    $vars = collect($conflict['variables'])->keyBy('slug');

    expect($vars->keys()->all())->toBe(['var-dua', 'var-satu']) // urutan pemakaian teori from
        ->and($vars['var-satu']['symbol'])->toBe('sim-var-satu')
        ->and($vars['var-satu']['from_note'])->toBe('catatan a satu')
        ->and($vars['var-satu']['to_note'])->toBe('catatan b satu')
        ->and($vars['var-dua']['from_note'])->toBe('catatan a dua')
        ->and($vars['var-dua']['to_note'])->toBeNull()
        ->and($conflict['relation']['label'])->toBe('label konflik');
});

it('konflik tanpa variabel non-umum bersama tetap tampil dengan daftar variabel kosong', function () {
    $a = confTheory('teori-a', 'gr');
    $b = confTheory('teori-b', 'qm');
    $umum = confVariable('var-umum', generic: true);
    confUse($a, $umum);
    confUse($b, $umum);
    confRelation($a, $b);

    $props = confProps($this);

    expect($props)->toHaveCount(1)
        ->and($props[0]['variables'])->toBe([]);
});

it('status unverified tidak disembunyikan dan teori ter-soft-delete mengeluarkan konfliknya', function () {
    $a = confTheory('teori-a', 'gr');
    $b = confTheory('teori-b', 'qm');
    $c = confTheory('teori-c', 'qm');
    $v = confVariable('var-satu');
    confUse($a, $v);
    confUse($b, $v);
    confRelation($a, $b);
    confRelation($a, $c);

    $props = confProps($this);
    expect($props[0]['relation']['review_status'])->toBe('unverified')
        ->and($props[0]['from']['review_status'])->toBe('unverified')
        ->and($props[0]['variables'][0]['review_status'])->toBe('unverified');

    $c->delete(); // soft delete
    expect(confPairs(confProps($this)))->toBe(['teori-a>teori-b']);
});

it('mengikuti locale aktif dan menandai isian yang belum diterjemahkan', function () {
    $a = confTheory('teori-a', 'gr');
    $b = confTheory('teori-b', 'qm');
    $v = confVariable('var-satu');
    confUse($a, $v, 0, ['id' => 'catatan a', 'en' => 'note a']);
    confUse($b, $v, 0, ['id' => 'catatan b']);
    confRelation($a, $b, label: ['id' => 'label konflik']);

    $this->post('/bahasa', ['locale' => 'en']);
    $conflict = confProps($this)[0];
    $var = $conflict['variables'][0];

    expect($conflict['from']['name'])->toBe('Name teori-a')
        ->and($var['name'])->toBe('Variable var-satu')
        ->and($var['from_note'])->toBe('note a')
        ->and($var['to_note'])->toBe('catatan b')
        ->and($var['untranslated_notes'])->toBe(['to_note'])
        ->and($conflict['relation']['untranslated'])->toBe(['label']);
});

it('pada seed resmi daftar dan irisan variabel sama dengan hitungan SQL atas basis data', function () {
    $this->artisan('unifisika:seed-import', ['path' => 'database/seed/peta-awal.json'])->assertSuccessful();

    $props = confProps($this);

    $live = Theory::pluck('slug', 'id'); // tanpa yang ter-soft-delete
    $relations = Relation::where('type', 'conflicts_with')->orderBy('id')->get()
        ->filter(fn (Relation $r) => $live->has($r->from_theory_id) && $live->has($r->to_theory_id))->values();
    $uses = DB::table('theory_variable')
        ->join('variables', 'variables.id', '=', 'theory_variable.variable_id')
        ->where('variables.is_generic', false)
        ->get(['theory_variable.theory_id', 'variables.slug'])
        ->groupBy('theory_id')->map(fn ($rows) => $rows->pluck('slug')->unique()->all());

    expect(confPairs($props))->toBe($relations->map(fn (Relation $r) => $live[$r->from_theory_id].'>'.$live[$r->to_theory_id])->all());
    foreach ($relations as $i => $r) {
        $expected = array_intersect($uses->get($r->from_theory_id, []), $uses->get($r->to_theory_id, []));
        expect(collect($props[$i]['variables'])->pluck('slug')->sort()->values()->all())
            ->toBe(collect($expected)->sort()->values()->all());
    }
});
