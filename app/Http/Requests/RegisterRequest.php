<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ApiValidationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    use ApiValidationRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => [...$this->passwordRules(), 'confirmed'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
