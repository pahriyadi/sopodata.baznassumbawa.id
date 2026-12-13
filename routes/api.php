<?php

use App\Http\Controllers\Api\NotifikasiApiController;
use App\Http\Controllers\PublicTrackingController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', [NotifikasiApiController::class, 'health'])->name('api.v1.health');
    Route::get('/tracking', [PublicTrackingController::class, 'lookup'])->name('api.v1.tracking');
    Route::get('/notifikasi', [NotifikasiApiController::class, 'index'])->name('api.v1.notifikasi.index');
    Route::post('/notifikasi/test', [NotifikasiApiController::class, 'testDispatch'])->name('api.v1.notifikasi.test');
});
