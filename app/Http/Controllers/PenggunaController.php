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

        return Inertia::render('Pengguna/Index', [
            'penggunas' => User::query()
                ->where('desa_id', $request->user()->desa_id)
                ->with('roles:id,name')
                ->orderByDesc('aktif')
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
            'daftarRole' => collect(UserRole::cases())
                ->map(fn (UserRole $role) => ['value' => $role->value, 'label' => $role->label()])
                ->all(),
        ]);
    }

    public function update(UpdatePenggunaRequest $request, User $pengguna): RedirectResponse
    {
        $pengguna->update(['aktif' => $request->boolean('aktif')]);
        $pengguna->syncRoles([$request->validated('role')]);

        return back()->with('success', 'Akun pengguna berhasil diperbarui.');
    }
}
