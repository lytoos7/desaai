<?php

use App\Helpers\ApiResponse;
use App\Http\Controllers\AsistenAiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        $user = $request->user();

        return ApiResponse::success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'aktif' => (bool) $user->aktif,
            'roles' => $user->getRoleNames()->values()->all(),
            'desa' => $user->desa?->only(['id', 'nama_desa']),
        ]);
    });

    Route::post('/asisten/draf-surat', [AsistenAiController::class, 'drafSurat'])
        ->middleware('throttle:10,1');
    Route::post('/asisten/tanya', [AsistenAiController::class, 'tanya'])
        ->middleware('throttle:10,1');
});
