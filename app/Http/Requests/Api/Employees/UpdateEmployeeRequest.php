<?php

namespace App\Http\Requests\Api\Employees;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateEmployeeRequest extends StoreEmployeeRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:100',
                Rule::unique('users', 'email')->ignore((int) $this->route('employee')),
            ],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }
}
