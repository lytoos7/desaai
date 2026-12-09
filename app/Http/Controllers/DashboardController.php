<?php

namespace App\Http\Controllers;

use App\Enums\StatusPengaduan;
use App\Enums\StatusSurat;
use App\Models\Berita;
use App\Models\Pengaduan;
use App\Models\Surat;
use App\Models\Umkm;
use App\Models\User;
use App\Models\Warga;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        if ($user->isStafDesa()) {
            return Inertia::render('Dashboard', [
                'statistik' => [
                    'jumlah_warga' => Warga::query()->where('desa_id', $user->desa_id)->count(),
                    'surat_diajukan' => Surat::query()->where('desa_id', $user->desa_id)->where('status', StatusSurat::DIAJUKAN)->count(),
                    'surat_diproses' => Surat::query()->where('desa_id', $user->desa_id)->where('status', StatusSurat::DIPROSES)->count(),
                    'surat_selesai' => Surat::query()->where('desa_id', $user->desa_id)->where('status', StatusSurat::SELESAI)->count(),
                    'pengaduan_terbuka' => Pengaduan::query()->where('desa_id', $user->desa_id)
                        ->whereIn('status', [StatusPengaduan::BARU, StatusPengaduan::DIPROSES])->count(),
                    'jumlah_umkm' => Umkm::query()->where('desa_id', $user->desa_id)->count(),
                    'jumlah_berita' => Berita::query()->where('desa_id', $user->desa_id)->count(),
                    'akun_menunggu' => $user->isAdminDesa()
                        ? User::query()->where('desa_id', $user->desa_id)->where('aktif', false)->count()
                        : 0,
                ],
                'surat_terbaru' => Surat::query()->where('desa_id', $user->desa_id)
                    ->with('warga:id,nama')->latest()->take(5)
                    ->get(['id', 'warga_id', 'jenis', 'status', 'created_at']),
            ]);
        }

        return Inertia::render('Dashboard', [
            'statistik' => [
                'surat_saya' => $user->surats()->count(),
                'surat_saya_berjalan' => $user->surats()
                    ->whereIn('status', [StatusSurat::DIAJUKAN, StatusSurat::DIPROSES])->count(),
                'pengaduan_saya' => $user->pengaduans()->count(),
                'pengaduan_saya_terbuka' => $user->pengaduans()
                    ->whereIn('status', [StatusPengaduan::BARU, StatusPengaduan::DIPROSES])->count(),
            ],
            'surat_terbaru' => $user->surats()->latest()->take(5)
                ->get(['id', 'jenis', 'status', 'nomor_surat', 'created_at']),
        ]);
    }
}
