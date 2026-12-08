<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class ProblemUpdateRequest extends ProblemStoreRequest
{
    protected function uniqueSlug(): mixed
    {
        return Rule::unique('open_problems', 'slug')->ignore($this->route('problem'));
    }
}
