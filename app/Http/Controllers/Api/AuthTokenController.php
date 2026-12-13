<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Penerbitan dan pencabutan token API (Sanctum).
 *
 * Token hanya diterbitkan untuk akun yang sudah AKTIF; akun nonaktif
 * ditolak di sini dan juga di middleware akun.aktif pada setiap rute API.
 */
class AuthTokenController extends Controller
{
    /** POST /api/login — tukar email + kata sandi menjadi token API. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'nama_perangkat' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau kata sandi salah.'],
            ]);
        }

        if (! $user->aktif) {
            return ApiResponse::error('Akun Anda belum aktif atau telah dinonaktifkan. Silakan hubungi operator desa.', 403);
        }

        // Token berumur terbatas (90 hari) dengan abilities eksplisit
        // seminimal kebutuhan API saat ini — bukan akses penuh tanpa
        // batas waktu. Nama ability memakai notasi titik (bukan ":")
        // karena titik dua bentrok dengan sintaks parameter
        // middleware ability:... di routes/api.php; token lama
        // ber-ability titik dua harus login ulang untuk token baru.
        $token = $user->createToken(
            $data['nama_perangkat'] ?? 'perangkat-api',
            ['asisten.gunakan', 'profil.baca'],
            now()->addDays(90),
        )->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'tipe' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->getRoleNames()->values()->all(),
                'desa' => $user->desa?->only(['id', 'nama_desa']),
            ],
        ], 'Login API berhasil.');
    }

    /** POST /api/logout — cabut token yang sedang dipakai. */
    public function destroy(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'Token API berhasil dicabut.');
    }
}
