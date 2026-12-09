<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTokenTest extends TestCase
{
    use RefreshDatabase;

    private User $pengguna;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $desa = Desa::factory()->create();
        $this->pengguna = User::factory()->create(['desa_id' => $desa->id, 'aktif' => true]);
        $this->pengguna->assignRole('warga');
    }

    public function test_login_api_menerbitkan_token_yang_dapat_dipakai(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => $this->pengguna->email,
            'password' => 'password',
        ]);

        $response->assertOk()->assertJsonPath('success', true);
        $token = $response->json('data.token');
        $this->assertNotEmpty($token);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.email', $this->pengguna->email);
    }

    public function test_login_api_ditolak_untuk_kata_sandi_salah(): void
    {
        $this->postJson('/api/login', [
            'email' => $this->pengguna->email,
            'password' => 'bukan-password',
        ])->assertStatus(422);
    }

    public function test_login_api_ditolak_untuk_akun_nonaktif(): void
    {
        $this->pengguna->update(['aktif' => false]);

        $this->postJson('/api/login', [
            'email' => $this->pengguna->email,
            'password' => 'password',
        ])->assertForbidden();
    }

    public function test_token_akun_nonaktif_ditolak_di_rute_api(): void
    {
        // Catatan: status aktif dibaca dari basis data pada setiap
        // permintaan baru (proses PHP baru di produksi). Di dalam satu
        // tes, guard Sanctum menyimpan model pengguna yang sudah
        // ter-resolve, jadi penonaktifan di tengah tes tidak terlihat —
        // karena itu akun dibuat nonaktif sejak awal di sini.
        $nonaktif = User::factory()->create(['aktif' => false]);
        $nonaktif->assignRole('warga');
        $token = $nonaktif->createToken('uji')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/user')
            ->assertForbidden();
    }

    public function test_logout_api_mencabut_token(): void
    {
        $token = $this->pengguna->createToken('uji')->plainTextToken;
        $this->assertEquals(1, $this->pengguna->tokens()->count());

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/logout')
            ->assertOk();

        // Token benar-benar terhapus dari basis data.
        $this->assertEquals(0, $this->pengguna->tokens()->count());
    }

    public function test_token_yang_sudah_dicabut_ditolak(): void
    {
        $tokenModel = $this->pengguna->createToken('uji');
        $token = $tokenModel->plainTextToken;
        $tokenModel->accessToken->delete();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/user')
            ->assertUnauthorized();
    }

    public function test_rute_api_memerlukan_token(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }
}
