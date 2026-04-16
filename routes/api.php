<?php

use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    require __DIR__.'/api/auth.php';
});
