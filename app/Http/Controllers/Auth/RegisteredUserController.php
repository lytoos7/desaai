<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Desa;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle an incoming registration request.
     *
     * Akun publik selalu terdaftar sebagai "warga" pada desa yang terpasang
     * dan berstatus TIDAK aktif — operator desa meninjau dan mengaktifkan
     * akun dari halaman Pengguna sebelum warga bisa memakai layanan.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Satu instansi melayani satu desa. Bila basis data ternyata
        // memuat lebih dari satu desa aktif (skema memang siap
        // multi-desa, tetapi penempatan pendaftar belum punya
        // pemilih desa), registrasi DITOLAK dengan pesan jelas —
        // pendaftar tidak boleh diam-diam dimasukkan ke desa pertama.
        $desaAktif = Desa::query()->where('aktif', true)->get();
        if ($desaAktif->count() === 0) {
            // Belum ada desa aktif (instalasi belum disiapkan): jangan
            // masukkan pendaftar ke desa nonaktif mana pun.
            throw ValidationException::withMessages([
                'email' => 'Pendaftaran mandiri belum dibuka: belum ada desa aktif pada instansi ini. Silakan hubungi operator desa Anda.',
            ]);
        }
        if ($desaAktif->count() > 1) {
            throw ValidationException::withMessages([
                'email' => 'Pendaftaran mandiri ditutup sementara: instansi ini memuat lebih dari satu desa aktif. Silakan hubungi operator desa Anda untuk dibuatkan akun.',
            ]);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'desa_id' => $desaAktif->first()->id,
            'aktif' => false,
        ]);

        // Pastikan role warga ada agar registrasi tidak gagal pada instalasi
        // yang belum menjalankan RoleSeeder.
        Role::firstOrCreate(['name' => UserRole::WARGA->value, 'guard_name' => 'web']);
        $user->assignRole(UserRole::WARGA->value);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('menunggu-verifikasi', absolute: false));
    }
}
