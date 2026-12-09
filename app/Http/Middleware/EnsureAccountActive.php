<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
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

        if ($user
            && ! $user->aktif
            && ! $user->hasRole(UserRole::SUPER_ADMIN->value)
            && ! $request->routeIs('menunggu-verifikasi', 'logout')
        ) {
            return redirect()->route('menunggu-verifikasi');
        }

        return $next($request);
    }
}
