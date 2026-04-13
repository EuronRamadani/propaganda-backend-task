<?php

namespace App\Http\Requests\Concerns;

trait ApiValidationRules
{
    protected function passwordRules(): array
    {
        return ['required', 'string', 'min:8'];
    }
}
