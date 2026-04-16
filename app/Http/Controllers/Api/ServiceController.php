<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Services\StoreServiceRequest;
use App\Http\Requests\Api\Services\UpdateServiceRequest;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        $services = $this->scopedServices($barbershopId)
            ->latest()
            ->get();

        return $this->successResponse('Servicios obtenidos correctamente.', $services);
    }

    public function store(StoreServiceRequest $request): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        $service = Service::create([
            ...$request->validated(),
            'barbershop_id' => $barbershopId
        ]);

        return $this->successResponse('Servicio creado correctamente.', $service, 201);
    }

    public function show(Request $request, int $service): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        return $this->successResponse(
            'Servicio obtenido correctamente.',
            $this->findScopedService($barbershopId, $service)
        );
    }

    public function update(UpdateServiceRequest $request, int $service): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        $serviceModel = $this->findScopedService($barbershopId, $service);
        $serviceModel->update($request->validated());

        return $this->successResponse('Servicio actualizado correctamente.', $serviceModel->fresh());
    }

    public function destroy(Request $request, int $service): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        $serviceModel = $this->findScopedService($barbershopId, $service);
        $serviceModel->delete();

        return $this->successResponse('Servicio eliminado correctamente.', null);
    }

    private function scopedServices(int $barbershopId): Builder
    {
        return Service::query()->where('barbershop_id', $barbershopId);
    }

    private function findScopedService(int $barbershopId, int $serviceId): Service
    {
        return $this->scopedServices($barbershopId)->findOrFail($serviceId);
    }

    private function resolveBarbershopId(Request $request): int|JsonResponse
    {
        $barbershopId = $request->user()?->barbershop_id;

        if (! $barbershopId) {
            return $this->errorResponse('El usuario autenticado no tiene una barberia asociada.', null, 422);
        }

        return $barbershopId;
    }
}
