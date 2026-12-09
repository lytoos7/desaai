<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Umkm;
use App\Models\User;
use App\Models\Warga;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UmkmModerasiTest extends TestCase
{
    use RefreshDatabase;

    private Desa $desa;
    private User $operator;
    private User $wargaUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->desa = Desa::factory()->create();
        $this->operator = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $this->operator->assignRole('operator');
        $this->wargaUser = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $this->wargaUser->assignRole('warga');
    }

    public function test_umkm_dari_warga_menunggu_moderasi_dan_tidak_tampil_publik(): void
    {
        $this->actingAs($this->wargaUser)->post('/kelola/umkm', [
            'nama_usaha' => 'Warung Warga',
            'nama_pemilik' => 'Budi',
            'kategori' => 'kuliner',
            'kontak' => '08123456789',
            'aktif' => true, // warga mencoba langsung mengaktifkan — harus diabaikan
        ])->assertRedirect();

        $umkm = Umkm::query()->firstOrFail();
        $this->assertFalse($umkm->aktif);

        // Tidak tampil di direktori publik sebelum dimoderasi.
        $this->get('/umkm')->assertOk();
        $this->assertEquals(0, Umkm::query()->where('aktif', true)->count());

        // Staf mengaktifkan → tampil.
        $this->actingAs($this->operator)
            ->patch('/kelola/umkm/'.$umkm->id, [
                'nama_usaha' => 'Warung Warga',
                'nama_pemilik' => 'Budi',
                'kategori' => 'kuliner',
                'kontak' => '08123456789',
                'aktif' => true,
            ])
            ->assertRedirect();

        $this->assertTrue($umkm->fresh()->aktif);
    }

    public function test_pencarian_warga_untuk_surat_mengembalikan_nik_tersamar(): void
    {
        $warga = Warga::factory()->create([
            'desa_id' => $this->desa->id,
            'nama' => 'Sari Wulandari',
            'nik' => '3201015505850002',
        ]);

        $response = $this->actingAs($this->operator)
            ->getJson('/surat/cari-warga?q=Sari');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($warga->id, $data[0]['id']);
        $this->assertStringStartsWith('3201', $data[0]['nik_samar']);
        $this->assertStringNotContainsString('3201015505850002', json_encode($data));

        // Warga biasa tidak boleh memakai endpoint pencarian staf.
        $this->actingAs($this->wargaUser)
            ->getJson('/surat/cari-warga?q=Sari')
            ->assertForbidden();
    }
}
