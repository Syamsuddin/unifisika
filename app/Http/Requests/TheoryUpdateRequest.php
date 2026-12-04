<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class TheoryUpdateRequest extends TheoryStoreRequest
{
    protected function uniqueSlug(): mixed
    {
        return Rule::unique('theories', 'slug')->ignore($this->route('theory'));
    }
}
