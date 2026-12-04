<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class VariableUpdateRequest extends VariableStoreRequest
{
    protected function uniqueSlug(): mixed
    {
        return Rule::unique('variables', 'slug')->ignore($this->route('variable'));
    }
}
