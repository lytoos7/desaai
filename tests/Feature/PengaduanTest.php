<?php

namespace Tests\Feature;

use App\Enums\StatusPengaduan;
use App\Models\Desa;
use App\Models\Pengaduan;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengaduanTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;
    private User $wargaUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $desa = Desa::factory()->create();
        $this->operator = User::factory()->create(['desa_id' => $desa->id, 'aktif' => true]);
        $this->operator->assignRole('operator');
        $this->wargaUser = User::factory()->create(['desa_id' => $desa->id, 'aktif' => true]);
        $this->wargaUser->assignRole('warga');
    }

    public function test_warga_mengirim_dan_operator_menanggapi_pengaduan(): void
    {
        $this->actingAs($this->wargaUser)->post('/pengaduan', [
            'judul' => 'Jalan berlubang di RT 002',
            'kategori' => 'infrastruktur',
            'isi' => 'Jalan di depan balai desa berlubang dan membahayakan pengendara.',
        ])->assertRedirect();

        $pengaduan = Pengaduan::query()->firstOrFail();
        $this->assertEquals(StatusPengaduan::BARU, $pengaduan->status);

        // Warga tidak boleh menanggapi
        $this->actingAs($this->wargaUser)
            ->patch('/pengaduan/'.$pengaduan->id.'/tanggapi', [
                'status' => 'selesai',
                'tanggapan' => 'Sudah diperbaiki.',
            ])
            ->assertForbidden();

        // Operator menanggapi
        $this->actingAs($this->operator)
            ->patch('/pengaduan/'.$pengaduan->id.'/tanggapi', [
                'status' => 'selesai',
                'tanggapan' => 'Sudah dijadwalkan perbaikan minggu ini.',
            ])
            ->assertRedirect();

        $pengaduan->refresh();
        $this->assertEquals(StatusPengaduan::SELESAI, $pengaduan->status);
        $this->assertEquals($this->operator->id, $pengaduan->ditanggapi_oleh);
    }

    public function test_warga_tidak_bisa_melihat_pengaduan_orang_lain(): void
    {
        $pengaduan = Pengaduan::factory()->create();

        $this->actingAs($this->wargaUser)->get('/pengaduan/'.$pengaduan->id)->assertForbidden();
    }
}
