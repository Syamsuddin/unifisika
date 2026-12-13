<?php

namespace App\Http\Requests;

use App\Support\ImportValidator;
use Illuminate\Foundation\Http\FormRequest;

class MediaStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * docs/21 §Unggah media: jpeg/png/webp (mime dibaca dari isi berkas, jadi SVG tertolak), maks 2 MB.
     * docs/20 #11: lisensi, atribusi, dan URL sumber wajib — tanpa salah satunya 422 (docs/23 F-04).
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048'],
            'license' => ['required', 'string', 'max:80'],
            'attribution' => ['required', 'string', 'max:255'],
            'source_url' => ['required', 'string', 'max:500', ImportValidator::sourceUrlRule()],
        ];
    }

    public function messages(): array
    {
        return [
            'file.mimetypes' => __('admin.media_type'),
            'file.max' => __('admin.media_size'),
        ];
    }

    public function attributes(): array
    {
        return [
            'file' => __('admin.media_attr.file'),
            'license' => __('admin.media_attr.license'),
            'attribution' => __('admin.media_attr.attribution'),
            'source_url' => __('admin.media_attr.source_url'),
        ];
    }
}
