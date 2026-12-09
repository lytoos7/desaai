<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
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

        return Inertia::render('Pengguna/Index', [
            'penggunas' => User::query()
                ->where('desa_id', $aktor->desa_id)
                ->with('roles:id,name')
                ->orderByDesc('aktif')
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
            'daftarRole' => $daftarRole,
            // Operator hanya boleh mengaktifkan/menonaktifkan akun warga,
            // tidak mengubah peran.
            'bisaUbahPeran' => $aktor->isAdminDesa(),
        ]);
    }

    public function update(UpdatePenggunaRequest $request, User $pengguna): RedirectResponse
    {
        $pengguna->update(['aktif' => $request->boolean('aktif')]);

        // Perubahan peran hanya oleh pengelola penuh; untuk operator nilai
        // peran sudah divalidasi sama dengan peran saat ini.
        if ($request->user()->isAdminDesa()) {
            $pengguna->syncRoles([$request->validated('role')]);
        }

        return back()->with('success', 'Akun pengguna berhasil diperbarui.');
    }
}
