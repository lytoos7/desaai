<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Helpers\LikeAman;
use App\Http\Requests\UpdatePenggunaRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PenggunaController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        $aktor = $request->user();

        // Daftar peran yang ditawarkan mengikuti kewenangan aktor:
        // super_admin hanya muncul untuk super_admin.
        $daftarRole = collect(UserRole::cases())
            ->reject(fn (UserRole $role) => $role === UserRole::SUPER_ADMIN && ! $aktor->hasRole(UserRole::SUPER_ADMIN->value))
            ->map(fn (UserRole $role) => ['value' => $role->value, 'label' => $role->label()])
            ->values()
            ->all();

        $penggunas = User::query()
            ->where('desa_id', $aktor->desa_id)
            ->with('roles:id,name')
            ->when($request->string('cari')->toString(), function ($query, $cari) {
                LikeAman::cari($query, ['name', 'email'], $cari);
            })
            ->when($request->string('status')->toString(), function ($query, $status) {
                if ($status === 'aktif') {
                    $query->where('aktif', true);
                } elseif ($status === 'menunggu') {
                    // Menunggu verifikasi = belum aktif DAN belum pernah
                    // aktif; akun yang pernah aktif lalu dinonaktifkan
                    // masuk filter 'nonaktif', bukan antrean verifikasi.
                    $query->where('aktif', false)->where('pernah_aktif', false);
                } elseif ($status === 'nonaktif') {
                    $query->where('aktif', false)->where('pernah_aktif', true);
                }
            })
            // Antrean menunggu verifikasi tampil paling dulu, lalu
            // akun nonaktif, lalu akun aktif — operator langsung
            // melihat yang perlu ditindak.
            ->orderBy('aktif')
            ->orderBy('pernah_aktif')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            // Per baris: apakah aktor boleh mengubah baris ini (dari
            // policy yang sama yang menegakkan PATCH) dan label peran
            // AKTUAL target. UI memakai keduanya untuk menampilkan badge
            // read-only pada baris yang tidak boleh disentuh — mis.
            // baris super_admin bagi non-super_admin — alih-alih kontrol
            // aktif yang hanya berujung 403.
            ->through(function (User $target) use ($aktor) {
                $peran = UserRole::tryFrom($target->roles->first()?->name ?? '');

                $target->setAttribute('boleh_diubah', $aktor->can('update', $target));
                $target->setAttribute('label_peran', $peran?->label() ?? ucfirst($target->roles->first()?->name ?? 'warga'));

                return $target;
            });

        return Inertia::render('Pengguna/Index', [
            'penggunas' => $penggunas,
            'cari' => $request->string('cari')->toString(),
            'statusFilter' => $request->string('status')->toString(),
            'daftarRole' => $daftarRole,
            // Operator hanya boleh mengaktifkan/menonaktifkan akun warga,
            // tidak mengubah peran.
            'bisaUbahPeran' => $aktor->isAdminDesa(),
        ]);
    }

    public function update(UpdatePenggunaRequest $request, User $pengguna): RedirectResponse
    {
        // Super_admin aktif terakhir tidak boleh dinonaktifkan atau
        // diturunkan perannya — instansi akan kehilangan pengelola
        // tertinggi tanpa jalan masuk kembali.
        if ($pengguna->hasRole(UserRole::SUPER_ADMIN->value) && $pengguna->aktif) {
            $jumlahSuperAdminAktif = User::role(UserRole::SUPER_ADMIN->value)
                ->where('aktif', true)->count();
            $diturunkan = $request->user()->isAdminDesa()
                && $request->validated('role') !== UserRole::SUPER_ADMIN->value;
            if ($jumlahSuperAdminAktif <= 1 && (! $request->boolean('aktif') || $diturunkan)) {
                return back()->with('error', 'Super admin aktif terakhir tidak dapat dinonaktifkan atau diturunkan perannya.');
            }
        }

        $pengguna->update([
            'aktif' => $request->boolean('aktif'),
            'pernah_aktif' => $pengguna->pernah_aktif || $request->boolean('aktif'),
        ]);

        // Penonaktifan harus menghentikan akses API seketika: cabut
        // semua token Sanctum milik akun target, jangan hanya
        // mengandalkan penolakan middleware pada token yang masih ada.
        if (! $request->boolean('aktif')) {
            $pengguna->tokens()->delete();
        }

        // Perubahan peran hanya oleh pengelola penuh; untuk operator nilai
        // peran sudah divalidasi sama dengan peran saat ini.
        if ($request->user()->isAdminDesa()) {
            $pengguna->syncRoles([$request->validated('role')]);
        }

        return back()->with('success', 'Akun pengguna berhasil diperbarui.');
    }
}
