<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Auth\LoginRequest;
use App\Http\Requests\Api\Auth\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $defaultRoleId = Role::query()
            ->where('slug', 'customer')
            ->value('id');

        $user = User::create([
            ...$request->validated(),
            'role_id' => $defaultRoleId
        ]);
        $token = $user->createToken('auth_token')->plainTextToken;

        return $this->successResponse(
            'Usuario registrado correctamente.',
            [
                'user' => $user->load(['role', 'barbershop']),
                'token' => $token,
            ],
            201
        );
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return $this->errorResponse('Credenciales invalidas.', null, 422);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return $this->successResponse(
            'Inicio de sesion correcto.',
            [
                'user' => $user->load(['role', 'barbershop']),
                'token' => $token,
            ]
        );
    }

    public function me(Request $request): JsonResponse
    {
        return $this->successResponse('Usuario autenticado.', $request->user()->load(['role', 'barbershop']));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->successResponse('Sesion cerrada correctamente.', null);
    }
}
