<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Clients\StoreClientRequest;
use App\Http\Requests\Api\Clients\UpdateClientRequest;
use App\Models\Client;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        $clients = $this->scopedClients($barbershopId)
            ->latest()
            ->get();

        return $this->successResponse('Clientes obtenidos correctamente.', $clients);
    }

    public function store(StoreClientRequest $request): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        $client = Client::create([
            ...$request->validated(),
            'barbershop_id' => $barbershopId,
        ]);

        return $this->successResponse('Cliente creado correctamente.', $client, 201);
    }

    public function show(Request $request, int $client): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        return $this->successResponse(
            'Cliente obtenido correctamente.',
            $this->findScopedClient($barbershopId, $client)
        );
    }

    public function update(UpdateClientRequest $request, int $client): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        $clientModel = $this->findScopedClient($barbershopId, $client);
        $clientModel->update($request->validated());

        return $this->successResponse('Cliente actualizado correctamente.', $clientModel->fresh());
    }

    public function destroy(Request $request, int $client): JsonResponse
    {
        $barbershopId = $this->resolveBarbershopId($request);

        if ($barbershopId instanceof JsonResponse) {
            return $barbershopId;
        }

        $clientModel = $this->findScopedClient($barbershopId, $client);
        $clientModel->delete();

        return $this->successResponse('Cliente eliminado correctamente.', null);
    }

    private function scopedClients(int $barbershopId): Builder
    {
        return Client::query()->where('barbershop_id', $barbershopId);
    }

    private function findScopedClient(int $barbershopId, int $clientId): Client
    {
        return $this->scopedClients($barbershopId)->findOrFail($clientId);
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
