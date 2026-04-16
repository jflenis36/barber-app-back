<?php

namespace App\Http\Requests\Api\Services;

use App\Http\Requests\Api\ApiFormRequest;

class StoreServiceRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration' => ['required', 'integer', 'min:1'],
        ];
    }
}
