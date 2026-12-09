<?php

namespace App\Http\Controllers;

use App\Enums\JenisSurat;
use App\Enums\StatusSurat;
use App\Http\Requests\StoreSuratRequest;
use App\Http\Requests\UpdateStatusSuratRequest;
use App\Models\Surat;
use App\Models\Warga;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;

class SuratController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $surats = Surat::query()
            ->with('warga:id,nama')
            ->when($user->isStafDesa(),
                fn ($query) => $query->where('desa_id', $user->desa_id),
                fn ($query) => $query->where('user_id', $user->id))
            ->when($request->string('status')->toString(),
                fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Surat/Index', [
            'surats' => $surats,
            'statusFilter' => $request->string('status')->toString(),
            'adalahStaf' => $user->isStafDesa(),
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Surat/Create', [
            'jenisSurat' => JenisSurat::options(),
            'adalahStaf' => $user->isStafDesa(),
            'wargaSaya' => $user->warga?->only(['id', 'nama', 'nik', 'alamat']),
            'daftarWarga' => $user->isStafDesa()
                ? Warga::query()->where('desa_id', $user->desa_id)->where('status', Warga::STATUS_AKTIF)
                    ->orderBy('nama')->get(['id', 'nama', 'nik'])
                : [],
        ]);
    }

    public function store(StoreSuratRequest $request): RedirectResponse
    {
        $user = $request->user();

        $warga = $user->isStafDesa()
            ? Warga::query()->findOrFail($request->validated('warga_id'))
            : $user->warga;

        if (! $warga) {
            return back()->with('error', 'Akun Anda belum terhubung dengan data kependudukan. Silakan hubungi operator desa untuk menghubungkan akun Anda.');
        }

        $surat = Surat::create([
            'desa_id' => $user->desa_id ?? $warga->desa_id,
            'warga_id' => $warga->id,
            'user_id' => $user->id,
            'jenis' => $request->validated('jenis'),
            'keperluan' => $request->validated('keperluan'),
            'keterangan' => $request->validated('keterangan'),
            'status' => StatusSurat::DIAJUKAN,
        ]);

        return redirect()->route('surat.show', $surat)->with('success', 'Pengajuan surat berhasil dikirim dan menunggu diproses operator.');
    }

    public function show(Surat $surat): Response
    {
        $this->authorize('view', $surat);

        return Inertia::render('Surat/Show', [
            'surat' => $surat->load(['warga:id,nama,nik,alamat,rt,rw', 'pengaju:id,name', 'petugas:id,name']),
            'adalahStaf' => request()->user()->isStafDesa(),
        ]);
    }

    public function updateStatus(UpdateStatusSuratRequest $request, Surat $surat): RedirectResponse
    {
        $status = StatusSurat::from($request->validated('status'));

        $data = [
            'status' => $status,
            'catatan_operator' => $request->validated('catatan_operator'),
            'diproses_oleh' => $request->user()->id,
        ];

        if ($status === StatusSurat::SELESAI) {
            $data['tanggal_selesai'] = now();
            $data['nomor_surat'] = $surat->nomor_surat ?? $this->buatNomorSurat($surat);
        }

        $surat->update($data);

        return back()->with('success', 'Status surat berhasil diperbarui.');
    }

    public function cetak(Surat $surat): View
    {
        $this->authorize('cetak', $surat);
        abort_unless($surat->status === StatusSurat::SELESAI, 403, 'Surat hanya dapat dicetak setelah berstatus selesai.');

        return view('surat.cetak', [
            'surat' => $surat->load(['warga', 'desa']),
        ]);
    }

    /** Nomor surat sederhana: 470/<id>/<kode jenis>/<bulan romawi>/<tahun>. */
    private function buatNomorSurat(Surat $surat): string
    {
        $romawi = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $bulan = $romawi[(int) now()->format('n')] ?? 'I';

        return sprintf('470/%d/%s/%s/%d', $surat->id, strtoupper($surat->jenis->value), $bulan, now()->year);
    }
}
