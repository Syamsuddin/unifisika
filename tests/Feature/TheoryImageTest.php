<?php

use App\Console\Commands\TheoryImagesCommand;
use App\Models\Branch;
use App\Models\Claim;
use App\Models\Media;
use App\Models\Revision;
use App\Models\Theory;
use App\Models\User;
use App\Services\ReviewService;
use Database\Seeders\BranchSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

// Gambar teori (docs/07 theories.image_media_id; Mode Pembaruan 2026-12-17). Isi uji netral: teori, media,
// dan kredit memakai placeholder, bukan fakta fisika (docs/20).
beforeEach(function () {
    Storage::fake('public');
    $this->seed(BranchSeeder::class);
    $this->admin = User::factory()->role('admin')->create();
    $this->theory = Theory::create([
        'branch_id' => Branch::orderBy('id')->value('id'),
        'slug' => 'teori-gambar-uji',
        'name' => ['id' => 'Teori gambar uji', 'en' => 'Image test theory'],
        'summary' => ['id' => 'Ringkasan uji'],
        'category' => 'classical',
    ]);
});

function imageMedia(string $name = 'gambar-uji'): Media
{
    Storage::disk('public')->put("media/{$name}.webp", 'isi');

    return Media::create([
        'path' => "media/{$name}.webp", 'mime' => 'image/webp', 'width' => 40, 'height' => 30,
        'license' => 'Lisensi uji', 'attribution' => 'Atribusi uji', 'source_url' => "https://example.test/{$name}",
    ]);
}

function imagePayload(Theory $theory, array $overrides = []): array
{
    return array_replace([
        'branch_id' => $theory->branch_id,
        'slug' => $theory->slug,
        'name' => ['id' => 'Teori gambar uji', 'en' => 'Image test theory'],
        'summary' => ['id' => 'Ringkasan uji', 'en' => null],
        'category' => 'classical',
        'evidence_status' => 'established',
        'is_candidate' => false,
        'is_framework_root' => false,
        'review_status' => 'unverified',
        'source_id' => null,
    ], $overrides);
}

/** Paket gambar.json di folder sementara; berkas raster dibuat GD agar mime terbaca dari isinya. */
function imagePackage(array $rows, array $files): string
{
    $dir = sys_get_temp_dir().'/paket-gambar-'.uniqid();
    mkdir("{$dir}/berkas", 0777, true);
    foreach ($files as $file => $kind) {
        if ($kind === 'svg') {
            file_put_contents("{$dir}/{$file}", '<svg xmlns="http://www.w3.org/2000/svg" width="4" height="4"/>');

            continue;
        }
        $image = imagecreatetruecolor(32, 24);
        imagewebp($image, "{$dir}/{$file}");
    }
    file_put_contents("{$dir}/gambar.json", json_encode(['format' => 'unifisika.theory-images.v1', 'images' => $rows]));

    return $dir;
}

function imageRow(array $overrides = []): array
{
    return array_replace([
        'theory_slug' => 'teori-gambar-uji', 'file' => 'berkas/a.webp',
        'license' => 'Lisensi uji', 'attribution' => 'Atribusi uji', 'source_url' => 'https://example.test/a',
    ], $overrides);
}

it('menawarkan media di form teori dan memasang gambar lewat form dengan satu revisi', function () {
    $media = imageMedia();

    $this->actingAs($this->admin)->get("/admin/teori/{$this->theory->id}/ubah")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Admin/TheoryForm')
        ->where('mediaOptions.0.value', $media->id)
        ->where('mediaOptions.0.photo.attribution', 'Atribusi uji')
        ->where('theory.image_media_id', null));

    $this->actingAs($this->admin)->put("/admin/teori/{$this->theory->id}", imagePayload($this->theory, ['image_media_id' => $media->id]))
        ->assertSessionHasNoErrors();

    expect($this->theory->refresh()->image_media_id)->toBe($media->id);
    $revision = Revision::where('subject_type', 'theory')->where('subject_id', $this->theory->id)->latest('id')->first();
    expect($revision->before['image_media_id'])->toBeNull()->and($revision->after['image_media_id'])->toBe($media->id);
});

it('membiarkan gambar bila form tidak mengirim image_media_id, dan melepasnya bila dikirim kosong', function () {
    $media = imageMedia();
    $this->theory->forceFill(['image_media_id' => $media->id])->save();

    $this->actingAs($this->admin)->put("/admin/teori/{$this->theory->id}", imagePayload($this->theory))->assertSessionHasNoErrors();
    expect($this->theory->refresh()->image_media_id)->toBe($media->id);

    $this->actingAs($this->admin)->put("/admin/teori/{$this->theory->id}", imagePayload($this->theory, ['image_media_id' => '']))
        ->assertSessionHasNoErrors();
    expect($this->theory->refresh()->image_media_id)->toBeNull();
});

it('menolak image_media_id yang tidak ada di tabel media', function () {
    $this->actingAs($this->admin)->putJson("/admin/teori/{$this->theory->id}", imagePayload($this->theory, ['image_media_id' => 999999]))
        ->assertUnprocessable()->assertJsonValidationErrors('image_media_id');
});

it('menyertakan gambar beserta lisensi, atribusi, dan URL sumber di kartu teori; tanpa gambar bernilai null', function () {
    $this->getJson('/teori/teori-gambar-uji')->assertOk()->assertJsonPath('image', null);

    $media = imageMedia();
    app(ReviewService::class)->setTheoryImage($this->theory, $media, $this->admin);

    $this->getJson('/teori/teori-gambar-uji')->assertOk()
        ->assertJsonPath('image.url', Storage::disk('public')->url($media->path))
        ->assertJsonPath('image.license', 'Lisensi uji')
        ->assertJsonPath('image.attribution', 'Atribusi uji')
        ->assertJsonPath('image.source_url', 'https://example.test/gambar-uji');
});

it('memasang gambar tanpa mengubah klaim seluruh baris teori (status tinjauan isi tetap)', function () {
    $this->actingAs($this->admin)->put("/admin/teori/{$this->theory->id}", imagePayload($this->theory, ['review_status' => 'sourced']))
        ->assertSessionHasNoErrors();
    $revisions = Revision::count();

    app(ReviewService::class)->setTheoryImage($this->theory, imageMedia(), $this->admin);

    $claim = $this->theory->claims()->where('field', Claim::WHOLE_ROW)->sole();
    expect($claim->review_status)->toBe('sourced')->and($claim->origin)->toBe('admin')
        ->and(Revision::count())->toBe($revisions + 1);
});

it('tidak membiarkan usulan atau impor memasang gambar teori: kolom gambar di luar THEORY_FIELDS', function () {
    // ProposalService::theoryAttributes dan applyTheoryProposal sama-sama menyaring baris dengan THEORY_FIELDS.
    expect(ReviewService::THEORY_FIELDS)->not->toContain('image_media_id');
});

it('menghapus media melepas gambar teori dengan satu revisi, dan daftar media menghitung teori pemakainya', function () {
    $media = imageMedia();
    app(ReviewService::class)->setTheoryImage($this->theory, $media, $this->admin);

    $this->actingAs($this->admin)->get('/admin/media')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('media.data.0.theories_count', 1)
        ->where('media.data.0.people_count', 0));

    $this->actingAs($this->admin)->from('/admin/media')->delete("/admin/media/{$media->id}")->assertSessionHas('success');

    expect($this->theory->refresh()->image_media_id)->toBeNull()->and(Media::count())->toBe(0);
    $revision = Revision::where('subject_type', 'theory')->where('subject_id', $this->theory->id)->latest('id')->first();
    expect($revision->before['image_media_id'])->toBe($media->id)->and($revision->after['image_media_id'])->toBeNull();
    Storage::disk('public')->assertMissing($media->path);
});

it('mengembalikan revisi memulihkan gambar, tetapi melepasnya bila medianya sudah dihapus', function () {
    $media = imageMedia();
    $review = app(ReviewService::class);
    $review->setTheoryImage($this->theory, $media, $this->admin);
    $review->setTheoryImage($this->theory, null, $this->admin);
    $detach = Revision::where('subject_type', 'theory')->latest('id')->first();

    $this->actingAs($this->admin)->post("/admin/riwayat/{$detach->id}/kembalikan")->assertSessionHasNoErrors();
    expect($this->theory->refresh()->image_media_id)->toBe($media->id);

    $review->setTheoryImage($this->theory, null, $this->admin);
    $detach = Revision::where('subject_type', 'theory')->latest('id')->first();
    $media->delete();
    $this->actingAs($this->admin)->post("/admin/riwayat/{$detach->id}/kembalikan")->assertSessionHasNoErrors();
    expect($this->theory->refresh()->image_media_id)->toBeNull();
});

describe('unifisika:theory-images', function () {
    it('memasang gambar dari paket dengan media berkredit dan revisi; uji kering tidak menulis', function () {
        $dir = imagePackage([imageRow()], ['berkas/a.webp' => 'webp']);

        $this->artisan('unifisika:theory-images', ['dir' => $dir, '--dry-run' => true])->assertSuccessful();
        expect(Media::count())->toBe(0);

        $this->artisan('unifisika:theory-images', ['dir' => $dir])->assertSuccessful();
        $media = Media::sole();
        expect($this->theory->refresh()->image_media_id)->toBe($media->id)
            ->and($media->mime)->toBe('image/webp')
            ->and($media->only(['license', 'attribution', 'source_url', 'width', 'height']))->toBe([
                'license' => 'Lisensi uji', 'attribution' => 'Atribusi uji', 'source_url' => 'https://example.test/a', 'width' => 32, 'height' => 24,
            ])
            ->and($media->uploaded_by)->toBe($this->admin->id);
        Storage::disk('public')->assertExists($media->path);
    });

    it('tidak menimpa teori yang sudah bergambar; dijalankan ulang tidak menggandakan media', function () {
        $dir = imagePackage([imageRow()], ['berkas/a.webp' => 'webp']);

        $this->artisan('unifisika:theory-images', ['dir' => $dir])->assertSuccessful();
        $this->artisan('unifisika:theory-images', ['dir' => $dir])->assertSuccessful();

        expect(Media::count())->toBe(1);
    });

    it('--timpa mengganti infografis paket dengan satu revisi dan menghapus media lama; uji kering tidak menulis', function () {
        $old = imageMedia('lama');
        $old->forceFill(['attribution' => TheoryImagesCommand::INFOGRAPHIC.' (cuplikan uji)', 'source_url' => 'https://example.test/teori-lama'])->save();
        $this->theory->forceFill(['image_media_id' => $old->id])->save();
        $dir = imagePackage([imageRow()], ['berkas/a.webp' => 'webp']);

        $this->artisan('unifisika:theory-images', ['dir' => $dir])->assertSuccessful();
        expect($this->theory->refresh()->image_media_id)->toBe($old->id);

        $this->artisan('unifisika:theory-images', ['dir' => $dir, '--timpa' => true, '--dry-run' => true])->assertSuccessful();
        expect($this->theory->refresh()->image_media_id)->toBe($old->id)->and(Media::count())->toBe(1);

        $revisions = Revision::where('subject_type', 'theory')->count();
        $this->artisan('unifisika:theory-images', ['dir' => $dir, '--timpa' => true])->assertSuccessful();

        $media = Media::sole();
        expect($media->id)->not->toBe($old->id)
            ->and($this->theory->refresh()->image_media_id)->toBe($media->id)
            ->and($media->source_url)->toBe('https://example.test/a')
            ->and(Revision::where('subject_type', 'theory')->count())->toBe($revisions + 1);
        Storage::disk('public')->assertMissing('media/lama.webp');
        Storage::disk('public')->assertExists($media->path);
    });

    it('--timpa juga mengganti media ber-URL sumber sama, tetapi melewati berkas yang isinya identik', function () {
        $dir = imagePackage([imageRow()], ['berkas/a.webp' => 'webp']);
        $this->artisan('unifisika:theory-images', ['dir' => $dir])->assertSuccessful();
        $first = Media::sole();

        $this->artisan('unifisika:theory-images', ['dir' => $dir, '--timpa' => true])->assertSuccessful();
        expect(Media::sole()->id)->toBe($first->id);

        $image = imagecreatetruecolor(32, 24);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 10, 10));
        imagewebp($image, "{$dir}/berkas/a.webp");
        $this->artisan('unifisika:theory-images', ['dir' => $dir, '--timpa' => true])->assertSuccessful();

        expect(Media::sole()->id)->not->toBe($first->id);
        Storage::disk('public')->assertMissing($first->path);
    });

    it('--timpa tidak menyentuh gambar pilihan admin dari sumber lain', function () {
        $chosen = imageMedia('pilihan-admin');
        $this->theory->forceFill(['image_media_id' => $chosen->id])->save();
        $dir = imagePackage([imageRow()], ['berkas/a.webp' => 'webp']);

        $this->artisan('unifisika:theory-images', ['dir' => $dir, '--timpa' => true])
            ->expectsOutputToContain('tidak ditimpa (gambar terpasang bukan dari paket')
            ->assertSuccessful();

        expect($this->theory->refresh()->image_media_id)->toBe($chosen->id)->and(Media::count())->toBe(1);
        Storage::disk('public')->assertExists('media/pilihan-admin.webp');
    });

    it('--timpa tidak menghapus media lama yang masih dipakai teori lain', function () {
        $old = imageMedia('bersama');
        $old->forceFill(['attribution' => TheoryImagesCommand::INFOGRAPHIC.' (cuplikan uji)'])->save();
        $other = Theory::create([
            'branch_id' => $this->theory->branch_id, 'slug' => 'teori-lain-uji',
            'name' => ['id' => 'Teori lain uji'], 'summary' => ['id' => 'Ringkasan uji'], 'category' => 'classical',
            'image_media_id' => $old->id,
        ]);
        $this->theory->forceFill(['image_media_id' => $old->id])->save();
        $dir = imagePackage([imageRow()], ['berkas/a.webp' => 'webp']);

        $this->artisan('unifisika:theory-images', ['dir' => $dir, '--timpa' => true])->assertSuccessful();

        expect($this->theory->refresh()->image_media_id)->not->toBe($old->id)
            ->and($other->refresh()->image_media_id)->toBe($old->id)
            ->and(Media::whereKey($old->id)->exists())->toBeTrue();
        Storage::disk('public')->assertExists('media/bersama.webp');
    });

    it('menolak baris tanpa kredit, SVG, teori tak dikenal, dan jalur berkas keluar paket', function (array $row, array $files) {
        $dir = imagePackage([imageRow($row)], $files);

        $this->artisan('unifisika:theory-images', ['dir' => $dir])->assertFailed();

        expect(Media::count())->toBe(0)->and($this->theory->refresh()->image_media_id)->toBeNull();
    })->with([
        'tanpa lisensi' => [['license' => ''], ['berkas/a.webp' => 'webp']],
        'tanpa atribusi' => [['attribution' => ''], ['berkas/a.webp' => 'webp']],
        'url sumber bukan http' => [['source_url' => 'javascript:alert(1)'], ['berkas/a.webp' => 'webp']],
        'svg' => [['file' => 'berkas/a.svg'], ['berkas/a.svg' => 'svg']],
        'teori tak dikenal' => [['theory_slug' => 'tidak-ada'], ['berkas/a.webp' => 'webp']],
        'keluar paket' => [['file' => '../a.webp'], ['berkas/a.webp' => 'webp']],
    ]);
});
