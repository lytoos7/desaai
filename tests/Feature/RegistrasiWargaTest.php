<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Desa;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrasiWargaTest extends TestCase
{
    use RefreshDatabase;

    public function test_registrasi_publik_mendapat_role_warga_dan_belum_aktif(): void
    {
        $this->seed(RoleSeeder::class);
        $desa = Desa::factory()->create();

        $response = $this->post('/register', [
            'name' => 'Warga Baru',
            'email' => 'baru@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect(route('menunggu-verifikasi', absolute: false));

        $user = User::query()->where('email', 'baru@example.com')->first();
        $this->assertNotNull($user);
        $this->assertFalse($user->aktif);
        $this->assertEquals($desa->id, $user->desa_id);
        $this->assertTrue($user->hasRole(UserRole::WARGA->value));
    }

    public function test_akun_belum_aktif_dialihkan_dari_dashboard(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['aktif' => false]);
        $user->assignRole(UserRole::WARGA->value);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('menunggu-verifikasi', absolute: false));
    }

    public function test_akun_aktif_bisa_membuka_dashboard(): void
    {
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['aktif' => true]);
        $user->assignRole(UserRole::WARGA->value);

        $this->actingAs($user)->get('/dashboard')->assertOk();
    }
}
