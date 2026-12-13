<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Surat;
use App\Models\User;
use App\Models\Warga;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Regresi audit eksternal 13 Desember 2026: akses surat pasca-demosi,
 * registrasi multi-desa, privasi AI, snapshot arsip, token Sanctum,
 * dan format cetak surat resmi.
 */
class AuditDesember2026Test extends TestCase
{
    use RefreshDatabase;

    private Desa $desa;
    private User $operator;
    private User $wargaUser;
    private Warga $warga;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->desa = Desa::factory()->create([
            'nama_kepala_desa' => 'H. Dedi Supriadi',
            'nip_kepala_desa' => '196801011990031001',
        ]);
        $this->operator = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $this->operator->assignRole('operator');
        $this->wargaUser = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $this->wargaUser->assignRole('warga');
        $this->warga = Warga::factory()->create([
            'desa_id' => $this->desa->id,
            'user_id' => $this->wargaUser->id,
            'nama' => 'Budi Santoso',
            'tanggal_lahir' => '1990-12-13',
        ]);
    }

    private function suratSelesai(): Surat
    {
        $this->actingAs($this->operator)->post('/surat', [
            'jenis' => 'domisili',
            'keperluan' => 'Persyaratan melamar pekerjaan',
            'warga_id' => $this->warga->id,
        ])->assertRedirect();

        $surat = Surat::query()->latest('id')->firstOrFail();

        $this->actingAs($this->operator)
            ->patch('/surat/'.$surat->id.'/status', ['status' => 'selesai'])
            ->assertRedirect();

        return $surat->refresh();
    }

    // ---- B: akses surat hanya lewat tautan warga ----

    public function test_operator_yang_didemosi_tidak_bisa_melihat_surat_buatannya(): void
    {
        $surat = $this->suratSelesai();

        // Demosi operator menjadi warga biasa.
        $this->operator->syncRoles(['warga']);

        $this->actingAs($this->operator)->get('/surat/'.$surat->id)->assertForbidden();
        $this->actingAs($this->operator)->get('/surat/'.$surat->id.'/cetak')->assertForbidden();
    }

    public function test_akun_lepas_tautan_kehilangan_akses_surat(): void
    {
        $surat = $this->suratSelesai();

        $this->actingAs($this->wargaUser)->get('/surat/'.$surat->id)->assertOk();

        $this->warga->update(['user_id' => null]);

        $this->actingAs($this->wargaUser)->get('/surat/'.$surat->id)->assertForbidden();
        $this->actingAs($this->wargaUser)->get('/surat/'.$surat->id.'/cetak')->assertForbidden();
    }

    // ---- C: registrasi multi-desa ----

    public function test_registrasi_ditolak_bila_lebih_dari_satu_desa_aktif(): void
    {
        Desa::factory()->create(['aktif' => true]);

        $this->post('/register', [
            'name' => 'Pendaftar',
            'email' => 'pendaftar@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'pendaftar@example.com']);
    }

    // ---- D: privasi AI ----

    public function test_nik_berpemisah_tersamar_dan_placeholder_tidak_tertimpa(): void
    {
        config(['services.ai.key' => 'kunci-uji']);
        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => ['content' => 'Pemohon [NIK-PEMOHON] dan pihak lain [NIK-TERSAMAR-1] adalah warga desa.'],
                ]],
            ], 200),
        ]);

        $response = $this->actingAs($this->wargaUser)
            ->postJson('/asisten-ai/draf-surat', [
                'jenis' => 'domisili',
                'nama' => 'Budi Santoso',
                'nik' => '3201010101800001',
                'alamat' => 'Kp. Sukamaju',
                // NIK orang lain berpemisah spasi + nomor telepon biasa.
                'keperluan' => 'Mengurus berkas 3201 0101 0190 0002, hubungi 081234567890',
            ]);

        $response->assertOk();
        $teks = $response->json('data.teks');
        // NIK pemohon dipulihkan, placeholder tersamar tetap tersamar.
        $this->assertStringContainsString('3201010101800001', $teks);
        $this->assertStringContainsString('[NIK-TERSAMAR-1]', $teks);

        Http::assertSent(function (ClientRequest $request) {
            $body = json_encode($request->data());

            return ! str_contains($body, '3201 0101 0190 0002')
                && ! str_contains($body, '3201010101800001')
                && str_contains($body, '[NIK-TERSAMAR-1]')
                // Nomor telepon 12 digit tidak ikut tersamar.
                && str_contains($body, '081234567890')
                && str_contains($body, '<data_warga>')
                && ($request->data()['max_tokens'] ?? null) === 600;
        });
    }

    // ---- E: snapshot arsip + kunci status akhir ----

    public function test_cetakan_memakai_snapshot_walau_data_berubah(): void
    {
        $surat = $this->suratSelesai();
        $this->assertNotEmpty($surat->snapshot);

        $this->desa->update(['nama_kepala_desa' => 'Kepala Desa Baru']);
        $this->warga->update(['nama' => 'Nama Berubah', 'alamat' => 'Alamat Baru']);

        $response = $this->actingAs($this->operator)->get('/surat/'.$surat->id.'/cetak');
        $response->assertOk();
        $response->assertSee('H. Dedi Supriadi');
        $response->assertSee('Budi Santoso');
        $response->assertDontSee('Kepala Desa Baru');
        $response->assertDontSee('Nama Berubah');
    }

    public function test_surat_selesai_tidak_bisa_dimutasi_lagi(): void
    {
        $surat = $this->suratSelesai();

        $this->actingAs($this->operator)
            ->patch('/surat/'.$surat->id.'/status', [
                'status' => 'selesai',
                'catatan_operator' => 'Catatan susulan',
            ])
            ->assertSessionHasErrors('status');

        $this->assertNotSame('Catatan susulan', $surat->refresh()->catatan_operator);
    }

    // ---- F: token Sanctum ----

    public function test_ganti_sandi_mencabut_semua_token(): void
    {
        $this->wargaUser->createToken('perangkat');
        $this->assertSame(1, $this->wargaUser->tokens()->count());

        $this->actingAs($this->wargaUser)->put('/password', [
            'current_password' => 'password',
            'password' => 'sandi-baru-123',
            'password_confirmation' => 'sandi-baru-123',
        ])->assertRedirect();

        $this->assertSame(0, $this->wargaUser->tokens()->count());
    }

    public function test_token_login_api_berkedaluwarsa_dan_abilities_terbatas(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => $this->wargaUser->email,
            'password' => 'password',
        ]);

        $response->assertOk();
        $token = $this->wargaUser->tokens()->firstOrFail();
        $this->assertNotNull($token->expires_at);
        $this->assertTrue($token->expires_at->isAfter(now()->addDays(89)));
        $this->assertSame(['asisten:gunakan', 'profil:baca'], $token->abilities);
    }

    // ---- A: format cetak surat resmi ----

    public function test_format_cetak_surat_resmi(): void
    {
        $surat = $this->suratSelesai();

        $response = $this->actingAs($this->wargaUser)->get('/surat/'.$surat->id.'/cetak');
        $response->assertOk();
        $html = $response->getContent();

        // Kop bertingkat + garis ganda + A4 Times 12pt spasi 1,5.
        $this->assertStringContainsString('Pemerintah Kabupaten '.$this->desa->kabupaten, $html);
        $this->assertStringContainsString('Kecamatan '.$this->desa->kecamatan, $html);
        $this->assertStringContainsString('Desa '.$this->desa->nama_desa, $html);
        $this->assertStringContainsString('border-bottom: 4px double', $html);
        $this->assertStringContainsString('@page { size: A4', $html);
        $this->assertStringContainsString('"Times New Roman"', $html);
        $this->assertStringContainsString('font-size: 12pt', $html);
        $this->assertStringContainsString('line-height: 1.5', $html);

        // Judul + nomor + pembuka baku + tabel warga.
        $this->assertStringContainsString('Surat Keterangan Domisili', $html);
        $this->assertStringContainsString('Nomor: '.$surat->nomor_surat, $html);
        $this->assertStringContainsString('Yang bertanda tangan di bawah ini:', $html);
        $this->assertStringContainsString('Dengan ini menerangkan bahwa:', $html);
        $this->assertStringContainsString('Status Perkawinan', $html);
        // Tanggal lahir format Indonesia.
        $this->assertStringContainsString('13 Desember 1990', $html);

        // Penutup baku + blok tanda tangan + NIP.
        $this->assertStringContainsString(
            'Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.',
            $html,
        );
        $this->assertStringContainsString('Kepala Desa '.$this->desa->nama_desa, $html);
        $this->assertStringContainsString('NIP. 196801011990031001', $html);
        $this->assertStringContainsString('height: 3.5cm', $html);
    }
}
