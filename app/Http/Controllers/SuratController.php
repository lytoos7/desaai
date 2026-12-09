<?php

namespace App\Http\Controllers;

use App\Enums\JenisSurat;
use App\Enums\StatusSurat;
use App\Http\Requests\StoreSuratRequest;
use App\Http\Requests\UpdateStatusSuratRequest;
use App\Models\Surat;
use App\Models\Warga;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
                // Warga melihat surat yang ia ajukan sendiri DAN surat atas
                // data kependudukannya (termasuk yang dibuatkan staf).
                fn ($query) => $query->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                        ->orWhereHas('warga', fn ($w) => $w->where('user_id', $user->id));
                }))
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
            // Daftar warga TIDAK dimuat di muka (daftar penuh + NIK utuh
            // membebani halaman dan mengekspos data). Staf mencari warga
            // lewat endpoint cariWarga() yang mengembalikan NIK tersamar.
            'daftarWarga' => [],
        ]);
    }

    /**
     * Pencarian warga untuk formulir pengajuan oleh staf: maksimal 10
     * hasil, NIK selalu tersamar.
     */
    public function cariWarga(Request $request): JsonResponse
    {
        abort_unless($request->user()->isStafDesa(), 403);

        $kata = trim($request->string('q')->toString());

        $hasil = Warga::query()
            ->where('desa_id', $request->user()->desa_id)
            ->where('status', Warga::STATUS_AKTIF)
            ->when($kata !== '', function ($query) use ($kata) {
                $query->where(function ($q) use ($kata) {
                    $q->where('nama', 'like', "%{$kata}%")
                        ->orWhere('nik', 'like', "%{$kata}%");
                });
            })
            ->orderBy('nama')
            ->limit(10)
            ->get(['id', 'nama', 'nik'])
            ->map(fn (Warga $warga) => [
                'id' => $warga->id,
                'nama' => $warga->nama,
                'nik_samar' => $this->samarNik($warga->nik),
            ]);

        return response()->json(['data' => $hasil]);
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
            // user_id mencatat akun pengaju (bisa staf yang membantu);
            // kepemilikan layanan mengikuti warga_id → warga.user_id.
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

        DB::transaction(function () use ($request, $surat, $status) {
            $surat->lockForUpdate()->first();

            $data = [
                'status' => $status,
                'catatan_operator' => $request->validated('catatan_operator'),
                'diproses_oleh' => $request->user()->id,
            ];

            if ($status === StatusSurat::SELESAI) {
                $data['tanggal_selesai'] = $surat->tanggal_selesai ?? now();
                $data['nomor_surat'] = $surat->nomor_surat ?? $this->buatNomorSurat($surat);
            }

            $surat->update($data);
        });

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

    /**
     * Nomor surat: 470/<urut 3 digit>/<kode jenis>/<bulan romawi>/<tahun>.
     * Urutan dihitung per desa per tahun berjalan; kolom nomor_surat
     * memiliki constraint unique sebagai pengaman terakhir.
     */
    private function buatNomorSurat(Surat $surat): string
    {
        $romawi = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $tahun = now()->year;
        $bulan = $romawi[(int) now()->format('n')] ?? 'I';

        $urut = Surat::query()
            ->where('desa_id', $surat->desa_id)
            ->whereNotNull('nomor_surat')
            ->whereYear('tanggal_selesai', $tahun)
            ->count() + 1;

        do {
            $nomor = sprintf('470/%03d/%s/%s/%d', $urut, strtoupper($surat->jenis->value), $bulan, $tahun);
            $urut++;
        } while (Surat::query()->where('nomor_surat', $nomor)->exists());

        return $nomor;
    }

    /** Samarkan NIK: tampilkan 4 digit pertama saja. */
    private function samarNik(?string $nik): string
    {
        if (! $nik) {
            return '-';
        }

        return substr($nik, 0, 4).str_repeat('*', max(0, strlen($nik) - 4));
    }
}
