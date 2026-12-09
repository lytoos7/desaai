<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Surat;
use App\Models\User;
use App\Models\Warga;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TautanWargaTest extends TestCase
{
    use RefreshDatabase;

    private Desa $desa;
    private User $operator;
    private User $akunWarga;
    private Warga $warga;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->desa = Desa::factory()->create();
        $this->operator = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $this->operator->assignRole('operator');
        $this->akunWarga = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $this->akunWarga->assignRole('warga');
        $this->warga = Warga::factory()->create(['desa_id' => $this->desa->id, 'user_id' => null]);
    }

    /** Payload formulir warga yang valid, dengan tambahan override. */
    private function payload(array $override = []): array
    {
        return array_merge([
            'nama' => $this->warga->nama,
            'nik' => $this->warga->nik,
            'nomor_kk' => $this->warga->nomor_kk,
            'jenis_kelamin' => $this->warga->jenis_kelamin,
            'tempat_lahir' => $this->warga->tempat_lahir,
            'tanggal_lahir' => $this->warga->tanggal_lahir?->format('Y-m-d'),
            'alamat' => $this->warga->alamat,
            'rt' => $this->warga->rt,
            'rw' => $this->warga->rw,
            'dusun' => $this->warga->dusun,
            'agama' => $this->warga->agama,
            'status_perkawinan' => $this->warga->status_perkawinan,
            'pekerjaan' => $this->warga->pekerjaan,
            'status' => $this->warga->status,
            'user_id' => null,
        ], $override);
    }

    public function test_staf_dapat_menautkan_akun_ke_data_warga_dan_warga_bisa_mengajukan_surat(): void
    {
        // Sebelum tertaut: warga ditolak mengajukan surat.
        $this->actingAs($this->akunWarga)
            ->post('/surat', ['jenis' => 'domisili', 'keperluan' => 'Uji'])
            ->assertSessionHas('error');
        $this->assertEquals(0, Surat::query()->count());

        // Operator menautkan lewat formulir Data Warga.
        $this->actingAs($this->operator)
            ->patch('/warga/'.$this->warga->id, $this->payload(['user_id' => $this->akunWarga->id]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('warga.index', absolute: false));

        $this->assertEquals($this->akunWarga->id, $this->warga->fresh()->user_id);

        // Setelah tertaut: alur pengajuan surat berjalan penuh. Model
        // pengguna dimuat ulang agar relasi warga tidak memakai cache
        // dari percobaan pertama (di produksi setiap permintaan memuat
        // pengguna segar dari basis data).
        $this->actingAs($this->akunWarga->fresh())
            ->post('/surat', ['jenis' => 'domisili', 'keperluan' => 'Melamar pekerjaan'])
            ->assertRedirect();

        $this->assertEquals(1, Surat::query()->where('warga_id', $this->warga->id)->count());
    }

    public function test_tautan_ditolak_untuk_akun_desa_lain(): void
    {
        $desaLain = Desa::factory()->create();
        $akunLain = User::factory()->create(['desa_id' => $desaLain->id, 'aktif' => true]);
        $akunLain->assignRole('warga');

        $this->actingAs($this->operator)
            ->patch('/warga/'.$this->warga->id, $this->payload(['user_id' => $akunLain->id]))
            ->assertSessionHasErrors('user_id');

        $this->assertNull($this->warga->fresh()->user_id);
    }

    public function test_tautan_ditolak_bila_akun_sudah_terhubung_ke_warga_lain(): void
    {
        Warga::factory()->create(['desa_id' => $this->desa->id, 'user_id' => $this->akunWarga->id]);

        $this->actingAs($this->operator)
            ->patch('/warga/'.$this->warga->id, $this->payload(['user_id' => $this->akunWarga->id]))
            ->assertSessionHasErrors('user_id');

        $this->assertNull($this->warga->fresh()->user_id);
    }

    public function test_tautan_dapat_dilepas(): void
    {
        $this->warga->update(['user_id' => $this->akunWarga->id]);

        $this->actingAs($this->operator)
            ->patch('/warga/'.$this->warga->id, $this->payload(['user_id' => '']))
            ->assertSessionHasNoErrors();

        $this->assertNull($this->warga->fresh()->user_id);
    }
}
