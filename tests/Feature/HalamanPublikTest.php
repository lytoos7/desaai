<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\Desa;
use App\Models\Umkm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HalamanPublikTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_utama_publik_menampilkan_desa_berita_dan_umkm(): void
    {
        $this->withoutVite();
        $desa = Desa::factory()->create();
        Berita::factory()->create(['desa_id' => $desa->id]);
        Umkm::factory()->create(['desa_id' => $desa->id]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home')
                ->has('beritaTerbaru', 1)
                ->has('umkmUnggulan', 1)
                ->where('desa.nama_desa', $desa->nama_desa));
    }

    public function test_berita_draf_tidak_tampil_publik(): void
    {
        $this->withoutVite();
        $berita = Berita::factory()->create(['diterbitkan_pada' => null]);

        $this->get('/berita/'.$berita->slug)->assertNotFound();
    }

    public function test_umkm_nonaktif_tidak_tampil_di_direktori_publik(): void
    {
        $this->withoutVite();
        $desa = Desa::factory()->create();
        Umkm::factory()->create(['desa_id' => $desa->id, 'aktif' => false, 'nama_usaha' => 'Usaha Sembunyi']);
        Umkm::factory()->create(['desa_id' => $desa->id, 'aktif' => true, 'nama_usaha' => 'Usaha Tampil']);

        $this->get('/umkm')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/UmkmIndex')
                ->has('umkms.data', 1)
                ->where('umkms.data.0.nama_usaha', 'Usaha Tampil'));
    }
}
