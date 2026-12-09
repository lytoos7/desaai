<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfilDesaRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfilDesaController extends Controller
{
    public function edit(Request $request): Response
    {
        $desa = $request->user()->desa;
        abort_unless($desa, 404);
        $this->authorize('update', $desa);

        return Inertia::render('ProfilDesa/Edit', [
            'desa' => $desa,
        ]);
    }

    public function update(UpdateProfilDesaRequest $request): RedirectResponse
    {
        $request->user()->desa->update($request->validated());

        return back()->with('success', 'Profil desa berhasil diperbarui.');
    }
}
