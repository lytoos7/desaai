<?php

use App\Http\Controllers\AsistenAiController;
use App\Http\Controllers\BeritaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PengaduanController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilDesaController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\SuratController;
use App\Http\Controllers\UmkmController;
use App\Http\Controllers\WargaController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Halaman publik (tanpa login)
|--------------------------------------------------------------------------
*/
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/berita', [PublicController::class, 'beritaIndex'])->name('publik.berita.index');
Route::get('/berita/{slug}', [PublicController::class, 'beritaShow'])->name('publik.berita.show');
Route::get('/umkm', [PublicController::class, 'umkmIndex'])->name('publik.umkm.index');

/*
|--------------------------------------------------------------------------
| Area pengguna terdaftar
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/menunggu-verifikasi', fn () => Inertia::render('Auth/MenungguVerifikasi'))
        ->name('menunggu-verifikasi');

    // Halaman profil hanya untuk akun yang sudah disetujui: akun
    // nonaktif ditahan di halaman menunggu verifikasi (akun.aktif).
    Route::middleware('akun.aktif')->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });
});

Route::middleware(['auth', 'akun.aktif'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Kependudukan (staf desa, ditegakkan policy)
    Route::resource('warga', WargaController::class)->except(['show']);

    // Layanan surat
    Route::get('/surat', [SuratController::class, 'index'])->name('surat.index');
    Route::get('/surat/cari-warga', [SuratController::class, 'cariWarga'])->name('surat.cari-warga');
    Route::get('/surat/buat', [SuratController::class, 'create'])->name('surat.create');
    Route::post('/surat', [SuratController::class, 'store'])->name('surat.store');
    Route::get('/surat/{surat}', [SuratController::class, 'show'])->name('surat.show');
    Route::patch('/surat/{surat}/status', [SuratController::class, 'updateStatus'])->name('surat.status');
    Route::get('/surat/{surat}/cetak', [SuratController::class, 'cetak'])->name('surat.cetak');

    // Pengaduan warga
    Route::get('/pengaduan', [PengaduanController::class, 'index'])->name('pengaduan.index');
    Route::get('/pengaduan/buat', [PengaduanController::class, 'create'])->name('pengaduan.create');
    Route::post('/pengaduan', [PengaduanController::class, 'store'])->name('pengaduan.store');
    Route::get('/pengaduan/{pengaduan}', [PengaduanController::class, 'show'])->name('pengaduan.show');
    Route::patch('/pengaduan/{pengaduan}/tanggapi', [PengaduanController::class, 'tanggapi'])->name('pengaduan.tanggapi');

    // Kelola UMKM
    Route::get('/kelola/umkm', [UmkmController::class, 'index'])->name('kelola.umkm.index');
    Route::get('/kelola/umkm/buat', [UmkmController::class, 'create'])->name('kelola.umkm.create');
    Route::post('/kelola/umkm', [UmkmController::class, 'store'])->name('kelola.umkm.store');
    Route::get('/kelola/umkm/{umkm}/edit', [UmkmController::class, 'edit'])->name('kelola.umkm.edit');
    Route::patch('/kelola/umkm/{umkm}', [UmkmController::class, 'update'])->name('kelola.umkm.update');
    Route::delete('/kelola/umkm/{umkm}', [UmkmController::class, 'destroy'])->name('kelola.umkm.destroy');

    // Kelola berita (staf desa, ditegakkan policy)
    Route::get('/kelola/berita', [BeritaController::class, 'index'])->name('kelola.berita.index');
    Route::get('/kelola/berita/buat', [BeritaController::class, 'create'])->name('kelola.berita.create');
    Route::post('/kelola/berita', [BeritaController::class, 'store'])->name('kelola.berita.store');
    Route::get('/kelola/berita/{berita}/edit', [BeritaController::class, 'edit'])->name('kelola.berita.edit');
    Route::patch('/kelola/berita/{berita}', [BeritaController::class, 'update'])->name('kelola.berita.update');
    Route::delete('/kelola/berita/{berita}', [BeritaController::class, 'destroy'])->name('kelola.berita.destroy');

    // Profil desa & manajemen pengguna (ditegakkan policy)
    Route::get('/profil-desa', [ProfilDesaController::class, 'edit'])->name('profil-desa.edit');
    Route::patch('/profil-desa', [ProfilDesaController::class, 'update'])->name('profil-desa.update');
    Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
    Route::patch('/pengguna/{pengguna}', [PenggunaController::class, 'update'])->name('pengguna.update');

    // Asisten AI (pembatas bersama web+API: 10/menit, 100/hari per pengguna)
    Route::get('/asisten-ai', [AsistenAiController::class, 'index'])->name('asisten.index');
    Route::post('/asisten-ai/draf-surat', [AsistenAiController::class, 'drafSurat'])
        ->middleware('throttle:asisten-ai')->name('asisten.draf');
    Route::post('/asisten-ai/tanya', [AsistenAiController::class, 'tanya'])
        ->middleware('throttle:asisten-ai')->name('asisten.tanya');
});

require __DIR__.'/auth.php';
