<?php

use App\Support\HasTranslations;
use App\Support\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;

function translatableModel(): Model
{
    return new class extends Model
    {
        use HasTranslations;

        protected $guarded = [];

        protected $casts = ['name' => Translatable::class];
    };
}

it('menyimpan objek {id,en} sebagai JSON dan membacanya kembali', function () {
    $model = translatableModel();
    $model->name = ['id' => 'Teks contoh', 'en' => 'Sample text'];

    expect($model->getAttributes()['name'])->toBe('{"id":"Teks contoh","en":"Sample text"}')
        ->and($model->name)->toBe(['id' => 'Teks contoh', 'en' => 'Sample text']);
});

it('mewajibkan kunci id terisi', function (array $value) {
    translatableModel()->name = $value;
})->with([
    'id tidak ada' => [['en' => 'Sample text']],
    'id kosong' => [['id' => '', 'en' => 'Sample text']],
    'id hanya spasi' => [['id' => '   ']],
])->throws(InvalidArgumentException::class, "wajib memiliki teks 'id'");

it('menolak kunci selain id dan en', function () {
    translatableModel()->name = ['id' => 'Teks contoh', 'fr' => 'Texte exemple'];
})->throws(InvalidArgumentException::class, 'kunci tak dikenal: fr');

it('menolak nilai yang bukan objek', function () {
    translatableModel()->name = 'Teks contoh';
})->throws(InvalidArgumentException::class, 'harus berupa objek');

it('menyimpan en kosong sebagai null', function () {
    $model = translatableModel();
    $model->name = ['id' => 'Teks contoh', 'en' => '  '];

    expect($model->name)->toBe(['id' => 'Teks contoh', 'en' => null]);
});

it('t() mengikuti locale aktif dan jatuh ke id bila en kosong', function () {
    $full = translatableModel();
    $full->name = ['id' => 'Teks contoh', 'en' => 'Sample text'];
    $partial = translatableModel();
    $partial->name = ['id' => 'Teks contoh'];

    App::setLocale('en');

    expect($full->t('name'))->toBe('Sample text')
        ->and($full->translation('name'))->toBe(['text' => 'Sample text', 'fallback' => false])
        ->and($partial->t('name'))->toBe('Teks contoh')
        ->and($partial->translation('name'))->toBe(['text' => 'Teks contoh', 'fallback' => true])
        ->and($partial->translation('name', 'id'))->toBe(['text' => 'Teks contoh', 'fallback' => false]);
});
