<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ApiValidationRules;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    use ApiValidationRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => $this->passwordRules(),
            'device_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
