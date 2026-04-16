<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Employees\StoreEmployeeRequest;
use App\Http\Requests\Api\Employees\UpdateEmployeeRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        $employees = $this->scopedEmployees($barbershopId)
            ->with(['role', 'barbershop'])
            ->latest()
            ->get();

        return $this->successResponse('Empleados obtenidos correctamente.', $employees);
    }

    public function store(StoreEmployeeRequest $request): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        $employeeRoleId = $this->resolveEmployeeRoleId();

        if ($employeeRoleId instanceof JsonResponse) {
            return $employeeRoleId;
        }

        $employee = User::create([
            ...$request->validated(),
            'barbershop_id' => $barbershopId,
            'role_id' => $employeeRoleId,
        ]);

        return $this->successResponse(
            'Empleado creado correctamente.',
            $employee->load(['role', 'barbershop']),
            201
        );
    }

    public function show(Request $request, int $employee): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        return $this->successResponse(
            'Empleado obtenido correctamente.',
            $this->findScopedEmployee($barbershopId, $employee)->load(['role', 'barbershop'])
        );
    }

    public function update(UpdateEmployeeRequest $request, int $employee): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        $employeeModel = $this->findScopedEmployee($barbershopId, $employee);
        $employeeModel->update($request->validated());

        return $this->successResponse(
            'Empleado actualizado correctamente.',
            $employeeModel->fresh()->load(['role', 'barbershop'])
        );
    }

    public function destroy(Request $request, int $employee): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        $employeeModel = $this->findScopedEmployee($barbershopId, $employee);
        $employeeModel->delete();

        return $this->successResponse('Empleado eliminado correctamente.', null);
    }

    private function scopedEmployees(int $barbershopId): Builder
    {
        return User::query()
            ->where('barbershop_id', $barbershopId)
            ->whereHas('role', fn (Builder $query) => $query->where('slug', 'employee'));
    }

    private function findScopedEmployee(int $barbershopId, int $employeeId): User
    {
        return $this->scopedEmployees($barbershopId)->findOrFail($employeeId);
    }

    private function resolveBarbershopId(Request $request): int|JsonResponse
    {
        $barbershopId = $request->user()?->barbershop_id;

        if (! $barbershopId) {
            return $this->errorResponse('El usuario autenticado no tiene una barberia asociada.', null, 422);
        }

        return $barbershopId;
    }

    private function resolveEmployeeRoleId(): int|JsonResponse
    {
        $employeeRoleId = Role::query()
            ->where('slug', 'employee')
            ->value('id');

        if (! $employeeRoleId) {
            return $this->errorResponse('No existe el rol de empleado configurado en el sistema.', null, 422);
        }

        return $employeeRoleId;
    }
}
