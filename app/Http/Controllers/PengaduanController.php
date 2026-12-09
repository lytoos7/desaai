<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePengaduanRequest;
use App\Http\Requests\TanggapiPengaduanRequest;
use App\Models\Pengaduan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PengaduanController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $pengaduans = Pengaduan::query()
            ->with('pelapor:id,name')
            ->when($user->isStafDesa(),
                fn ($query) => $query->where('desa_id', $user->desa_id),
                fn ($query) => $query->where('user_id', $user->id))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Pengaduan/Index', [
            'pengaduans' => $pengaduans,
            'adalahStaf' => $user->isStafDesa(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Pengaduan/Create');
    }

    public function store(StorePengaduanRequest $request): RedirectResponse
    {
        $pengaduan = Pengaduan::create([
            ...$request->validated(),
            'desa_id' => $request->user()->desa_id,
            'user_id' => $request->user()->id,
        ]);

        return redirect()->route('pengaduan.show', $pengaduan)->with('success', 'Pengaduan berhasil dikirim.');
    }

    public function show(Pengaduan $pengaduan): Response
    {
        $this->authorize('view', $pengaduan);

        return Inertia::render('Pengaduan/Show', [
            'pengaduan' => $pengaduan->load(['pelapor:id,name', 'penanggap:id,name']),
            'adalahStaf' => request()->user()->isStafDesa(),
        ]);
    }

    public function tanggapi(TanggapiPengaduanRequest $request, Pengaduan $pengaduan): RedirectResponse
    {
        $pengaduan->update([
            'status' => $request->validated('status'),
            'tanggapan' => $request->validated('tanggapan'),
            'ditanggapi_oleh' => $request->user()->id,
        ]);

        return back()->with('success', 'Tanggapan berhasil disimpan.');
    }
}
