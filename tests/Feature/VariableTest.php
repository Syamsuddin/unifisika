<?php

use App\Models\Claim;
use App\Models\Source;
use App\Models\Theory;
use App\Models\Variable;
use Database\Seeders\BranchSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

// F-07 — Variabel dan matriks (docs/23). Isi diambil dari berkas seed resmi; harapan diturunkan dari
// basis data, tes tidak menulis isi fisika sendiri.
beforeEach(function () {
    $this->seed(BranchSeeder::class);
    $this->artisan('unifisika:seed-import', ['path' => 'database/seed/peta-awal.json'])->assertSuccessful();
});

/** Variabel seed dengan pemakai terbanyak — pasti punya teori pemakai dan tepi untuk disorot. */
function busiestVariable(): Variable
{
    $id = DB::table('theory_variable')->select('variable_id')->groupBy('variable_id')
        ->orderByRaw('count(*) desc')->orderBy('variable_id')->value('variable_id');

    return Variable::findOrFail($id);
}

it('kartu teori: graf membawa simbol, nama, satuan, dan peran tiap variabel teori', function () {
    $row = DB::table('theory_variable')->whereNotNull('note')->orderBy('theory_id')->orderBy('sort_order')->first();
    $theory = Theory::findOrFail($row->theory_id);
    $variable = Variable::findOrFail($row->variable_id);

    $graph = $this->getJson('/graf.json')->assertOk()->json();

    $usages = collect($graph['usages'])->where('theory', "t:{$theory->slug}");
    expect($usages)->toHaveCount(DB::table('theory_variable')->where('theory_id', $theory->id)->count());

    $usage = $usages->firstWhere('variable', $variable->slug);
    expect($usage['note'])->toBe(json_decode($row->note, true)['id']);

    $entry = collect($graph['variables'])->firstWhere('slug', $variable->slug);
    expect($entry['symbol'])->toBe($variable->symbol)
        ->and($entry['name'])->toBe($variable->name['id'])
        ->and($entry['unit'])->toBe($variable->unit);
});

it('matriks: /variabel terbuka untuk tamu dan graf membawa jenis serta penanda variabel umum', function () {
    $this->get('/variabel')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Variables/Matrix'));

    $variables = collect($this->getJson('/graf.json')->json('variables'));
    expect($variables)->toHaveCount(Variable::count())
        ->and($variables->every(fn ($v) => in_array($v['kind'], Variable::KINDS, true)))->toBeTrue()
        ->and($variables->where('is_generic', true)->count())->toBe(Variable::where('is_generic', true)->count())
        ->and($variables->where('is_generic', true)->count())->toBeGreaterThan(0)
        ->and($variables->every(fn ($v) => in_array($v['review_status'], Claim::REVIEW_STATUSES, true)))->toBeTrue();
});

it('saring per jenis: setiap jenis yang ada di DB muncul di graf dengan jumlah yang sama', function () {
    $variables = collect($this->getJson('/graf.json')->json('variables'));

    foreach (Variable::query()->selectRaw('kind, count(*) as total')->groupBy('kind')->pluck('total', 'kind') as $kind => $total) {
        expect($variables->where('kind', $kind)->count())->toBe((int) $total);
    }
});

it('detail: semua teori pemakai beserta perannya, dan setiap teori ada sebagai simpul graf untuk disorot', function () {
    $variable = busiestVariable();
    $expected = DB::table('theory_variable')->where('variable_id', $variable->id)->count();

    $this->get("/variabel/{$variable->slug}")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Variables/Variable')
        ->where('variable.slug', $variable->slug)
        ->where('variable.symbol', $variable->symbol)
        ->where('variable.unit', $variable->unit)
        ->where('variable.kind', $variable->kind)
        ->where('variable.is_generic', $variable->is_generic)
        ->where('variable.review_status', Claim::REVIEW_STATUSES[0])
        ->has('variable.theories', $expected)
        ->has('variable.theories.0', fn (Assert $theory) => $theory
            ->hasAll(['id', 'slug', 'name', 'year_label', 'year_sort', 'note', 'untranslated'])));

    $theories = collect($this->get("/variabel/{$variable->slug}")->viewData('page')['props']['variable']['theories']);
    $nodeIds = collect($this->getJson('/graf.json')->json('nodes'))->pluck('id')->flip();
    expect($theories->every(fn ($t) => isset($nodeIds[$t['id']])))->toBeTrue();

    $pivot = DB::table('theory_variable')->join('theories', 'theories.id', '=', 'theory_variable.theory_id')
        ->where('variable_id', $variable->id)->whereNotNull('theory_variable.note')->first(['theories.slug', 'theory_variable.note']);
    if ($pivot) {
        expect($theories->firstWhere('slug', $pivot->slug)['note'])->toBe(json_decode($pivot->note, true)['id']);
    }
});

it('detail: ada tepi relasi di antara teori pemakai variabel tersibuk (bahan sorotan)', function () {
    $variable = busiestVariable();
    $users = DB::table('theory_variable')->where('variable_id', $variable->id)->pluck('theory_id');

    $inner = DB::table('relations')->whereIn('from_theory_id', $users)->whereIn('to_theory_id', $users)->count();
    $edges = collect($this->getJson('/graf.json')->json('edges'))->where('kind', 'relation');
    $slugs = Theory::whereIn('id', $users)->pluck('slug')->map(fn ($s) => "t:{$s}")->flip();

    expect($edges->filter(fn ($e) => isset($slugs[$e['source']], $slugs[$e['target']]))->count())->toBe($inner)
        ->and($inner)->toBeGreaterThan(0);
});

it('detail: teori ter-soft-delete tidak ikut sebagai pemakai', function () {
    $variable = busiestVariable();
    $before = DB::table('theory_variable')->where('variable_id', $variable->id)->count();
    Theory::findOrFail(DB::table('theory_variable')->where('variable_id', $variable->id)->value('theory_id'))->delete();

    $this->get("/variabel/{$variable->slug}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('variable.theories', $before - 1));
});

it('detail: slug peka huruf besar-kecil dan slug tak dikenal → 404', function () {
    $pair = Variable::all()->groupBy(fn (Variable $v) => strtolower($v->slug))->first(fn ($group) => $group->count() > 1);
    expect($pair)->not->toBeNull();

    [$a, $b] = [$pair[0], $pair[1]];
    $this->get("/variabel/{$a->slug}")->assertOk()->assertInertia(fn (Assert $page) => $page->where('variable.slug', $a->slug));
    $this->get("/variabel/{$b->slug}")->assertOk()->assertInertia(fn (Assert $page) => $page->where('variable.slug', $b->slug));

    $this->get('/variabel/tidak-ada-variabel-ini')->assertNotFound();
});

it('detail: bahasa en tanpa terjemahan jatuh ke id dan diberi tanda belum diterjemahkan', function () {
    $variable = Variable::all()->first(fn (Variable $v) => blank($v->name['en'] ?? null));
    expect($variable)->not->toBeNull();

    $this->withSession(['locale' => 'en'])->get("/variabel/{$variable->slug}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('variable.name', $variable->name['id'])
            ->where('variable.untranslated', fn ($list) => collect($list)->contains('name')));
});

it('detail: sumber klaim variabel ikut tampil', function () {
    $variable = busiestVariable();
    $source = Source::create(['title' => 'Sumber uji', 'kind' => 'web', 'url' => 'https://example.test/sumber']);
    $claim = $variable->claims()->where('field', Claim::WHOLE_ROW)->whereNull('locale')->sole();
    $claim->source_id = $source->id;
    $claim->review_status = 'sourced';
    $claim->save();

    $this->get("/variabel/{$variable->slug}")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('variable.review_status', 'sourced')
        ->has('variable.sources', 1)
        ->where('variable.sources.0.title', 'Sumber uji'));
});
