<?php

namespace App\Http\Requests\Api;

use App\Support\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class ApiFormRequest extends FormRequest
{
    use ApiResponse;

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            self::error(
                'Los datos enviados no son validos.',
                ['errors' => $validator->errors()->toArray()],
                422,
            )
        );
    }
}
