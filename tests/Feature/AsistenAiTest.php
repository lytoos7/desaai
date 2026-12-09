<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AsistenAiTest extends TestCase
{
    use RefreshDatabase;

    private User $wargaUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['services.ai.key' => null]); // paksa Mode Demo

        $desa = Desa::factory()->create();
        $this->wargaUser = User::factory()->create(['desa_id' => $desa->id, 'aktif' => true]);
        $this->wargaUser->assignRole('warga');
    }

    public function test_tanya_info_dalam_mode_demo_berlabel_jelas(): void
    {
        $response = $this->actingAs($this->wargaUser)
            ->postJson('/asisten-ai/tanya', ['pertanyaan' => 'Bagaimana cara mengajukan surat domisili?']);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.demo', true);

        $this->assertStringContainsString('Mode Demo', $response->json('data.teks'));
    }

    public function test_draf_surat_dalam_mode_demo(): void
    {
        $response = $this->actingAs($this->wargaUser)
            ->postJson('/asisten-ai/draf-surat', [
                'jenis' => 'domisili',
                'nama' => 'Budi Santoso',
                'nik' => '3201010101800001',
                'alamat' => 'Kp. Sukamaju',
                'keperluan' => 'Persyaratan melamar pekerjaan',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.demo', true);

        $this->assertStringContainsString('Budi Santoso', $response->json('data.teks'));
    }

    public function test_tamu_tidak_bisa_memakai_asisten(): void
    {
        // Rute web: tamu dialihkan ke halaman login.
        $this->post('/asisten-ai/tanya', ['pertanyaan' => 'Halo'])
            ->assertRedirect(route('login', absolute: false));
    }
}
