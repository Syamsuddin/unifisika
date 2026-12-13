<?php

namespace App\Http\Requests;

use App\Models\Person;
use App\Support\ImportValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PersonStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /** Kolom docs/07 people; foto dipilih dari berkas admin media (F-04). Daftar teks dikirim sebagai larik. */
    public function rules(): array
    {
        $lists = [];
        foreach (Person::LIST_FIELDS as $field) {
            $lists[$field] = ['nullable', 'array', 'max:'.Person::LIST_MAX_ITEMS];
            $lists["{$field}.*"] = ['nullable', 'string', 'max:'.Person::LIST_ITEM_MAX];
        }

        return [
            'slug' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]*$/', $this->uniqueSlug()],
            'name' => ['required', 'string', 'max:160'],
            'full_name' => ['nullable', 'string', 'max:200'],
            'born_year' => ['nullable', 'integer', 'between:-32768,32767'],
            'died_year' => ['nullable', 'integer', 'between:-32768,32767'],
            'birth_date' => ['nullable', 'date_format:Y-m-d'],
            'death_date' => ['nullable', 'date_format:Y-m-d'],
            'birth_place' => ['nullable', 'string', 'max:160'],
            'country' => ['nullable', 'string', 'max:80'],
            // Aturan URL sama dengan sumber, media, dan rujukan usulan; juga kolom `url` impor tokoh (ImportValidator).
            'website_url' => ['nullable', 'string', 'max:500', ImportValidator::sourceUrlRule()],
            'wikidata_qid' => ['nullable', 'string', 'regex:/^Q[1-9][0-9]{0,11}$/'],
            'photo_media_id' => ['nullable', 'integer', 'exists:media,id'],
            ...$lists,
            ...TheoryStoreRequest::translationRules('bio', false),
            ...TheoryStoreRequest::translationRules('fields', false),
            ...TheoryStoreRequest::translationRules('contributions', false),
            ...TheoryStoreRequest::reviewRules(),
        ];
    }

    /** Tahun dan tanggal harus sepakat dan wafat tidak sebelum lahir: aturan yang sama dengan impor (docs/07). */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['born_year', 'died_year', 'birth_date', 'death_date'])) {
                    return;
                }
                $row = $this->only(['born_year', 'died_year', 'birth_date', 'death_date']);
                foreach (array_keys(ImportValidator::personDateErrors($row)) as $field) {
                    $validator->errors()->add($field, __('admin.person_dates_inconsistent'));
                }
            },
        ];
    }

    public function messages(): array
    {
        return ['source_id.required_if' => __('admin.verified_requires_source')];
    }

    protected function uniqueSlug(): mixed
    {
        return Rule::unique('people', 'slug');
    }
}
