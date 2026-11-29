<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BukuController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\MetricsController;
use App\Http\Controllers\PeminjamanController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/health', HealthController::class);
Route::get('/metrics', MetricsController::class);

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::apiResource('buku', BukuController::class);

    Route::post('/peminjaman', [PeminjamanController::class, 'store']);
    Route::get('/peminjaman', [PeminjamanController::class, 'index']);
    Route::patch('/peminjaman/{peminjaman}/kembali', [PeminjamanController::class, 'kembali']);
});
