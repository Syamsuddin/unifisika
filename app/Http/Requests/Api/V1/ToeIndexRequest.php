<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Theory;
use App\Services\GraphQueryService;
use Illuminate\Validation\Validator;

/**
 * `/api/v1/indeks`: `himpunan` = slug teori dipisah koma, paling banyak `toe_index.max_selection` (12), semua
 * dikenal dan tidak ter-soft-delete, sedikitnya satu bukan `math`; kosong = garis dasar. `profil` tak dikenal
 * jatuh ke `inti` (docs/21 §Validasi), sama dengan `/kandidat`.
 */
class ToeIndexRequest extends ApiRequest
{
    protected function endpointRules(): array
    {
        return [
            'himpunan' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'profil' => ['sometimes', 'nullable', 'string', 'max:40'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->has('himpunan')) {
                return;
            }
            $slugs = $this->slugs();
            $max = (int) config('toe_index.max_selection');

            if (count($slugs) > $max) {
                $validator->errors()->add('himpunan', __('api.set.too_many', ['max' => $max]));

                return;
            }
            $invalid = array_values(array_filter($slugs, fn (string $s) => ! preg_match(self::SLUG, $s)));
            if ($invalid !== []) {
                $validator->errors()->add('himpunan', __('api.set.invalid', ['slugs' => implode(', ', $invalid)]));

                return;
            }
            if ($slugs === []) {
                return;
            }
            $known = Theory::whereIn('slug', $slugs)->pluck('category', 'slug');
            $unknown = array_values(array_diff($slugs, $known->keys()->all()));
            if ($unknown !== []) {
                $validator->errors()->add('himpunan', __('api.set.unknown', ['slugs' => implode(', ', $unknown)]));
            } elseif ($known->every(fn (string $category) => $category === 'math')) {
                $validator->errors()->add('himpunan', __('api.set.empty'));
            }
        }];
    }

    /** @return list<string> slug unik dalam urutan masukan; kosong = garis dasar */
    public function slugs(): array
    {
        $raw = $this->query('himpunan');
        if (! is_string($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('trim', explode(',', $raw)), fn (string $s) => $s !== '')));
    }

    public function profile(): string
    {
        return app(GraphQueryService::class)->resolveProfile($this->query('profil'));
    }
}
