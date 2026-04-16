<?php

use App\Http\Controllers\Api\AppointmentController;
use Illuminate\Support\Facades\Route;

Route::get('appointments/day', [AppointmentController::class, 'day']);
Route::apiResource('appointments', AppointmentController::class);
