<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ConsultaController;
use App\Http\Controllers\Api\V1\EstadisticaController;
use App\Http\Controllers\Api\V1\InsumoController;
use App\Http\Controllers\Api\V1\MascotaController;
use App\Http\Controllers\Api\V1\ServicioController;
use App\Http\Controllers\Api\V1\VacunaController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::apiResource('mascotas', MascotaController::class);
        Route::post('mascotas/{mascota}/foto', [MascotaController::class, 'uploadFoto']);

        Route::apiResource('mascotas.consultas', ConsultaController::class)->scoped();

        Route::apiResource('servicios', ServicioController::class);
        Route::apiResource('vacunas', VacunaController::class);
        Route::apiResource('insumos', InsumoController::class);

        Route::get('estadisticas', EstadisticaController::class)
            ->middleware('role:admin');
    });
});