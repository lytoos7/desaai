<?php

namespace App\Http\Controllers;

use App\Enums\JenisSurat;
use App\Enums\StatusSurat;
use App\Http\Requests\StoreSuratRequest;
use App\Http\Requests\UpdateStatusSuratRequest;
use App\Models\Desa;
use App\Models\Surat;
use App\Models\Warga;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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
                // Warga hanya melihat surat atas data kependudukannya
                // (tautan warga.user_id) — bukan surat yang kebetulan
                // ia catat sebagai staf, agar demosi peran tidak
                // menyisakan akses ke surat warga lain.
                fn ($query) => $query->whereHas('warga', fn ($w) => $w->where('user_id', $user->id)))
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

        // Semua status kependudukan ditampilkan — termasuk pindah dan
        // meninggal — karena surat tertentu (mis. Surat Kematian) justru
        // dibuat untuk warga yang sudah tidak aktif. Status nonaktif
        // diberi label jelas pada hasil agar staf tidak salah pilih.
        $hasil = Warga::query()
            ->where('desa_id', $request->user()->desa_id)
            ->when($kata !== '', function ($query) use ($kata) {
                // Escape wildcard LIKE agar "%"/"_" dari pengguna
                // diperlakukan sebagai karakter biasa.
                $aman = addcslashes($kata, '%_\\');
                $query->where(function ($q) use ($aman) {
                    $q->where('nama', 'like', "%{$aman}%")
                        ->orWhere('nik', 'like', "%{$aman}%");
                });
            })
            ->orderBy('nama')
            ->limit(10)
            ->get(['id', 'nama', 'nik', 'status'])
            ->map(fn (Warga $warga) => [
                'id' => $warga->id,
                'nama' => $warga->nama,
                'nik_samar' => $this->samarNik($warga->nik),
                'status' => $warga->status,
                'label_status' => Warga::labelStatus($warga->status),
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
            // Opsi status pada formulir pemrosesan hanya memuat transisi
            // yang sah dari status saat ini; status akhir (selesai/
            // ditolak) tidak menawarkan perubahan apa pun.
            'transisiStatus' => collect($surat->status->transisiBerikutnya())
                ->reject(fn (StatusSurat $status) => $status === $surat->status)
                ->map(fn (StatusSurat $status) => ['value' => $status->value, 'label' => $status->label()])
                ->values()
                ->all(),
        ]);
    }

    public function updateStatus(UpdateStatusSuratRequest $request, Surat $surat): RedirectResponse
    {
        $status = StatusSurat::from($request->validated('status'));

        DB::transaction(function () use ($request, $surat, $status) {
            // Muat ulang SURAT TARGET dengan kunci baris di dalam transaksi.
            // (lockForUpdate pada model route-binding tanpa whereKey akan
            // mengunci baris pertama tabel — bukan surat yang diproses.)
            $terkunci = Surat::query()->whereKey($surat->getKey())->lockForUpdate()->firstOrFail();

            // Validasi transisi diulang di dalam transaksi terhadap status
            // TERKINI, menutup celah TOCTOU antara validasi FormRequest
            // dan penulisan (dua operator dapat memproses bersamaan).
            // Status akhir (selesai/ditolak) terkunci penuh: tidak ada
            // mutasi apa pun lagi — termasuk catatan_operator dan
            // diproses_oleh — agar arsip surat resmi tidak berubah.
            if (in_array($terkunci->status, [StatusSurat::SELESAI, StatusSurat::DITOLAK], true)) {
                throw ValidationException::withMessages([
                    'status' => "Surat sudah berstatus akhir ({$terkunci->status->label()}) dan tidak dapat diubah lagi.",
                ]);
            }

            if (! $terkunci->status->bolehPindahKe($status)) {
                throw ValidationException::withMessages([
                    'status' => "Status tidak dapat diubah dari {$terkunci->status->label()} menjadi {$status->label()}.",
                ]);
            }

            $data = [
                'status' => $status,
                'catatan_operator' => $request->validated('catatan_operator'),
                'diproses_oleh' => $request->user()->id,
            ];

            if ($status === StatusSurat::SELESAI) {
                $data['tanggal_selesai'] = $terkunci->tanggal_selesai ?? now();
                $data['nomor_surat'] = $terkunci->nomor_surat ?? $this->buatNomorSurat($terkunci);
            }

            $terkunci->update($data);

            // Bekukan snapshot arsip tepat saat surat selesai: cetakan
            // sesudah ini tidak mengikuti perubahan data live.
            if ($status === StatusSurat::SELESAI && empty($terkunci->snapshot)) {
                $terkunci->forceFill(['snapshot' => $terkunci->buatSnapshot()])->save();
            }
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
     * Nomor surat: <kode klasifikasi>/<urut 3 digit>/<kode jenis>/<bulan romawi>/<tahun>.
     * Urutan dihitung per desa per tahun berjalan. Baris desa dikunci
     * lebih dulu (di dalam transaksi pemanggil) agar dua penyelesaian
     * surat bersamaan di desa yang sama tidak menghitung urutan yang
     * sama; constraint unique gabungan (desa_id, nomor_surat) menjadi
     * pengaman terakhir.
     */
    private function buatNomorSurat(Surat $surat): string
    {
        Desa::query()->whereKey($surat->desa_id)->lockForUpdate()->first();

        $romawi = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $tahun = now()->year;
        $bulan = $romawi[(int) now()->format('n')] ?? 'I';

        $urut = Surat::query()
            ->where('desa_id', $surat->desa_id)
            ->whereNotNull('nomor_surat')
            ->whereYear('tanggal_selesai', $tahun)
            ->count() + 1;

        do {
            $nomor = sprintf('%s/%03d/%s/%s/%d', $surat->jenis->kodeKlasifikasi(), $urut, strtoupper($surat->jenis->value), $bulan, $tahun);
            $urut++;
        } while (Surat::query()
            ->where('desa_id', $surat->desa_id)
            ->where('nomor_surat', $nomor)
            ->exists());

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
