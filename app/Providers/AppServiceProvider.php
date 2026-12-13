<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        self::daftarTrustedProxies();

        // Satu ember pembatas Asisten AI untuk web DAN API (kunci per
        // pengguna): 10 permintaan/menit dan kuota 100/hari agar
        // biaya token provider terkendali.
        RateLimiter::for('asisten-ai', function (Request $request) {
            $kunci = 'asisten-ai:'.($request->user()?->id ?? $request->ip());

            return [
                Limit::perMinute(10)->by($kunci),
                Limit::perDay(100)->by($kunci.':harian'),
            ];
        });

        // Login API dibatasi per kombinasi email+IP agar serangan
        // tebak sandi pada satu akun tidak lolos lewat IP berganti,
        // dan satu IP bersama tidak mengunci semua pengguna.
        RateLimiter::for('api-login', function (Request $request) {
            $email = strtolower((string) $request->input('email', ''));

            return Limit::perMinute(5)->by('api-login:'.$email.'|'.$request->ip());
        });
    }

    /**
     * Daftarkan reverse proxy tepercaya dari config('app.trusted_proxies')
     * (TRUSTED_PROXIES di .env: daftar IP/CIDR dipisah koma, atau *
     * bila proxy tepercaya penuh). Dibaca lewat config() agar tetap
     * hidup sesudah `php artisan config:cache`; env() langsung di
     * bootstrap/app.php mati karena .env tidak dimuat saat runtime
     * ter-cache. Kosong = tidak percaya proxy mana pun.
     */
    public static function daftarTrustedProxies(): void
    {
        $trustedProxies = trim((string) config('app.trusted_proxies', ''));

        if ($trustedProxies === '') {
            return;
        }

        TrustProxies::at($trustedProxies === '*'
            ? '*'
            : array_values(array_filter(array_map('trim', explode(',', $trustedProxies)))));
    }
}
