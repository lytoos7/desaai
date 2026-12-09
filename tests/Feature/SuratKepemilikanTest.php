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

class SuratKepemilikanTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;
    private User $wargaUser;
    private Warga $warga;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $desa = Desa::factory()->create();
        $this->operator = User::factory()->create(['desa_id' => $desa->id, 'aktif' => true]);
        $this->operator->assignRole('operator');
        $this->wargaUser = User::factory()->create(['desa_id' => $desa->id, 'aktif' => true]);
        $this->wargaUser->assignRole('warga');
        $this->warga = Warga::factory()->create(['desa_id' => $desa->id, 'user_id' => $this->wargaUser->id]);
    }

    private function buatSuratOlehStaf(): Surat
    {
        $this->actingAs($this->operator)->post('/surat', [
            'jenis' => 'domisili',
            'keperluan' => 'Dibuatkan di kantor desa',
            'warga_id' => $this->warga->id,
        ])->assertRedirect();

        return Surat::query()->latest('id')->firstOrFail();
    }

    public function test_surat_buatan_staf_terlihat_dan_dapat_dicetak_oleh_warga_pemilik(): void
    {
        $surat = $this->buatSuratOlehStaf();

        // Warga pemilik data dapat membuka detail suratnya.
        $this->actingAs($this->wargaUser)->get('/surat/'.$surat->id)->assertOk();

        // Selesaikan oleh operator, lalu warga mencetaknya.
        $this->actingAs($this->operator)
            ->patch('/surat/'.$surat->id.'/status', ['status' => 'selesai'])
            ->assertRedirect();

        $this->actingAs($this->wargaUser)->get('/surat/'.$surat->id.'/cetak')->assertOk();
    }

    public function test_transisi_status_dari_selesai_tidak_bisa_dibuka_kembali(): void
    {
        $surat = $this->buatSuratOlehStaf();

        $this->actingAs($this->operator)
            ->patch('/surat/'.$surat->id.'/status', ['status' => 'selesai'])
            ->assertRedirect();

        $this->actingAs($this->operator)
            ->patch('/surat/'.$surat->id.'/status', ['status' => 'diajukan'])
            ->assertSessionHasErrors('status');

        $surat->refresh();
        $this->assertEquals(StatusSurat::SELESAI, $surat->status);
        $this->assertNotEmpty($surat->nomor_surat);
        $this->assertNotNull($surat->tanggal_selesai);
    }

    public function test_nomor_surat_unik_dan_berurutan_per_tahun(): void
    {
        $pertama = $this->buatSuratOlehStaf();
        $this->actingAs($this->operator)
            ->patch('/surat/'.$pertama->id.'/status', ['status' => 'selesai'])
            ->assertRedirect();

        $kedua = $this->buatSuratOlehStaf();
        $this->actingAs($this->operator)
            ->patch('/surat/'.$kedua->id.'/status', ['status' => 'selesai'])
            ->assertRedirect();

        $pertama->refresh();
        $kedua->refresh();

        $this->assertNotEmpty($pertama->nomor_surat);
        $this->assertNotEmpty($kedua->nomor_surat);
        $this->assertNotEquals($pertama->nomor_surat, $kedua->nomor_surat);
        $this->assertMatchesRegularExpression('#^470/001/#', $pertama->nomor_surat);
        $this->assertMatchesRegularExpression('#^470/002/#', $kedua->nomor_surat);
    }

    public function test_arsip_surat_tidak_hilang_saat_akun_pengaju_dihapus(): void
    {
        $this->actingAs($this->wargaUser)->post('/surat', [
            'jenis' => 'domisili',
            'keperluan' => 'Pengajuan sendiri',
        ])->assertRedirect();

        $surat = Surat::query()->firstOrFail();

        $this->actingAs($this->wargaUser)
            ->delete('/profile', ['password' => 'password'])
            ->assertRedirect('/');

        $surat->refresh();
        $this->assertNull($surat->user_id);
        $this->assertEquals($this->warga->id, $surat->warga_id);
        $this->assertNotNull($this->warga->fresh());
    }
}
