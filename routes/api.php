<?php

use App\Helpers\ApiResponse;
use App\Http\Controllers\Api\AuthTokenController;
use App\Http\Controllers\AsistenAiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Penerbitan token: publik, dibatasi percobaan login.
Route::post('/login', [AuthTokenController::class, 'store'])
    ->middleware('throttle:api-login')
    ->name('api.login');

// Rute terproteksi: wajib token Sanctum DAN akun berstatus aktif
// (middleware akun.aktif menjawab JSON 403 untuk akun nonaktif).
Route::middleware(['auth:sanctum', 'akun.aktif'])->group(function () {
    Route::post('/logout', [AuthTokenController::class, 'destroy'])->name('api.logout');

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
        ->middleware('throttle:asisten-ai');
    Route::post('/asisten/tanya', [AsistenAiController::class, 'tanya'])
        ->middleware('throttle:asisten-ai');
});
