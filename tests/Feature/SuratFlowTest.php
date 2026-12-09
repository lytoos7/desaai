<?php

namespace Tests\Feature;

use App\Enums\StatusSurat;
use App\Models\Desa;
use App\Models\Surat;
use App\Models\User;
use App\Models\Warga;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuratFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;
    private User $wargaUser;
    private Warga $warga;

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
        $this->warga = Warga::factory()->create(['desa_id' => $desa->id, 'user_id' => $this->wargaUser->id]);
    }

    public function test_alur_surat_dari_pengajuan_sampai_cetak(): void
    {
        // Warga mengajukan surat
        $response = $this->actingAs($this->wargaUser)->post('/surat', [
            'jenis' => 'domisili',
            'keperluan' => 'Persyaratan melamar pekerjaan',
        ]);

        $surat = Surat::query()->firstOrFail();
        $response->assertRedirect(route('surat.show', $surat, absolute: false));
        $this->assertEquals(StatusSurat::DIAJUKAN, $surat->status);
        $this->assertEquals($this->warga->id, $surat->warga_id);

        // Belum selesai: tidak bisa dicetak
        $this->actingAs($this->wargaUser)->get('/surat/'.$surat->id.'/cetak')->assertForbidden();

        // Warga tidak bisa mengubah status
        $this->actingAs($this->wargaUser)
            ->patch('/surat/'.$surat->id.'/status', ['status' => 'selesai'])
            ->assertForbidden();

        // Operator memproses sampai selesai -> nomor surat terbit
        $this->actingAs($this->operator)
            ->patch('/surat/'.$surat->id.'/status', ['status' => 'selesai'])
            ->assertRedirect();

        $surat->refresh();
        $this->assertEquals(StatusSurat::SELESAI, $surat->status);
        $this->assertNotEmpty($surat->nomor_surat);
        $this->assertNotNull($surat->tanggal_selesai);

        // Setelah selesai: bisa dicetak oleh pemilik
        $this->actingAs($this->wargaUser)->get('/surat/'.$surat->id.'/cetak')->assertOk();
    }

    public function test_warga_tanpa_data_kependudukan_ditolak_dengan_pesan(): void
    {
        $tanpaWarga = User::factory()->create(['aktif' => true]);
        $tanpaWarga->assignRole('warga');

        $this->actingAs($tanpaWarga)
            ->post('/surat', ['jenis' => 'domisili', 'keperluan' => 'Uji'])
            ->assertSessionHas('error');

        $this->assertEquals(0, Surat::query()->count());
    }

    public function test_operator_mengajukan_atas_nama_warga(): void
    {
        $this->actingAs($this->operator)->post('/surat', [
            'jenis' => 'usaha',
            'keperluan' => 'Pengajuan modal UMKM',
            'warga_id' => $this->warga->id,
        ])->assertRedirect();

        $this->assertEquals(1, Surat::query()->where('warga_id', $this->warga->id)->count());
    }
}
