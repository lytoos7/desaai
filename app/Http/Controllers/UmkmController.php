<?php

namespace App\Http\Controllers;

use App\Http\Requests\UmkmRequest;
use App\Models\Umkm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UmkmController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $umkms = Umkm::query()
            ->when($user->isStafDesa(),
                fn ($query) => $query->where('desa_id', $user->desa_id),
                fn ($query) => $query->where('user_id', $user->id))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Kelola/UmkmIndex', [
            'umkms' => $umkms,
            'adalahStaf' => $user->isStafDesa(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Umkm::class);

        return Inertia::render('Kelola/UmkmForm', ['umkm' => null]);
    }

    public function store(UmkmRequest $request): RedirectResponse
    {
        $user = $request->user();

        Umkm::create([
            ...$request->validated(),
            'desa_id' => $user->desa_id,
            'user_id' => $user->id,
            'aktif' => $request->boolean('aktif', true),
        ]);

        return redirect()->route('kelola.umkm.index')->with('success', 'Data UMKM berhasil ditambahkan.');
    }

    public function edit(Umkm $umkm): Response
    {
        $this->authorize('update', $umkm);

        return Inertia::render('Kelola/UmkmForm', ['umkm' => $umkm]);
    }

    public function update(UmkmRequest $request, Umkm $umkm): RedirectResponse
    {
        $umkm->update([
            ...$request->validated(),
            'aktif' => $request->boolean('aktif', $umkm->aktif),
        ]);

        return redirect()->route('kelola.umkm.index')->with('success', 'Data UMKM berhasil diperbarui.');
    }

    public function destroy(Umkm $umkm): RedirectResponse
    {
        $this->authorize('delete', $umkm);

        $umkm->delete();

        return back()->with('success', 'Data UMKM berhasil dihapus.');
    }
}
