<?php

namespace App\Console\Commands;

use App\Http\Requests\MediaStoreRequest;
use App\Models\Media;
use App\Models\Theory;
use App\Models\User;
use App\Services\ReviewService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use JsonException;

/**
 * Pasang gambar teori dari paket berkas (docs/07 theories.image_media_id; docs/11). Tiap baris `gambar.json`
 * divalidasi dengan aturan unggah media yang sama dengan Admin › Media (docs/21: jpeg/png/webp dari isi berkas,
 * maks 2 MB; docs/20 #11: lisensi, atribusi, URL sumber wajib). Tanpa `--timpa`, teori yang sudah bergambar tidak
 * ditimpa (menggantinya keputusan admin di form teori). Aman dijalankan ulang, dengan atau tanpa `--timpa`.
 *
 * `--timpa` (keputusan pemilik 2026-12-17): ganti gambar yang sudah terpasang HANYA bila gambar itu berasal dari
 * paket, yaitu infografis UNIFISIKA (atribusi berawalan INFOGRAPHIC) atau media ber-URL sumber sama dengan barisnya.
 * Gambar pilihan admin dari sumber lain tidak disentuh dan dilaporkan; berkas yang isinya identik dilewati.
 */
#[Signature('unifisika:theory-images {dir : Folder paket berisi gambar.json dan berkas gambarnya} {--admin= : Email admin pelaku (bawaan: admin pertama)} {--dry-run : Periksa paket tanpa menulis} {--timpa : Ganti gambar terpasang yang berasal dari paket (infografis UNIFISIKA atau URL sumber sama)}')]
#[Description('Pasang gambar berlisensi ke teori dari paket gambar.json; --timpa mengganti gambar yang berasal dari paket.')]
class TheoryImagesCommand extends Command
{
    /** Awal atribusi infografis buatan alat/infografis.php: penanda gambar paket yang boleh ditimpa. */
    public const INFOGRAPHIC = 'UNIFISIKA — infografis dari data graf';

    public function handle(ReviewService $review): int
    {
        $dir = rtrim($this->argument('dir'), '/');
        $dir = str_starts_with($dir, '/') ? $dir : base_path($dir);
        $manifest = "{$dir}/gambar.json";
        if (! is_file($manifest)) {
            $this->error("Berkas tidak ditemukan: {$manifest}");

            return self::FAILURE;
        }
        try {
            $rows = json_decode(file_get_contents($manifest), true, 512, JSON_THROW_ON_ERROR)['images'] ?? null;
        } catch (JsonException $e) {
            $this->error('JSON tidak sah: '.$e->getMessage());

            return self::FAILURE;
        }
        if (! is_array($rows)) {
            $this->error('gambar.json wajib berisi daftar "images".');

            return self::FAILURE;
        }

        $admin = $this->option('admin')
            ? User::where('email', $this->option('admin'))->where('role', 'admin')->first()
            : User::where('role', 'admin')->orderBy('id')->first();
        if (! $admin) {
            $this->error('Admin pelaku tidak ditemukan.');

            return self::FAILURE;
        }

        $rules = (new MediaStoreRequest)->rules();
        $counts = ['attached' => 0, 'replaced' => 0, 'same' => 0, 'kept' => 0, 'rejected' => 0];
        foreach ($rows as $i => $row) {
            $label = '#'.($i + 1).' '.($row['theory_slug'] ?? '?');
            $path = isset($row['file']) && is_string($row['file']) && ! str_contains($row['file'], '..') ? "{$dir}/{$row['file']}" : null;
            $theory = Theory::where('slug', $row['theory_slug'] ?? '')->first();
            $errors = [];
            if (! $theory) {
                $errors[] = 'teori tidak ditemukan';
            }
            if (! $path || ! is_file($path)) {
                $errors[] = 'berkas tidak ditemukan';
            } else {
                $validator = Validator::make(
                    ['file' => new UploadedFile($path, basename($path), null, null, true)] + array_intersect_key($row, array_flip(['license', 'attribution', 'source_url'])),
                    $rules,
                );
                $errors = [...$errors, ...$validator->errors()->all()];
            }
            if ($errors !== []) {
                $counts['rejected']++;
                $this->warn("{$label}: ditolak (".implode('; ', $errors).')');

                continue;
            }
            $meta = array_intersect_key($row, array_flip(['license', 'attribution', 'source_url']));
            $current = $theory->image_media_id !== null ? Media::find($theory->image_media_id) : null;
            if ($current !== null) {
                if (! $this->option('timpa')) {
                    $counts['kept']++;

                    continue;
                }
                if (! $this->fromPackage($current, $row)) {
                    $counts['kept']++;
                    $this->line("{$label}: tidak ditimpa (gambar terpasang bukan dari paket: {$current->source_url})");

                    continue;
                }
                if ($this->sameFile($current, $path)) {
                    $counts['same']++;

                    continue;
                }
                if (! $this->option('dry-run')) {
                    $review->replaceTheoryImage($theory, $path, $meta, $admin);
                }
                $counts['replaced']++;

                continue;
            }
            if (! $this->option('dry-run')) {
                $review->importTheoryImage($theory, $path, $meta, $admin);
            }
            $counts['attached']++;
        }

        $dry = $this->option('dry-run');
        $this->table(['Hasil', 'Teori'], [
            [$dry ? 'akan dipasang' : 'dipasang', $counts['attached']],
            [$dry ? 'akan diganti (--timpa)' : 'diganti (--timpa)', $counts['replaced']],
            ['berkas identik (dilewati)', $counts['same']],
            ['sudah bergambar (tidak ditimpa)', $counts['kept']],
            ['ditolak', $counts['rejected']],
        ]);

        return $counts['rejected'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** Gambar terpasang berasal dari paket: infografis UNIFISIKA, atau URL sumbernya sama dengan baris paket. */
    private function fromPackage(Media $current, array $row): bool
    {
        return str_starts_with((string) $current->attribution, self::INFOGRAPHIC)
            || $current->source_url === ($row['source_url'] ?? null);
    }

    private function sameFile(Media $current, string $path): bool
    {
        $disk = Storage::disk('public');

        return $disk->exists($current->path) && hash_equals(hash('sha256', $disk->get($current->path)), hash_file('sha256', $path));
    }
}
