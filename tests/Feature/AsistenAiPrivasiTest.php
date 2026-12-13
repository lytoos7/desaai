<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\User;
use App\Models\Warga;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AsistenAiPrivasiTest extends TestCase
{
    use RefreshDatabase;

    private const NIK = '3201010101800001';

    private User $wargaUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['services.ai.key' => 'kunci-uji-rahasia']);

        $desa = Desa::factory()->create();
        $this->wargaUser = User::factory()->create(['desa_id' => $desa->id, 'aktif' => true]);
        $this->wargaUser->assignRole('warga');
        Warga::factory()->create([
            'desa_id' => $desa->id,
            'user_id' => $this->wargaUser->id,
            'nik' => self::NIK,
        ]);
    }

    public function test_nik_disamarkan_di_prompt_dan_diisi_kembali_di_jawaban(): void
    {
        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => ['content' => 'Yang bersangkutan dengan NIK [NIK-PEMOHON] adalah benar warga desa kami.'],
                ]],
            ], 200),
        ]);

        $response = $this->actingAs($this->wargaUser)
            ->postJson('/asisten-ai/draf-surat', [
                'jenis' => 'domisili',
                'nama' => 'Budi Santoso',
                'nik' => self::NIK,
                'alamat' => 'Kp. Sukamaju',
                'keperluan' => 'Persyaratan melamar pekerjaan',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.demo', false)
            ->assertJsonPath('data.fallback', false);

        // Jawaban akhir memuat NIK asli (diisi kembali secara lokal)…
        $this->assertStringContainsString(self::NIK, $response->json('data.teks'));

        // …tetapi permintaan yang dikirim ke provider TIDAK memuat NIK asli.
        Http::assertSent(function (ClientRequest $request) {
            $body = json_encode($request->data());

            return ! str_contains($body, self::NIK)
                && str_contains($body, '[NIK-PEMOHON]');
        });
    }

    public function test_provider_gagal_menghasilkan_mode_fallback_bukan_mode_demo(): void
    {
        Http::fake(['*' => Http::response('Server sibuk', 500)]);

        $response = $this->actingAs($this->wargaUser)
            ->postJson('/asisten-ai/tanya', ['pertanyaan' => 'Bagaimana cara mengajukan surat?']);

        $response->assertOk()
            ->assertJsonPath('data.demo', false)
            ->assertJsonPath('data.fallback', true);

        $teks = $response->json('data.teks');
        $this->assertStringContainsString('Mode Fallback', $teks);
        $this->assertStringNotContainsString('AI_API_KEY belum diatur', $teks);
    }
}
