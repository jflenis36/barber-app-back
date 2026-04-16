<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Appointments\StoreAppointmentRequest;
use App\Http\Requests\Api\Appointments\UpdateAppointmentRequest;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        $appointments = $this->scopedAppointments($barbershopId)
            ->when($request->filled('date'), fn (Builder $query) => $query->whereDate('date', $request->string('date')))
            ->with(['client', 'service', 'employee.role'])
            ->orderBy('date')
            ->orderBy('time')
            ->get();

        return $this->successResponse('Citas obtenidas correctamente.', $appointments);
    }

    public function day(Request $request): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        $validated = $request->validate([
            'date' => ['required', 'date'],
        ]);

        $appointments = $this->scopedAppointments($barbershopId)
            ->whereDate('date', $validated['date'])
            ->with(['client', 'service', 'employee.role'])
            ->orderBy('time')
            ->get();

        return $this->successResponse('Citas del día obtenidas correctamente.', $appointments);
    }

    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        $validated = $request->validated();

        $relationsCheck = $this->validateScopedRelations($barbershopId, $validated);

        if ($relationsCheck instanceof JsonResponse) {
            return $relationsCheck;
        }

        $conflict = $this->ensureEmployeeAvailability(
            $barbershopId,
            (int) $validated['employee_id'],
            $validated['date'],
            $validated['time'],
        );

        if ($conflict instanceof JsonResponse) {
            return $conflict;
        }

        $appointment = Appointment::create([
            ...$validated,
            'status' => $validated['status'] ?? 'pendiente',
            'barbershop_id' => $barbershopId,
        ]);

        return $this->successResponse(
            'Cita creada correctamente.',
            $appointment->load(['client', 'service', 'employee.role']),
            201
        );
    }

    public function show(Request $request, int $appointment): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        return $this->successResponse(
            'Cita obtenida correctamente.',
            $this->findScopedAppointment($barbershopId, $appointment)->load(['client', 'service', 'employee.role'])
        );
    }

    public function update(UpdateAppointmentRequest $request, int $appointment): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        $appointmentModel = $this->findScopedAppointment($barbershopId, $appointment);
        $validated = $request->validated();

        $relationsCheck = $this->validateScopedRelations($barbershopId, $validated);

        if ($relationsCheck instanceof JsonResponse) {
            return $relationsCheck;
        }

        $conflict = $this->ensureEmployeeAvailability(
            $barbershopId,
            (int) $validated['employee_id'],
            $validated['date'],
            $validated['time'],
            $appointmentModel->id,
        );

        if ($conflict instanceof JsonResponse) {
            return $conflict;
        }

        $appointmentModel->update([
            ...$validated,
            'status' => $validated['status'] ?? 'pendiente',
        ]);

        return $this->successResponse(
            'Cita actualizada correctamente.',
            $appointmentModel->fresh()->load(['client', 'service', 'employee.role'])
        );
    }

    public function destroy(Request $request, int $appointment): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        $appointmentModel = $this->findScopedAppointment($barbershopId, $appointment);
        $appointmentModel->delete();

        return $this->successResponse('Cita eliminada correctamente.', null);
    }

    private function scopedAppointments(int $barbershopId): Builder
    {
        return Appointment::query()->where('barbershop_id', $barbershopId);
    }

    private function findScopedAppointment(int $barbershopId, int $appointmentId): Appointment
    {
        return $this->scopedAppointments($barbershopId)->findOrFail($appointmentId);
    }

    private function resolveBarbershopId(Request $request): int|JsonResponse
    {
        $barbershopId = $request->user()?->barbershop_id;

        if (! $barbershopId) {
            return $this->errorResponse('El usuario autenticado no tiene una barberia asociada.', null, 422);
        }

        return $barbershopId;
    }

    private function validateScopedRelations(int $barbershopId, array $data): null|JsonResponse
    {
        $clientExists = Client::query()
            ->where('id', $data['client_id'])
            ->where('barbershop_id', $barbershopId)
            ->exists();

        if (! $clientExists) {
            return $this->errorResponse('El cliente seleccionado no pertenece a tu barbería.', null, 422);
        }

        $serviceExists = Service::query()
            ->where('id', $data['service_id'])
            ->where('barbershop_id', $barbershopId)
            ->exists();

        if (! $serviceExists) {
            return $this->errorResponse('El servicio seleccionado no pertenece a tu barbería.', null, 422);
        }

        $employeeExists = User::query()
            ->where('id', $data['employee_id'])
            ->where('barbershop_id', $barbershopId)
            ->whereHas('role', fn (Builder $query) => $query->where('slug', 'employee'))
            ->exists();

        if (! $employeeExists) {
            return $this->errorResponse('El empleado seleccionado no pertenece a tu barbería.', null, 422);
        }

        return null;
    }

    private function ensureEmployeeAvailability(
        int $barbershopId,
        int $employeeId,
        string $date,
        string $time,
        ?int $ignoreAppointmentId = null,
    ): null|JsonResponse {
        $conflictExists = Appointment::query()
            ->where('barbershop_id', $barbershopId)
            ->where('employee_id', $employeeId)
            ->whereDate('date', $date)
            ->where('time', $time)
            ->when($ignoreAppointmentId, fn (Builder $query) => $query->where('id', '!=', $ignoreAppointmentId))
            ->exists();

        if ($conflictExists) {
            return $this->errorResponse('Ya existe una cita para este empleado en la misma fecha y hora.', null, 422);
        }

        return null;
    }
}
