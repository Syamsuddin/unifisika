<?php

use App\Models\Branch;
use App\Models\CandidateScore;
use App\Models\Claim;
use App\Models\Criterion;
use App\Models\Experiment;
use App\Models\OpenProblem;
use App\Models\Relation;
use App\Models\Source;
use App\Models\Theory;
use App\Models\User;
use App\Models\Variable;
use App\Services\GraphService;
use Database\Seeders\BranchSeeder;
use Database\Seeders\CriterionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

// F-23 — API baca publik v1 (docs/23; kontrak docs/08 §API baca v1; cakupan docs/13 "Feature — API v1").
// Isi uji sengaja netral (bukan fakta fisika, docs/20): slug, nama, dan relasi hanya membentuk data uji.

/** Rumpun pertama menurut urutan tampil `/api/v1/rumpun`. */
function apiBranch(): Branch
{
    return Branch::orderBy('sort_order')->orderBy('id')->first();
}

function apiTheory(string $slug, array $attributes = []): Theory
{
    return Theory::create([
        'branch_id' => apiBranch()->id,
        'slug' => $slug,
        'name' => ['id' => "Nama {$slug}", 'en' => "Name {$slug}"],
        'summary' => ['id' => "Ringkasan {$slug}", 'en' => "Summary {$slug}"],
        'category' => 'core',
        ...$attributes,
    ]);
}

function apiRelation(Theory $from, Theory $to, string $type = 'inherits', ?string $basis = null): Relation
{
    return Relation::create(['from_theory_id' => $from->id, 'to_theory_id' => $to->id, 'type' => $type, 'basis' => $basis]);
}

function apiClaim(mixed $subject, string $field, ?string $locale, string $status, ?Source $source = null): Claim
{
    $claim = new Claim(['field' => $field, 'locale' => $locale, 'origin' => 'admin', 'source_id' => $source?->id]);
    $claim->review_status = $status;
    $subject->claims()->save($claim);

    return $claim;
}

function apiVariable(string $slug, bool $generic = false): Variable
{
    return Variable::create([
        'slug' => $slug, 'symbol' => "sim-{$slug}", 'name' => ['id' => "Variabel {$slug}"],
        'unit' => 'u', 'dimension' => 'd', 'kind' => 'quantity', 'is_generic' => $generic,
    ]);
}

function apiUse(Theory $theory, Variable $variable, ?array $note = null): void
{
    DB::table('theory_variable')->insert([
        'theory_id' => $theory->id, 'variable_id' => $variable->id, 'sort_order' => 0,
        'note' => $note === null ? null : json_encode($note),
    ]);
    app(GraphService::class)->flush(); // tulis pivot lewat DB::table tidak memicu observer
}

/** Setiap respons sukses: amplop `{data, meta}` docs/08, cache publik 5 menit, tanpa cookie. */
function apiOk(TestResponse $response, string $locale = 'id'): TestResponse
{
    $response->assertOk()
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonPath('meta.api_version', 'v1')
        ->assertJsonPath('meta.locale', $locale)
        ->assertJsonStructure(['data', 'meta' => ['api_version', 'locale', 'generated_at', 'license']]);
    expect($response->headers->get('Cache-Control'))->toContain('public')->toContain('max-age=300')
        ->and($response->headers->getCookies())->toBe([]);

    return $response;
}

function apiError(TestResponse $response, int $status, string $code): TestResponse
{
    $response->assertStatus($status)->assertJsonPath('error.code', $code)->assertJsonStructure(['error' => ['code', 'message']]);
    expect($response->headers->get('Content-Type'))->toBe('application/json')
        ->and($response->getContent())->not->toContain('<html');

    return $response;
}

/** Semua objek ber-`slug` di dalam data yang membawa `url` ke halaman teori/masalah harus membawa `review_status`. */
function apiObjects(array $data): array
{
    $found = [];
    $walk = function ($node) use (&$walk, &$found) {
        if (! is_array($node)) {
            return;
        }
        if (isset($node['slug'], $node['url'])) {
            $found[] = $node;
        }
        foreach ($node as $child) {
            $walk($child);
        }
    };
    $walk($data);

    return $found;
}

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

describe('delapan titik mengembalikan bentuk docs/08', function () {
    beforeEach(function () {
        $this->a = apiTheory('teori-a', ['evidence_status' => 'established', 'pillar' => 'gr']);
        $this->b = apiTheory('teori-b', ['evidence_status' => 'established', 'pillar' => 'qm', 'problem' => ['id' => 'Masalah b'], 'idea' => ['id' => 'Ide b']]);
        $this->c = apiTheory('teori-c', ['category' => 'extension', 'is_candidate' => true, 'evidence_status' => 'speculative']);
        apiRelation($this->a, $this->b, 'inherits');
        apiRelation($this->c, $this->b, 'limit_of', 'author_claim');
        apiRelation($this->a, $this->c, 'conflicts_with');
        $this->b->equations()->create(['latex' => 'x = y', 'name' => ['id' => 'Persamaan b']]);
        $this->b->regimes()->create(['axis' => 'length_m', 'min_exp' => -2, 'max_exp' => 3, 'tested' => true, 'fuzzy' => false]);

        $this->experiment = Experiment::create(['slug' => 'eksperimen-x', 'name' => ['id' => 'Eksperimen x']]);
        $this->experiment->theories()->attach($this->b->id, ['outcome' => 'tests']);
        $this->problem = OpenProblem::create(['slug' => 'masalah-p', 'name' => ['id' => 'Masalah p'], 'description' => ['id' => 'Deskripsi p']]);
        $this->problem->theories()->attach($this->b->id, ['role' => 'involves']);
        $this->problem->theories()->attach($this->c->id, ['role' => 'addresses']);

        $this->v = apiVariable('v1');
        apiUse($this->b, $this->v, ['id' => 'peran di b']);
        apiUse($this->c, $this->v);

        $source = Source::create(['title' => 'Sumber uji', 'url' => 'https://example.org/uji', 'kind' => 'web']);
        apiClaim($this->b, '*', null, 'verified', $source);
        apiClaim($this->v, '*', null, 'sourced', $source);
    });

    it('/api/v1/rumpun: daftar {slug, name, weight, counts} + meta halaman', function () {
        $response = apiOk($this->getJson('/api/v1/rumpun?per_halaman=2'));

        $response->assertJsonPath('meta.page', 1)->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', Branch::count())
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', apiBranch()->slug)
            ->assertJsonPath('data.0.counts', ['theories' => 3, 'established' => 2]);
        expect(array_keys($response->json('data.0')))->toContain('slug', 'name', 'weight', 'counts');
    });

    it('/api/v1/teori: daftar objek teori dengan review_status dan url, beserta saringan', function () {
        $response = apiOk($this->getJson('/api/v1/teori'));

        $response->assertJsonPath('meta.total', 3)->assertJsonPath('data.1.slug', 'teori-b')
            ->assertJsonPath('data.1.review_status', 'verified')
            ->assertJsonPath('data.1.url', route('theory.show', 'teori-b'));
        expect(array_keys($response->json('data.0')))->toBe([
            'slug', 'name', 'branch', 'category', 'pillar', 'evidence_status', 'is_candidate', 'year_label', 'summary',
            'review_status', 'url', 'fallback',
        ]);

        expect($this->getJson('/api/v1/teori?pilar=qm')->json('data.*.slug'))->toBe(['teori-b'])
            ->and($this->getJson('/api/v1/teori?status=speculative')->json('data.*.slug'))->toBe(['teori-c'])
            ->and($this->getJson('/api/v1/teori?kategori=extension')->json('data.*.slug'))->toBe(['teori-c'])
            ->and($this->getJson('/api/v1/teori?rumpun='.apiBranch()->slug)->json('meta.total'))->toBe(3)
            ->and($this->getJson('/api/v1/teori?rumpun='.Branch::where('id', '!=', apiBranch()->id)->value('slug'))->json('meta.total'))->toBe(0)
            ->and($this->getJson('/api/v1/teori?per_halaman=2&halaman=2')->json('data.*.slug'))->toBe(['teori-c']);
    });

    it('/api/v1/teori?q= mencocokkan nama dan ringkasan di kedua locale, tanpa disisipkan ke SQL', function () {
        expect($this->getJson('/api/v1/teori?q=NAME%20TEORI-A')->json('data.*.slug'))->toBe(['teori-a'])
            ->and($this->getJson('/api/v1/teori?q=ringkasan%20teori-c')->json('data.*.slug'))->toBe(['teori-c'])
            ->and($this->getJson('/api/v1/teori?q=teori-')->json('meta.total'))->toBe(3)
            ->and($this->getJson('/api/v1/teori?q='.urlencode("' OR 1=1 -- %"))->json('meta.total'))->toBe(0)
            ->and(Theory::count())->toBe(3);
    });

    it('/api/v1/teori/{slug}: objek daftar + isi detail, klaim, dan sumber', function () {
        $response = apiOk($this->getJson('/api/v1/teori/teori-b'));
        $data = $response->json('data');

        expect(array_keys($data))->toContain(
            'slug', 'name', 'branch', 'category', 'pillar', 'evidence_status', 'is_candidate', 'year_label', 'summary', 'review_status', 'url',
            'problem', 'idea', 'postulates', 'gap', 'equations', 'variables', 'people', 'experiments', 'open_problems', 'regimes',
            'toe_index', 'claims', 'sources',
        )
            ->and($data['problem'])->toBe('Masalah b')
            ->and($data['equations'][0])->toMatchArray(['latex' => 'x = y', 'name' => 'Persamaan b'])
            ->and($data['variables'][0])->toMatchArray(['slug' => 'v1', 'note' => 'peran di b'])
            ->and($data['experiments'][0])->toMatchArray(['slug' => 'eksperimen-x', 'outcome' => 'tests', 'review_status' => 'unverified'])
            ->and($data['open_problems'][0])->toMatchArray(['slug' => 'masalah-p', 'role' => 'involves', 'url' => route('frontier.show', 'masalah-p')])
            ->and($data['regimes'][0])->toMatchArray(['axis' => 'length_m', 'min_exp' => -2.0, 'max_exp' => 3.0, 'tested' => true, 'review_status' => 'unverified'])
            ->and($data['toe_index'])->toHaveKeys(['profile', 'index', 'components', 'k', 'frameworks'])
            ->and($data['toe_index']['profile'])->toBe('inti')
            ->and($data['claims'])->toBe([[
                'field' => '*', 'locale' => null, 'origin' => 'admin', 'confidence' => 'medium', 'review_status' => 'verified',
                'source_id' => Source::value('id'),
            ]])
            ->and($data['sources'])->toBe([[
                'id' => Source::value('id'), 'title' => 'Sumber uji', 'authors' => null, 'year' => null, 'url' => 'https://example.org/uji', 'kind' => 'web',
            ]]);
        foreach (apiObjects($data) as $object) {
            expect($object)->toHaveKey('review_status');
        }
    });

    it('/api/v1/teori/{slug}/relasi: leluhur, keturunan, limit, konflik, dan lewat variabel', function () {
        $data = apiOk($this->getJson('/api/v1/teori/teori-b/relasi'))->json('data');

        expect(array_keys($data))->toContain('ancestors', 'descendants', 'limits', 'conflicts', 'via_variables')
            ->and($data['ancestors'][0])->toMatchArray(['type' => 'inherits', 'label' => null, 'basis' => null, 'depth' => 1])
            ->and($data['ancestors'][0]['theory'])->toMatchArray(['slug' => 'teori-a', 'name' => 'Nama teori-a', 'url' => route('theory.show', 'teori-a')])
            ->and($data['descendants'])->toBe([])
            ->and($data['limits'][0])->toMatchArray(['type' => 'limit_of', 'basis' => 'author_claim', 'direction' => 'incoming'])
            ->and($data['limits'][0]['theory']['slug'])->toBe('teori-c')
            ->and($data['conflicts'])->toBe([])
            ->and($data['via_variables'][0])->toMatchArray(['variables' => ['v1']])
            ->and($data['via_variables'][0]['theory']['slug'])->toBe('teori-c');

        expect($this->getJson('/api/v1/teori/teori-a/relasi')->json('data.conflicts.0.theory.slug'))->toBe('teori-c');
    });

    it('/api/v1/variabel/{slug}: identitas + teori pemakai {slug, name, note} + klaim dan sumber', function () {
        $data = apiOk($this->getJson('/api/v1/variabel/v1'))->json('data');

        expect(array_keys($data))->toContain('slug', 'symbol', 'name', 'unit', 'dimension', 'value', 'kind', 'is_generic', 'evolution', 'theories', 'claims', 'sources')
            ->and($data['review_status'])->toBe('sourced')
            ->and($data['url'])->toBe(route('variables.show', 'v1'))
            ->and(array_column($data['theories'], 'slug'))->toBe(['teori-b', 'teori-c'])
            ->and($data['theories'][0])->toMatchArray(['name' => 'Nama teori-b', 'note' => 'peran di b', 'review_status' => 'verified'])
            ->and($data['claims'][0]['review_status'])->toBe('sourced')
            ->and($data['sources'][0]['title'])->toBe('Sumber uji');
    });

    it('/api/v1/masalah: daftar masalah + teori terkait {slug, name, role} + review_status dan url', function () {
        $response = apiOk($this->getJson('/api/v1/masalah'));

        $response->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.slug', 'masalah-p')
            ->assertJsonPath('data.0.criterion', null)
            ->assertJsonPath('data.0.review_status', 'unverified')
            ->assertJsonPath('data.0.url', route('frontier.show', 'masalah-p'))
            ->assertJsonPath('data.0.theories.0.slug', 'teori-b')
            ->assertJsonPath('data.0.theories.0.role', 'involves')
            ->assertJsonPath('data.0.theories.1.role', 'addresses');
        expect(array_keys($response->json('data.0')))->toContain('slug', 'name', 'description', 'severity', 'status', 'criterion', 'theories', 'review_status', 'url')
            ->and($this->getJson('/api/v1/masalah?rumpun='.Branch::where('id', '!=', apiBranch()->id)->value('slug'))->json('meta.total'))->toBe(0);
    });

    it('/api/v1/masalah membawa syarat ToE yang tertaut lewat criteria.open_problem_id', function () {
        $this->seed(CriterionSeeder::class);
        Criterion::where('code', 'S02')->update(['open_problem_id' => $this->problem->id]);

        $this->getJson('/api/v1/masalah')->assertJsonPath('data.0.criterion.code', 'S02');
    });

    it('/api/v1/jalur: {found, nodes, edges} berurutan dari `dari` ke `ke`', function () {
        $data = apiOk($this->getJson('/api/v1/jalur?dari=teori-a&ke=teori-b'))->json('data');

        expect($data['found'])->toBeTrue()
            ->and(array_column($data['nodes'], 'slug'))->toBe(['teori-a', 'teori-b'])
            ->and($data['nodes'][0])->toHaveKeys(['review_status', 'url'])
            ->and($data['edges'][0])->toMatchArray(['type' => 'inherits', 'source' => 'teori-a', 'target' => 'teori-b']);

        $lonely = apiTheory('teori-sendiri');
        expect($this->getJson("/api/v1/jalur?dari=teori-a&ke={$lonely->slug}")->json('data'))
            ->toBe(['found' => false, 'nodes' => [], 'edges' => []]);
    });

    it('/api/v1/indeks: garis dasar tanpa himpunan, dengan komponen, k, kelengkapan, dan tanda', function () {
        $this->seed(CriterionSeeder::class);
        $data = apiOk($this->getJson('/api/v1/indeks'))->json('data');

        expect(array_keys($data))->toContain('profile', 'computed_at', 'index', 'components', 'k', 'frameworks', 'completeness', 'flags')
            ->and($data['profile'])->toBe('inti')
            ->and($data['set'])->toBe('baseline')
            ->and($data['components'])->toHaveKeys(['G', 'U', 'R', 'P'])
            ->and($data['k'])->toBe(count($data['frameworks']))
            ->and($data['completeness'])->toHaveKeys(['branch_coverage', 'connectedness', 'verification', 'criteria_recorded'])
            ->and($data['flags'])->toContain('curation_insufficient')
            ->and($data)->not->toHaveKey('index_inti');

        expect($this->getJson('/api/v1/indeks?profil=ketat')->json('data'))->toHaveKey('index_inti')
            ->and($this->getJson('/api/v1/indeks?profil=tak-dikenal')->json('data.profile'))->toBe('inti');
    });
});

describe('bahasa', function () {
    it('bahasa=en mengembalikan teks en bila ada, dan teks id dengan fallback: true bila kosong', function () {
        apiTheory('lengkap');
        apiTheory('belum', ['name' => ['id' => 'Hanya indonesia'], 'summary' => ['id' => 'Ringkasan saja']]);

        $data = apiOk($this->getJson('/api/v1/teori?bahasa=en'), 'en')->json('data');

        expect($data[0])->toMatchArray(['name' => 'Name lengkap', 'summary' => 'Summary lengkap', 'fallback' => false])
            ->and($data[1])->toMatchArray(['name' => 'Hanya indonesia', 'summary' => 'Ringkasan saja', 'fallback' => true])
            ->and($this->getJson('/api/v1/teori/belum?bahasa=en')->json('data'))->toMatchArray(['name' => 'Hanya indonesia', 'fallback' => true])
            ->and($this->getJson('/api/v1/teori/belum')->json('data.fallback'))->toBeFalse();
    });

    it('fallback berlaku juga untuk kolom pivot dan objek bersarang', function () {
        $t = apiTheory('t');
        $v = apiVariable('vv');
        apiUse($t, $v, ['id' => 'catatan id']);

        expect($this->getJson('/api/v1/variabel/vv?bahasa=en')->json('data'))->toMatchArray(['name' => 'Variabel vv', 'fallback' => true])
            ->and($this->getJson('/api/v1/variabel/vv?bahasa=en')->json('data.theories.0'))->toMatchArray(['note' => 'catatan id', 'fallback' => true])
            ->and($this->getJson('/api/v1/teori/t?bahasa=en')->json('data.variables.0'))->toMatchArray(['note' => 'catatan id', 'fallback' => true]);
    });

    it('review_status = status terendah di antara klaim pada locale yang diminta', function () {
        $t = apiTheory('berstatus');
        $source = Source::create(['title' => 'Sumber', 'kind' => 'paper']);
        apiClaim($t, '*', null, 'verified', $source);
        apiClaim($t, 'name', 'en', 'unverified');
        apiClaim($t, 'summary', 'id', 'sourced', $source);

        expect($this->getJson('/api/v1/teori/berstatus')->json('data.review_status'))->toBe('sourced')
            ->and($this->getJson('/api/v1/teori/berstatus?bahasa=en')->json('data.review_status'))->toBe('unverified')
            ->and(array_column($this->getJson('/api/v1/teori/berstatus')->json('data.claims'), 'locale'))->toBe([null, 'id'])
            ->and(array_column($this->getJson('/api/v1/teori/berstatus?bahasa=en')->json('data.claims'), 'locale'))->toBe([null, 'en']);
    });

    it('teori tanpa klaim bertanda unverified, tidak pernah disembunyikan', function () {
        apiTheory('polos');

        $this->getJson('/api/v1/teori')->assertJsonPath('data.0.review_status', 'unverified');
    });
});

describe('galat dan batas', function () {
    it('slug salah → 404 amplop JSON pada setiap titik ber-slug', function () {
        $deleted = apiTheory('terhapus');
        $deleted->delete();
        apiTheory('ada');

        apiError($this->getJson('/api/v1/teori/tidak-ada'), 404, 'not_found');
        apiError($this->getJson('/api/v1/teori/terhapus'), 404, 'not_found');
        apiError($this->getJson('/api/v1/teori/Huruf-Besar'), 404, 'not_found');
        apiError($this->getJson('/api/v1/teori/tidak-ada/relasi'), 404, 'not_found');
        apiError($this->getJson('/api/v1/variabel/tidak-ada'), 404, 'not_found');
        apiError($this->getJson('/api/v1/jalur?dari=ada&ke=terhapus'), 404, 'not_found');
        apiError($this->getJson('/api/v1/titik-tak-ada'), 404, 'not_found');
        apiError($this->get('/api/v1/teori/tidak-ada', ['Accept' => 'text/html']), 404, 'not_found');

        expect($this->getJson('/api/v1/teori')->json('data.*.slug'))->toBe(['ada']);
    });

    it('slug variabel peka huruf besar-kecil (docs/07)', function () {
        apiVariable('G');
        apiVariable('g');

        expect($this->getJson('/api/v1/variabel/G')->json('data.slug'))->toBe('G')
            ->and($this->getJson('/api/v1/variabel/g')->json('data.slug'))->toBe('g');
    });

    it('parameter salah → 422 amplop JSON dengan galat per parameter', function (string $query, string $field) {
        apiTheory('ada');

        apiError($this->getJson("/api/v1/{$query}"), 422, 'validation_failed')->assertJsonStructure(['error' => ['fields' => [$field]]]);
    })->with([
        'bahasa' => ['rumpun?bahasa=fr', 'bahasa'],
        'per_halaman > 200' => ['teori?per_halaman=201', 'per_halaman'],
        'halaman 0' => ['teori?halaman=0', 'halaman'],
        'status' => ['teori?status=salah', 'status'],
        'pilar' => ['teori?pilar=salah', 'pilar'],
        'kategori' => ['teori?kategori=salah', 'kategori'],
        'rumpun tak ada' => ['teori?rumpun=tak-ada', 'rumpun'],
        'rumpun masalah' => ['masalah?rumpun=TAK_ADA', 'rumpun'],
        'kedalaman 4' => ['teori/ada/relasi?kedalaman=4', 'kedalaman'],
        'kedalaman 0' => ['teori/ada/relasi?kedalaman=0', 'kedalaman'],
        'jalur tanpa ke' => ['jalur?dari=ada', 'ke'],
        'jalur slug salah bentuk' => ['jalur?dari=ada&ke=Salah%20Bentuk', 'ke'],
        'himpunan tak dikenal' => ['indeks?himpunan=ada,tak-ada', 'himpunan'],
        'himpunan salah bentuk' => ['indeks?himpunan=ada,Salah', 'himpunan'],
        'himpunan > 12' => ['indeks?himpunan='.implode(',', range(1, 13)), 'himpunan'],
    ]);

    it('pesan galat mengikuti bahasa yang diminta', function () {
        expect($this->getJson('/api/v1/teori/tidak-ada')->json('error.message'))->toBe(__('api.errors.not_found', [], 'id'))
            ->and($this->getJson('/api/v1/teori/tidak-ada?bahasa=en')->json('error.message'))->toBe(__('api.errors.not_found', [], 'en'))
            ->and(__('api.errors.not_found', [], 'en'))->not->toBe(__('api.errors.not_found', [], 'id'));
    });

    it('himpunan yang hanya berisi teori math → 422', function () {
        apiTheory('mat', ['category' => 'math']);

        apiError($this->getJson('/api/v1/indeks?himpunan=mat'), 422, 'validation_failed');
    });

    it('metode selain GET → 405 amplop JSON', function (string $method) {
        apiError($this->json($method, '/api/v1/rumpun'), 405, 'method_not_allowed')->assertHeader('Allow', 'GET, HEAD');
    })->with(['POST', 'PUT', 'PATCH', 'DELETE']);

    it('lebih dari 60 permintaan per menit per IP → 429 amplop JSON', function () {
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/v1/rumpun')->assertOk();
        }

        apiError($this->getJson('/api/v1/teori'), 429, 'too_many_requests')->assertHeader('Retry-After');
    });

    it('CORS terbuka hanya untuk GET di /api/v1', function () {
        $this->getJson('/api/v1/rumpun', ['Origin' => 'https://klien.example'])->assertHeader('Access-Control-Allow-Origin', '*');

        $preflight = $this->call('OPTIONS', '/api/v1/rumpun', [], [], [], [
            'HTTP_ORIGIN' => 'https://klien.example', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ]);
        expect($preflight->headers->get('Access-Control-Allow-Methods'))->toBe('GET');

        $this->get('/graf.json', ['Origin' => 'https://klien.example'])->assertHeaderMissing('Access-Control-Allow-Origin');
    });
});

it('tidak ada data pengguna di respons mana pun', function () {
    $reviewer = User::factory()->role('admin')->create(['name' => 'Peninjau Rahasia', 'email' => 'rahasia@example.org']);
    $t = apiTheory('t');
    $other = apiTheory('u');
    apiRelation($t, $other);
    $v = apiVariable('v');
    apiUse($t, $v);
    $p = OpenProblem::create(['slug' => 'p', 'name' => ['id' => 'P'], 'description' => ['id' => 'D']]);
    $p->theories()->attach($t->id, ['role' => 'involves']);
    $source = Source::create(['title' => 'Sumber', 'kind' => 'paper']);
    foreach ([$t, $v, $p] as $subject) {
        $claim = apiClaim($subject, '*', null, 'verified', $source);
        $claim->forceFill(['reviewed_by' => $reviewer->id, 'reviewed_at' => now()])->save();
    }

    foreach (['rumpun', 'teori', 'teori/t', 'teori/t/relasi', 'variabel/v', 'masalah', 'jalur?dari=t&ke=u', 'indeks', 'indeks?himpunan=t,u'] as $path) {
        $body = apiOk($this->getJson("/api/v1/{$path}"))->getContent();

        expect($body)->not->toContain('rahasia@example.org')
            ->not->toContain('Peninjau Rahasia')
            ->not->toContain('reviewed_by')
            ->not->toContain('"email"')
            ->not->toContain('password');
    }
});

describe('Indeks ToE sama dengan /kandidat', function () {
    beforeEach(function () {
        $this->seed(CriterionSeeder::class);
        Branch::where('id', '!=', apiBranch()->id)->update(['weight' => 0]);
        apiBranch()->update(['weight' => 1]);
        $a = apiTheory('mapan-a', ['evidence_status' => 'established', 'category' => 'classical']);
        $b = apiTheory('mapan-b', ['evidence_status' => 'established', 'category' => 'classical']);
        $k1 = apiTheory('kandidat-1', ['category' => 'extension', 'is_candidate' => true, 'evidence_status' => 'speculative']);
        $k2 = apiTheory('kandidat-2', ['category' => 'extension', 'is_candidate' => true, 'evidence_status' => 'speculative']);
        apiTheory('mat', ['category' => 'math']);
        apiRelation($k1, $a, 'limit_of', 'independent');
        apiRelation($k2, $b, 'limit_of');
        foreach ([[$k1, 'S01', 1, 'experimental'], [$k1, 'S08', 0.5, 'independent'], [$k2, 'S02', 1, 'author_claim']] as [$t, $code, $ach, $basis]) {
            CandidateScore::create(['theory_id' => $t->id, 'criterion_id' => Criterion::where('code', $code)->value('id'), 'achievement' => $ach, 'basis' => $basis]);
        }
    });

    /** Props indeks halaman /kandidat untuk query yang sama. */
    function apiCandidatesPage(mixed $test, string $query): array
    {
        $props = null;
        $test->get("/kandidat{$query}")->assertOk()->assertInertia(function (Assert $page) use (&$props) {
            $props = $page->toArray()['props']['index'];
        });

        return $props;
    }

    it('untuk himpunan dan profil yang sama', function (string $profile) {
        $page = apiCandidatesPage($this, "?himpunan=kandidat-1,kandidat-2,mat&profil={$profile}");
        $expected = $profile === 'inti' ? $page['selection']['inti'] : $page['selection']['selected'];

        $data = $this->getJson("/api/v1/indeks?himpunan=kandidat-1,kandidat-2,mat&profil={$profile}")->assertOk()->json('data');

        expect($data['index'])->toBe($expected['value'])
            ->and($data['components'])->toEqual($expected['components'])
            ->and($data['k'])->toBe(count($expected['frameworks']))
            ->and(array_column($data['frameworks'], 'slug'))->toBe(array_column($expected['frameworks'], 'slug'))
            ->and($data['set'])->toBe(['kandidat-1', 'kandidat-2', 'mat'])
            ->and($data['flags'])->toContain('math_excluded')
            ->and($data['excluded'])->toBe(['mat']);
        if ($profile !== 'inti') {
            expect($data['index_inti'])->toBe($page['selection']['inti']['value']);
        }
    })->with(['inti', 'ketat']);

    it('untuk garis dasar dan satu kandidat', function (string $profile) {
        $page = apiCandidatesPage($this, "?profil={$profile}");
        $key = $profile === 'inti' ? 'inti' : 'selected';

        $baseline = $this->getJson("/api/v1/indeks?profil={$profile}")->json('data');
        expect($baseline['index'])->toBe($page['baseline'][$key]['value'])
            ->and($baseline['components'])->toEqual($page['baseline'][$key]['components'])
            ->and(in_array('curation_insufficient', $baseline['flags'], true))->toBe($page['baseline']['insufficient'])
            ->and($baseline['completeness'])->toEqual($page['completeness']);

        $single = $this->getJson("/api/v1/indeks?himpunan=kandidat-1&profil={$profile}")->json('data');
        expect($single['index'])->toBe($page['candidates']['kandidat-1'][$key]['value']);
    })->with(['inti', 'ketat']);

    it('toe_index di detail teori = indeks profil inti satu teori', function () {
        $page = apiCandidatesPage($this, '');

        expect($this->getJson('/api/v1/teori/kandidat-1')->json('data.toe_index.index'))->toBe($page['candidates']['kandidat-1']['inti']['value'])
            ->and($this->getJson('/api/v1/teori/mat')->json('data.toe_index'))->toBeNull();
    });
});

it('kedalaman relasi menelusuri leluhur dan keturunan sampai 3 langkah, tiap teori sekali', function () {
    [$a, $b, $c, $d, $e] = array_map(fn (string $s) => apiTheory($s), ['a', 'b', 'c', 'd', 'e']);
    apiRelation($a, $b);
    apiRelation($b, $c);
    apiRelation($c, $d);
    apiRelation($d, $e);
    apiRelation($a, $c, 'math_prerequisite'); // a dicapai di kedalaman 2 lewat c, tidak diulang lewat b
    apiRelation($b, $d, 'limit_of');           // limit tidak ikut garis leluhur

    $at = fn (int $depth) => $this->getJson("/api/v1/teori/d/relasi?kedalaman={$depth}")->json('data');

    expect(array_column($at(1)['ancestors'], 'theory'))->toHaveCount(1)
        ->and(array_map(fn ($x) => [$x['theory']['slug'], $x['depth'], $x['via']], $at(1)['ancestors']))->toBe([['c', 1, 'd']])
        ->and(array_map(fn ($x) => [$x['theory']['slug'], $x['depth']], $at(2)['ancestors']))->toBe([['c', 1], ['b', 2], ['a', 2]])
        ->and(array_map(fn ($x) => [$x['theory']['slug'], $x['depth']], $at(3)['ancestors']))->toBe([['c', 1], ['b', 2], ['a', 2]])
        ->and(array_map(fn ($x) => $x['theory']['slug'], $at(1)['descendants']))->toBe(['e'])
        ->and($at(1)['limits'][0])->toMatchArray(['direction' => 'incoming'])
        ->and($at(1)['depth'])->toBe(1)
        ->and($this->getJson('/api/v1/teori/d/relasi')->json('data.depth'))->toBe(1);
});

it('meta.license membawa UNIFISIKA_DATA_LICENSE bila terisi', function () {
    config(['app.data_license' => 'Lisensi uji']);

    $this->getJson('/api/v1/rumpun')->assertJsonPath('meta.license', 'Lisensi uji');
});

it('variabel umum tidak dihitung sebagai jalur lewat variabel', function () {
    $a = apiTheory('a');
    $b = apiTheory('b');
    $generic = apiVariable('umum', true);
    apiUse($a, $generic);
    apiUse($b, $generic);

    expect($this->getJson('/api/v1/teori/a/relasi')->json('data.via_variables'))->toBe([]);
});
