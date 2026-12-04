<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class PersonUpdateRequest extends PersonStoreRequest
{
    protected function uniqueSlug(): mixed
    {
        return Rule::unique('people', 'slug')->ignore($this->route('person'));
    }
}
