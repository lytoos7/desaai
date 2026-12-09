<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EskalasiPeranTest extends TestCase
{
    use RefreshDatabase;

    private Desa $desa;
    private User $superAdmin;
    private User $adminDesa;
    private User $operator;
    private User $wargaTarget;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->desa = Desa::factory()->create();

        $this->superAdmin = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $this->superAdmin->assignRole('super_admin');

        $this->adminDesa = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $this->adminDesa->assignRole('admin_desa');

        $this->operator = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $this->operator->assignRole('operator');

        $this->wargaTarget = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => false]);
        $this->wargaTarget->assignRole('warga');
    }

    public function test_admin_desa_tidak_bisa_menyentuh_akun_super_admin(): void
    {
        $this->actingAs($this->adminDesa)
            ->patch('/pengguna/'.$this->superAdmin->id, ['aktif' => false, 'role' => 'super_admin'])
            ->assertForbidden();

        $this->assertTrue($this->superAdmin->fresh()->aktif);
    }

    public function test_admin_desa_tidak_bisa_menetapkan_peran_super_admin(): void
    {
        $this->actingAs($this->adminDesa)
            ->patch('/pengguna/'.$this->wargaTarget->id, ['aktif' => true, 'role' => 'super_admin'])
            ->assertSessionHasErrors('role');

        $this->assertFalse($this->wargaTarget->fresh()->hasRole('super_admin'));
    }

    public function test_admin_desa_bisa_mengatur_peran_non_super_admin(): void
    {
        $this->actingAs($this->adminDesa)
            ->patch('/pengguna/'.$this->wargaTarget->id, ['aktif' => true, 'role' => 'operator'])
            ->assertSessionHasNoErrors();

        $target = $this->wargaTarget->fresh();
        $this->assertTrue($target->aktif);
        $this->assertTrue($target->hasRole('operator'));
    }

    public function test_super_admin_bisa_menetapkan_super_admin(): void
    {
        $this->actingAs($this->superAdmin)
            ->patch('/pengguna/'.$this->wargaTarget->id, ['aktif' => true, 'role' => 'super_admin'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($this->wargaTarget->fresh()->hasRole('super_admin'));
    }

    public function test_operator_bisa_melihat_daftar_dan_mengaktifkan_akun_warga(): void
    {
        $this->actingAs($this->operator)->get('/pengguna')->assertOk();

        $this->actingAs($this->operator)
            ->patch('/pengguna/'.$this->wargaTarget->id, ['aktif' => true, 'role' => 'warga'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($this->wargaTarget->fresh()->aktif);
    }

    public function test_operator_tidak_bisa_mengubah_peran_akun(): void
    {
        $this->actingAs($this->operator)
            ->patch('/pengguna/'.$this->wargaTarget->id, ['aktif' => true, 'role' => 'operator'])
            ->assertSessionHasErrors('role');

        $this->assertTrue($this->wargaTarget->fresh()->hasRole('warga'));
    }

    public function test_operator_tidak_bisa_menyentuh_akun_staf(): void
    {
        $stafLain = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $stafLain->assignRole('sekretaris');

        $this->actingAs($this->operator)
            ->patch('/pengguna/'.$stafLain->id, ['aktif' => false, 'role' => 'sekretaris'])
            ->assertForbidden();
    }

    public function test_pengelolaan_akun_terbatas_pada_desa_yang_sama(): void
    {
        $desaLain = Desa::factory()->create();
        $akunLain = User::factory()->create(['desa_id' => $desaLain->id, 'aktif' => false]);
        $akunLain->assignRole('warga');

        $this->actingAs($this->adminDesa)
            ->patch('/pengguna/'.$akunLain->id, ['aktif' => true, 'role' => 'warga'])
            ->assertForbidden();
    }
}
