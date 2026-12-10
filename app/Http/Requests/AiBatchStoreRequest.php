<?php

namespace App\Http\Requests;

use App\Services\IntakeService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Jalankan batch AI (F-15, docs/05: hanya admin): rumpun yang ada, satu tabel entitas, 1–20 draf. */
class AiBatchStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'branch' => ['required', 'string', 'regex:/^[a-z0-9-]+$/', Rule::exists('branches', 'slug')],
            'table' => ['required', 'string', Rule::in(IntakeService::AI_TABLES)],
            'count' => ['required', 'integer', 'min:1', 'max:'.IntakeService::AI_MAX_COUNT],
        ];
    }

    public function attributes(): array
    {
        return [
            'branch' => __('admin.ai_attr_branch'),
            'table' => __('admin.ai_attr_table'),
            'count' => __('admin.ai_attr_count'),
        ];
    }
}
