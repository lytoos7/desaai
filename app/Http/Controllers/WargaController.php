<?php

namespace App\Http\Controllers;

use App\Http\Requests\WargaRequest;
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
            ->when($request->string('cari')->toString(), function ($query, $cari) {
                $query->where(function ($q) use ($cari) {
                    $q->where('nama', 'like', "%{$cari}%")
                        ->orWhere('nik', 'like', "%{$cari}%");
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

    public function create(): Response
    {
        $this->authorize('create', Warga::class);

        return Inertia::render('Warga/Create');
    }

    public function store(WargaRequest $request): RedirectResponse
    {
        Warga::create([
            ...$request->validated(),
            'desa_id' => $request->user()->desa_id,
        ]);

        return redirect()->route('warga.index')->with('success', 'Data warga berhasil ditambahkan.');
    }

    public function edit(Warga $warga): Response
    {
        $this->authorize('update', $warga);

        return Inertia::render('Warga/Edit', [
            'warga' => $warga,
        ]);
    }

    public function update(WargaRequest $request, Warga $warga): RedirectResponse
    {
        $warga->update($request->validated());

        return redirect()->route('warga.index')->with('success', 'Data warga berhasil diperbarui.');
    }

    public function destroy(Warga $warga): RedirectResponse
    {
        $this->authorize('delete', $warga);

        $warga->delete();

        return back()->with('success', 'Data warga berhasil dihapus.');
    }
}
