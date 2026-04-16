<?php

namespace App\Http\Requests\Api\Appointments;

use App\Http\Requests\Api\ApiFormRequest;

class StoreAppointmentRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer'],
            'service_id' => ['required', 'integer'],
            'employee_id' => ['required', 'integer'],
            'date' => ['required', 'date'],
            'time' => ['required', 'date_format:H:i'],
            'status' => ['nullable', 'string', 'in:pendiente,confirmada,completada,cancelada'],
        ];
    }
}
