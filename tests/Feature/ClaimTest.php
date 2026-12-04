<?php

use App\Models\Claim;
use App\Models\Source;
use App\Models\Theory;
use App\Services\GraphService;
use Database\Seeders\BranchSeeder;

beforeEach(function () {
    $this->seed(BranchSeeder::class);
    $this->artisan('unifisika:seed-import', ['path' => 'database/seed/peta-awal.json'])->assertSuccessful();
});

it('menampilkan seed sebagai unverified pada setiap simpul, tepi relasi, dan variabel di graf', function () {
    $graph = $this->getJson('/graf.json')->assertOk()->json();

    expect(collect($graph['nodes'])->pluck('review_status')->unique()->all())->toBe(['unverified'])
        ->and(collect($graph['edges'])->where('kind', 'relation')->pluck('review_status')->unique()->all())->toBe(['unverified'])
        ->and(collect($graph['variables'])->pluck('review_status')->unique()->all())->toBe(['unverified']);
});

it('memberi lencana status tinjauan untuk setiap isian kartu; seed tampil unverified', function () {
    $theory = Theory::orderBy('id')->first();

    $review = $this->getJson("/teori/{$theory->slug}")->assertOk()->json('review');

    expect(array_keys($review))->toBe(['*', ...GraphService::REVIEWED_FIELDS])
        ->and(array_unique(array_values($review)))->toBe(['unverified']);
});

it('memakai klaim per kolom (locale aktif lebih dulu) di atas klaim seluruh baris, beserta sumbernya', function () {
    $theory = Theory::orderBy('id')->first();
    $source = Source::create(['title' => 'Sumber uji', 'url' => 'https://example.org/uji', 'kind' => 'web']);

    $verified = new Claim(['field' => 'summary', 'locale' => 'id', 'origin' => 'admin', 'source_id' => $source->id]);
    $verified->review_status = 'verified';
    $theory->claims()->save($verified);

    $sourced = new Claim(['field' => 'idea', 'locale' => null, 'origin' => 'web']);
    $sourced->review_status = 'sourced';
    $theory->claims()->save($sourced);

    $detail = $this->getJson("/teori/{$theory->slug}")->assertOk()->json();

    expect($detail['review']['summary'])->toBe('verified')
        ->and($detail['review']['idea'])->toBe('sourced')
        ->and($detail['review']['gap'])->toBe('unverified')
        ->and($detail['review']['*'])->toBe('unverified')
        ->and($detail['sources'])->toBe([[
            'title' => 'Sumber uji', 'authors' => null, 'year' => null, 'url' => 'https://example.org/uji', 'kind' => 'web',
        ]]);

    // Klaim id tidak berlaku untuk locale en: isian itu jatuh ke klaim seluruh baris.
    $en = $this->withSession(['locale' => 'en'])->getJson("/teori/{$theory->slug}")->json('review');
    expect($en['summary'])->toBe('unverified')->and($en['idea'])->toBe('sourced');
});

it('memperbarui status tinjauan simpul di graf setelah klaim seluruh baris berubah', function () {
    $theory = Theory::orderBy('id')->first();
    $this->getJson('/graf.json')->assertOk();

    $claim = $theory->claims()->where('field', Claim::WHOLE_ROW)->first();
    $claim->review_status = 'sourced';
    $claim->save();

    $node = collect($this->getJson('/graf.json')->json('nodes'))->firstWhere('id', "t:{$theory->slug}");
    expect($node['review_status'])->toBe('sourced');
});
