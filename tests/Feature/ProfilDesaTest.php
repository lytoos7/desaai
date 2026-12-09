<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfilDesaTest extends TestCase
{
    use RefreshDatabase;

    private Desa $desa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->desa = Desa::factory()->create();
    }

    private function buatPengguna(string $peran): User
    {
        $user = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $user->assignRole($peran);

        return $user;
    }

    /**
     * @return array<string, string>
     */
    private function payloadProfil(): array
    {
        return [
            'nama_desa' => 'Sukamaju Baru',
            'kecamatan' => $this->desa->kecamatan,
            'kabupaten' => $this->desa->kabupaten,
            'provinsi' => $this->desa->provinsi,
        ];
    }

    public function test_admin_desa_boleh_memperbarui_profil_desa(): void
    {
        $this->actingAs($this->buatPengguna('admin_desa'))
            ->patch('/profil-desa', $this->payloadProfil())
            ->assertRedirect();

        $this->assertSame('Sukamaju Baru', $this->desa->fresh()->nama_desa);
    }

    public function test_kepala_desa_boleh_memperbarui_profil_desa(): void
    {
        $this->actingAs($this->buatPengguna('kepala_desa'))
            ->patch('/profil-desa', $this->payloadProfil())
            ->assertRedirect();

        $this->assertSame('Sukamaju Baru', $this->desa->fresh()->nama_desa);
    }

    public function test_operator_tidak_boleh_memperbarui_profil_desa(): void
    {
        $namaAsli = $this->desa->nama_desa;

        $this->actingAs($this->buatPengguna('operator'))
            ->patch('/profil-desa', $this->payloadProfil())
            ->assertForbidden();

        $this->assertSame($namaAsli, $this->desa->fresh()->nama_desa);
    }

    public function test_warga_tidak_boleh_memperbarui_profil_desa(): void
    {
        $namaAsli = $this->desa->nama_desa;

        $this->actingAs($this->buatPengguna('warga'))
            ->patch('/profil-desa', $this->payloadProfil())
            ->assertForbidden();

        $this->assertSame($namaAsli, $this->desa->fresh()->nama_desa);
    }

    public function test_admin_desa_boleh_membuka_halaman_profil_desa(): void
    {
        $this->withoutVite();

        $this->actingAs($this->buatPengguna('admin_desa'))
            ->get('/profil-desa')
            ->assertOk();
    }
}
