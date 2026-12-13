<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use App\Models\Desa;
use App\Models\Umkm;
use Inertia\Inertia;
use Inertia\Response;

class PublicController extends Controller
{
    private function desa(): ?Desa
    {
        return Desa::query()->where('aktif', true)->first() ?? Desa::query()->first();
    }

    private function ringkasDesa(?Desa $desa): ?array
    {
        if (! $desa) {
            return null;
        }

        return [
            'nama_desa' => $desa->nama_desa,
            'kecamatan' => $desa->kecamatan,
            'kabupaten' => $desa->kabupaten,
            'provinsi' => $desa->provinsi,
            'alamat' => $desa->alamatLengkap(),
            'telepon' => $desa->telepon,
            'email' => $desa->email,
            'website' => $desa->website,
            'logo' => $desa->logo,
            'nama_kepala_desa' => $desa->nama_kepala_desa,
            'deskripsi' => $desa->deskripsi,
        ];
    }

    public function home(): Response
    {
        $desa = $this->desa();

        return Inertia::render('Public/Home', [
            'desa' => $this->ringkasDesa($desa),
            'beritaTerbaru' => $desa
                ? Berita::query()->where('desa_id', $desa->id)->terbit()->latest('diterbitkan_pada')->take(3)
                    ->get(['id', 'judul', 'slug', 'ringkasan', 'diterbitkan_pada'])
                : [],
            'umkmUnggulan' => $desa
                ? Umkm::query()->where('desa_id', $desa->id)->where('aktif', true)->latest()->take(6)
                    ->get(['id', 'nama_usaha', 'nama_pemilik', 'kategori', 'deskripsi', 'kontak'])
                : [],
        ]);
    }

    public function beritaIndex(): Response
    {
        $desa = $this->desa();

        return Inertia::render('Public/BeritaIndex', [
            'desa' => $this->ringkasDesa($desa),
            'beritas' => $desa
                ? Berita::query()->where('desa_id', $desa->id)->terbit()->latest('diterbitkan_pada')
                    ->paginate(9, ['id', 'judul', 'slug', 'ringkasan', 'diterbitkan_pada'])
                : ['data' => [], 'links' => []],
        ]);
    }

    public function beritaShow(string $slug): Response
    {
        // Slug unik per desa: cari berita milik desa instansi ini,
        // bukan sekadar slug pertama yang cocok di basis data.
        $berita = Berita::query()
            ->where('desa_id', $this->desa()?->id)
            ->where('slug', $slug)
            ->first();
        abort_if($berita === null, 404);
        abort_if($berita->diterbitkan_pada === null || $berita->diterbitkan_pada->isFuture(), 404);

        return Inertia::render('Public/BeritaShow', [
            'desa' => $this->ringkasDesa($this->desa()),
            'berita' => $berita->only(['id', 'judul', 'slug', 'ringkasan', 'isi', 'gambar', 'diterbitkan_pada']),
        ]);
    }

    public function umkmIndex(): Response
    {
        $desa = $this->desa();

        return Inertia::render('Public/UmkmIndex', [
            'desa' => $this->ringkasDesa($desa),
            'umkms' => $desa
                ? Umkm::query()->where('desa_id', $desa->id)->where('aktif', true)->latest()
                    ->paginate(12, ['id', 'nama_usaha', 'nama_pemilik', 'kategori', 'deskripsi', 'kontak', 'alamat'])
                : ['data' => [], 'links' => []],
        ]);
    }
}
