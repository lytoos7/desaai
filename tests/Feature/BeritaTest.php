<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\Desa;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BeritaTest extends TestCase
{
    use RefreshDatabase;

    private Desa $desa;
    private Desa $desaLain;
    private User $staf;
    private User $wargaUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->desa = Desa::factory()->create();
        $this->desaLain = Desa::factory()->create();

        $this->staf = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $this->staf->assignRole('operator');

        $this->wargaUser = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $this->wargaUser->assignRole('warga');
    }

    public function test_staf_dapat_membuat_berita_terbit_yang_tampil_publik(): void
    {
        $this->actingAs($this->staf)->post('/kelola/berita', [
            'judul' => 'Gotong Royong Warga',
            'ringkasan' => 'Kerja bakti membersihkan balai desa.',
            'isi' => 'Seluruh warga mengikuti kerja bakti pada hari Minggu.',
            'terbit' => true,
        ])->assertRedirect(route('kelola.berita.index'));

        $berita = Berita::query()->firstOrFail();
        $this->assertSame($this->desa->id, $berita->desa_id);
        $this->assertSame($this->staf->id, $berita->user_id);
        $this->assertNotNull($berita->diterbitkan_pada);

        $this->get('/berita/'.$berita->slug)->assertOk();
    }

    public function test_berita_tanpa_terbit_menjadi_draf_dan_tidak_tampil_publik(): void
    {
        $this->actingAs($this->staf)->post('/kelola/berita', [
            'judul' => 'Pengumuman Draf',
            'isi' => 'Isi yang belum siap terbit.',
        ])->assertRedirect(route('kelola.berita.index'));

        $berita = Berita::query()->firstOrFail();
        $this->assertNull($berita->diterbitkan_pada);

        $this->get('/berita/'.$berita->slug)->assertNotFound();
    }

    public function test_warga_tidak_dapat_membuat_berita(): void
    {
        $this->actingAs($this->wargaUser)->post('/kelola/berita', [
            'judul' => 'Berita Dari Warga',
            'isi' => 'Tidak boleh tersimpan.',
        ])->assertForbidden();

        $this->assertSame(0, Berita::query()->count());
    }

    public function test_staf_dapat_mengubah_dan_menghapus_berita_desanya(): void
    {
        $berita = Berita::factory()->create(['desa_id' => $this->desa->id, 'user_id' => $this->staf->id]);

        $this->actingAs($this->staf)->patch('/kelola/berita/'.$berita->id, [
            'judul' => 'Judul Hasil Ubah',
            'isi' => 'Isi hasil ubah.',
            'terbit' => true,
        ])->assertRedirect(route('kelola.berita.index'));

        $this->assertSame('Judul Hasil Ubah', $berita->fresh()->judul);

        $this->actingAs($this->staf)->delete('/kelola/berita/'.$berita->id)
            ->assertRedirect();

        $this->assertSame(0, Berita::query()->count());
    }

    public function test_staf_tidak_bisa_mengubah_berita_desa_lain(): void
    {
        $beritaLain = Berita::factory()->create(['desa_id' => $this->desaLain->id]);

        $this->actingAs($this->staf)->patch('/kelola/berita/'.$beritaLain->id, [
            'judul' => 'Dibajak Desa Lain',
            'isi' => 'Tidak boleh berubah.',
        ])->assertForbidden();

        $this->assertNotSame('Dibajak Desa Lain', $beritaLain->fresh()->judul);
    }

    public function test_staf_tidak_bisa_menghapus_berita_desa_lain(): void
    {
        $beritaLain = Berita::factory()->create(['desa_id' => $this->desaLain->id]);

        $this->actingAs($this->staf)->delete('/kelola/berita/'.$beritaLain->id)
            ->assertForbidden();

        $this->assertSame(1, Berita::query()->count());
    }

    public function test_berita_desa_lain_tidak_tampil_di_situs_desa_ini(): void
    {
        $beritaLain = Berita::factory()->create(['desa_id' => $this->desaLain->id]);

        // Situs publik melayani desa pertama (desa ini), jadi berita milik
        // desa lain harus 404 walau sudah terbit.
        $this->get('/berita/'.$beritaLain->slug)->assertNotFound();
    }
}
