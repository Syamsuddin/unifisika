<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use JsonException;

/**
 * Pratinjau impor JSON (F-16, docs/21 §Impor): hanya admin, berkas maks 5 MB, isi harus JSON. Isi baris
 * diperiksa ImportValidator di IntakeService, bukan di sini.
 */
class ImportPreviewRequest extends FormRequest
{
    private mixed $decoded = null;

    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:json', 'mimetypes:application/json,text/plain', 'max:5120'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->has('file')) {
                return;
            }
            try {
                $this->decoded = json_decode((string) file_get_contents($this->file('file')->getRealPath()), true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                $validator->errors()->add('file', __('admin.import_invalid_json'));
            }
        }];
    }

    public function messages(): array
    {
        return [
            'file.extensions' => __('admin.import_type'),
            'file.mimetypes' => __('admin.import_type'),
            'file.max' => __('admin.import_size'),
        ];
    }

    public function attributes(): array
    {
        return ['file' => __('admin.import_attr_file')];
    }

    /** Isi berkas yang sudah di-decode (hanya sah setelah validasi lulus). */
    public function payload(): mixed
    {
        return $this->decoded;
    }
}
