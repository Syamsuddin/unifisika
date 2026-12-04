<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class ExperimentUpdateRequest extends ExperimentStoreRequest
{
    protected function uniqueSlug(): mixed
    {
        return Rule::unique('experiments', 'slug')->ignore($this->route('experiment'));
    }
}
