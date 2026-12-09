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

    public function create(Request $request): Response
    {
        $this->authorize('create', Umkm::class);

        return Inertia::render('Kelola/UmkmForm', [
            'umkm' => null,
            'adalahStaf' => $request->user()->isStafDesa(),
        ]);
    }

    public function store(UmkmRequest $request): RedirectResponse
    {
        $user = $request->user();

        // UMKM yang didaftarkan warga sendiri mulai dalam keadaan TIDAK
        // aktif: tampil di direktori publik hanya setelah dimoderasi
        // (diaktifkan) oleh staf desa.
        $adalahStaf = $user->isStafDesa();

        Umkm::create([
            ...$request->validated(),
            'desa_id' => $user->desa_id,
            'user_id' => $user->id,
            'aktif' => $adalahStaf ? $request->boolean('aktif', true) : false,
        ]);

        return redirect()->route('kelola.umkm.index')->with('success', $adalahStaf
            ? 'Data UMKM berhasil ditambahkan.'
            : 'UMKM berhasil didaftarkan dan menunggu moderasi staf desa sebelum tampil di direktori publik.');
    }

    public function edit(Request $request, Umkm $umkm): Response
    {
        $this->authorize('update', $umkm);

        return Inertia::render('Kelola/UmkmForm', [
            'umkm' => $umkm,
            'adalahStaf' => $request->user()->isStafDesa(),
        ]);
    }

    public function update(UmkmRequest $request, Umkm $umkm): RedirectResponse
    {
        // Status aktif (moderasi direktori publik) hanya diubah staf desa;
        // pemilik warga tidak dapat mengaktifkan UMKM-nya sendiri.
        $umkm->update([
            ...$request->validated(),
            'aktif' => $request->user()->isStafDesa()
                ? $request->boolean('aktif', $umkm->aktif)
                : $umkm->aktif,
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
