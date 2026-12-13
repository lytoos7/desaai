<?php

namespace App\Http\Controllers;

use App\Http\Requests\WargaRequest;
use App\Models\User;
use App\Models\Warga;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WargaController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Warga::class);

        $wargas = Warga::query()
            ->where('desa_id', $request->user()->desa_id)
            ->with('user:id,name,email')
            ->when($request->string('cari')->toString(), function ($query, $cari) {
                $aman = addcslashes($cari, '%_\\');
                $query->where(function ($q) use ($aman) {
                    $q->where('nama', 'like', "%{$aman}%")
                        ->orWhere('nik', 'like', "%{$aman}%");
                });
            })
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Warga/Index', [
            'wargas' => $wargas,
            'cari' => $request->string('cari')->toString(),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Warga::class);

        return Inertia::render('Warga/Create', [
            'akunTersedia' => $this->akunTersedia($request->user()),
        ]);
    }

    public function store(WargaRequest $request): RedirectResponse
    {
        Warga::create([
            ...$request->validated(),
            'desa_id' => $request->user()->desa_id,
        ]);

        return redirect()->route('warga.index')->with('success', 'Data warga berhasil ditambahkan.');
    }

    public function edit(Request $request, Warga $warga): Response
    {
        $this->authorize('update', $warga);

        return Inertia::render('Warga/Edit', [
            'warga' => $warga,
            'akunTersedia' => $this->akunTersedia($request->user(), $warga),
        ]);
    }

    public function update(WargaRequest $request, Warga $warga): RedirectResponse
    {
        $this->authorize('update', $warga);

        $warga->update($request->validated());

        return redirect()->route('warga.index')->with('success', 'Data warga berhasil diperbarui.');
    }

    public function destroy(Warga $warga): RedirectResponse
    {
        $this->authorize('delete', $warga);

        // Arsip surat resmi desa tidak boleh lenyap bersama data warga
        // (relasi basis data juga restrictOnDelete). Warga yang sudah
        // tidak tinggal/meninggal cukup diubah status kependudukannya.
        if ($warga->surats()->exists()) {
            return back()->with('error', 'Data warga tidak dapat dihapus karena masih memiliki arsip surat resmi desa. Bila warga sudah pindah atau meninggal, ubah status kependudukannya menjadi "pindah" atau "meninggal" — arsip suratnya tetap tersimpan.');
        }

        $warga->delete();

        return back()->with('success', 'Data warga berhasil dihapus.');
    }

    /**
     * Akun pengguna di desa yang sama yang dapat dihubungkan ke data
     * warga: belum terhubung ke data warga mana pun, ditambah akun yang
     * sedang terhubung ke data warga yang sedang diubah (bila ada).
     *
     * @return array<int, array{id: int, name: string, email: string}>
     */
    private function akunTersedia(User $aktor, ?Warga $wargaSaatIni = null): array
    {
        // Kondisi "belum tertaut ATAU akun yang sedang tertaut" wajib
        // satu kelompok di dalam ikatan desa_id: tanpa closure, presedensi
        // AND/OR membuat orWhere lepas dari batas desa aktor.
        return User::query()
            ->where('desa_id', $aktor->desa_id)
            ->where(function ($query) use ($wargaSaatIni) {
                $query->whereDoesntHave('warga');

                if ($wargaSaatIni?->user_id) {
                    $query->orWhere('id', $wargaSaatIni->user_id);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $user) => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email])
            ->all();
    }
}
