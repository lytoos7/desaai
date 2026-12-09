<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Surat;
use App\Models\User;
use App\Models\Warga;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    private Desa $desa;
    private User $operator;
    private User $wargaUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->desa = Desa::factory()->create();
        $this->operator = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $this->operator->assignRole('operator');
        $this->wargaUser = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $this->wargaUser->assignRole('warga');
    }

    public function test_warga_tidak_bisa_melihat_data_kependudukan(): void
    {
        $this->actingAs($this->wargaUser)->get('/warga')->assertForbidden();
    }

    public function test_operator_bisa_melihat_data_kependudukan(): void
    {
        $this->actingAs($this->operator)->get('/warga')->assertOk();
    }

    public function test_warga_tidak_bisa_melihat_surat_orang_lain(): void
    {
        $pemilikLain = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $wargaLain = Warga::factory()->create(['desa_id' => $this->desa->id, 'user_id' => $pemilikLain->id]);
        $surat = Surat::factory()->create([
            'desa_id' => $this->desa->id,
            'warga_id' => $wargaLain->id,
            'user_id' => $pemilikLain->id,
        ]);

        $this->actingAs($this->wargaUser)->get('/surat/'.$surat->id)->assertForbidden();
        $this->actingAs($this->operator)->get('/surat/'.$surat->id)->assertOk();
    }

    public function test_warga_tidak_bisa_mengelola_pengguna_dan_profil_desa(): void
    {
        $this->actingAs($this->wargaUser)->get('/pengguna')->assertForbidden();
        $this->actingAs($this->wargaUser)->get('/profil-desa')->assertForbidden();
    }

    public function test_admin_bisa_mengaktifkan_akun_warga(): void
    {
        $admin = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $admin->assignRole('admin_desa');

        $target = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => false]);
        $target->assignRole('warga');

        $this->actingAs($admin)
            ->patch('/pengguna/'.$target->id, ['aktif' => true, 'role' => 'warga'])
            ->assertRedirect();

        $this->assertTrue($target->fresh()->aktif);
    }
}
