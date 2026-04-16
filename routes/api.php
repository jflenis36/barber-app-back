<?php

use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    require __DIR__.'/api/auth.php';
});

Route::middleware('auth:sanctum')->group(function (): void {
    require __DIR__.'/api/appointments.php';
    require __DIR__.'/api/clients.php';
    require __DIR__.'/api/employees.php';
    require __DIR__.'/api/services.php';
});
