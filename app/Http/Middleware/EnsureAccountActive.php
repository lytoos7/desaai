<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun yang baru mendaftar berstatus tidak aktif sampai disetujui operator
 * desa. Middleware ini menahan akun nonaktif di halaman "menunggu
 * verifikasi" dan tidak mengizinkannya memakai fitur aplikasi.
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Berlaku untuk SEMUA peran tanpa pengecualian — termasuk
        // super_admin: akun yang dinonaktifkan harus benar-benar
        // berhenti, bukan tetap bebas hanya karena perannya tertinggi.
        if ($user && ! $user->aktif) {
            // Untuk API: tolak dengan JSON 403, bukan redirect halaman web.
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Anda belum aktif atau telah dinonaktifkan. Silakan hubungi operator desa.',
                ], 403);
            }

            if (! $request->routeIs('menunggu-verifikasi', 'logout')) {
                return redirect()->route('menunggu-verifikasi');
            }
        }

        return $next($request);
    }
}
