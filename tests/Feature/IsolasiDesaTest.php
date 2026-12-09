<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\Desa;
use App\Models\Pengaduan;
use App\Models\Surat;
use App\Models\Umkm;
use App\Models\User;
use App\Models\Warga;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IsolasiDesaTest extends TestCase
{
    use RefreshDatabase;

    private Desa $desaA;
    private Desa $desaB;
    private User $stafA;
    private Warga $wargaB;
    private User $akunWargaB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->desaA = Desa::factory()->create();
        $this->desaB = Desa::factory()->create();

        $this->stafA = User::factory()->create(['desa_id' => $this->desaA->id, 'aktif' => true]);
        $this->stafA->assignRole('operator');

        $this->akunWargaB = User::factory()->create(['desa_id' => $this->desaB->id, 'aktif' => true]);
        $this->akunWargaB->assignRole('warga');
        $this->wargaB = Warga::factory()->create(['desa_id' => $this->desaB->id, 'user_id' => $this->akunWargaB->id]);
    }

    public function test_staf_tidak_bisa_mengubah_data_warga_desa_lain(): void
    {
        $this->actingAs($this->stafA)
            ->patch('/warga/'.$this->wargaB->id, [
                'nama' => 'Nama Diubah',
                'nik' => $this->wargaB->nik,
                'jenis_kelamin' => $this->wargaB->jenis_kelamin,
                'alamat' => 'Alamat lain',
                'rt' => '001',
                'rw' => '001',
                'status' => 'aktif',
            ])
            ->assertForbidden();

        $this->assertNotEquals('Nama Diubah', $this->wargaB->fresh()->nama);
    }

    public function test_staf_tidak_bisa_melihat_surat_desa_lain(): void
    {
        $suratB = Surat::factory()->create([
            'desa_id' => $this->desaB->id,
            'warga_id' => $this->wargaB->id,
            'user_id' => $this->akunWargaB->id,
        ]);

        $this->actingAs($this->stafA)->get('/surat/'.$suratB->id)->assertForbidden();
        $this->actingAs($this->stafA)->get('/surat/'.$suratB->id.'/cetak')->assertForbidden();

        // Pemilik yang sah tetap bisa.
        $this->actingAs($this->akunWargaB)->get('/surat/'.$suratB->id)->assertOk();
    }

    public function test_staf_tidak_bisa_melihat_pengaduan_desa_lain(): void
    {
        $pengaduanB = Pengaduan::factory()->create([
            'desa_id' => $this->desaB->id,
            'user_id' => $this->akunWargaB->id,
        ]);

        $this->actingAs($this->stafA)->get('/pengaduan/'.$pengaduanB->id)->assertForbidden();
        $this->actingAs($this->akunWargaB)->get('/pengaduan/'.$pengaduanB->id)->assertOk();
    }

    public function test_staf_tidak_bisa_mengubah_atau_menghapus_umkm_desa_lain(): void
    {
        $umkmB = Umkm::factory()->create([
            'desa_id' => $this->desaB->id,
            'user_id' => $this->akunWargaB->id,
        ]);

        $this->actingAs($this->stafA)
            ->patch('/kelola/umkm/'.$umkmB->id, [
                'nama_usaha' => 'Diubah',
                'nama_pemilik' => 'Orang Lain',
                'kategori' => 'kuliner',
                'kontak' => '0800000000',
            ])
            ->assertForbidden();

        $this->actingAs($this->stafA)
            ->delete('/kelola/umkm/'.$umkmB->id)
            ->assertForbidden();

        $this->assertNotEquals('Diubah', $umkmB->fresh()->nama_usaha);
    }

    public function test_berita_desa_lain_tidak_tampil_di_situs_publik_desa_ini(): void
    {
        $beritaB = Berita::factory()->create(['desa_id' => $this->desaB->id]);

        $this->get('/berita/'.$beritaB->slug)->assertNotFound();

        $beritaA = Berita::factory()->create(['desa_id' => $this->desaA->id]);
        $this->get('/berita/'.$beritaA->slug)->assertOk();
    }
}
