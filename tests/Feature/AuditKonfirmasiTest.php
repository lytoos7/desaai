<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\Desa;
use App\Models\Surat;
use App\Models\User;
use App\Models\Warga;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Tes regresi untuk temuan audit konfirmasi (Gemini Neon High):
 * penomoran surat di dalam transaksi, perlindungan arsip, penonaktifan
 * super_admin, alur surat kematian & cetak domisili, UI pengguna, dan
 * minor (middleware profil, masking regex, presedensi akunTersedia).
 */
class AuditKonfirmasiTest extends TestCase
{
    use RefreshDatabase;

    private Desa $desa;
    private User $operator;
    private User $wargaUser;
    private Warga $warga;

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
        $this->warga = Warga::factory()->create(['desa_id' => $this->desa->id, 'user_id' => $this->wargaUser->id]);
    }

    // --- Mayor 1: penomoran surat -------------------------------------

    public function test_nomor_surat_unik_per_desa_bukan_global(): void
    {
        $desaLain = Desa::factory()->create();
        $nomor = '470/001/DOMISILI/I/'.now()->year;

        Surat::factory()->selesai()->create([
            'desa_id' => $this->desa->id,
            'nomor_surat' => $nomor,
        ]);

        // Desa lain boleh memakai nomor yang sama persis.
        $suratLain = Surat::factory()->selesai()->create([
            'desa_id' => $desaLain->id,
            'nomor_surat' => $nomor,
        ]);
        $this->assertDatabaseHas('surats', ['id' => $suratLain->id, 'nomor_surat' => $nomor]);

        // Desa yang sama tidak boleh menggandakan nomor.
        $this->expectException(QueryException::class);
        Surat::factory()->selesai()->create([
            'desa_id' => $this->desa->id,
            'nomor_surat' => $nomor,
        ]);
    }

    public function test_dua_surat_selesai_berurutan_mendapat_nomor_berbeda(): void
    {
        $satu = Surat::factory()->create(['desa_id' => $this->desa->id, 'warga_id' => $this->warga->id]);
        $dua = Surat::factory()->create(['desa_id' => $this->desa->id, 'warga_id' => $this->warga->id]);

        $this->actingAs($this->operator)->patch('/surat/'.$satu->id.'/status', ['status' => 'selesai'])->assertSessionHasNoErrors();
        $this->actingAs($this->operator)->patch('/surat/'.$dua->id.'/status', ['status' => 'selesai'])->assertSessionHasNoErrors();

        $this->assertNotNull($satu->fresh()->nomor_surat);
        $this->assertNotNull($dua->fresh()->nomor_surat);
        $this->assertNotSame($satu->fresh()->nomor_surat, $dua->fresh()->nomor_surat);
    }

    // --- Mayor 2: perlindungan arsip -----------------------------------

    public function test_warga_berarsip_surat_tidak_bisa_dihapus(): void
    {
        Surat::factory()->create(['desa_id' => $this->desa->id, 'warga_id' => $this->warga->id]);

        $this->actingAs($this->operator)
            ->delete('/warga/'.$this->warga->id)
            ->assertSessionHas('error');

        $this->assertDatabaseHas('wargas', ['id' => $this->warga->id]);
        $this->assertDatabaseHas('surats', ['warga_id' => $this->warga->id]);
    }

    public function test_warga_tanpa_arsip_surat_bisa_dihapus(): void
    {
        $bebas = Warga::factory()->create(['desa_id' => $this->desa->id]);

        $this->actingAs($this->operator)
            ->delete('/warga/'.$bebas->id)
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('wargas', ['id' => $bebas->id]);
    }

    public function test_berita_tetap_tersimpan_setelah_penulis_dihapus(): void
    {
        $penulis = User::factory()->create(['desa_id' => $this->desa->id]);
        $berita = Berita::factory()->create(['desa_id' => $this->desa->id, 'user_id' => $penulis->id]);

        $penulis->delete();

        $this->assertDatabaseHas('beritas', ['id' => $berita->id, 'user_id' => null]);
    }

    // --- Mayor 3: penonaktifan super_admin ------------------------------

    public function test_super_admin_nonaktif_tertolak_di_web_dan_api(): void
    {
        $superAdmin = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => false]);
        $superAdmin->assignRole('super_admin');
        $token = $superAdmin->createToken('uji')->plainTextToken;

        $this->actingAs($superAdmin)
            ->get('/dashboard')
            ->assertRedirect(route('menunggu-verifikasi', absolute: false));

        $this->withToken($token)->getJson('/api/user')->assertForbidden();
    }

    public function test_penonaktifan_mencabut_semua_token_sanctum_target(): void
    {
        $superAdmin = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $superAdmin->assignRole('super_admin');

        $target = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $target->assignRole('warga');
        $token = $target->createToken('ponsel')->plainTextToken;
        $this->assertSame(1, $target->tokens()->count());

        $this->actingAs($superAdmin)
            ->patch('/pengguna/'.$target->id, ['aktif' => false, 'role' => 'warga'])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, $target->fresh()->tokens()->count());

        // Akhiri sesi web super admin dulu agar panggilan API di bawah
        // murni mengandalkan token (bukan sesi), lalu buktikan token
        // lama target benar-benar mati.
        $this->post('/logout');
        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
    }

    // --- Mayor 4: alur surat ---------------------------------------------

    public function test_cari_warga_menampilkan_warga_meninggal_berlabel(): void
    {
        $almarhum = Warga::factory()->create([
            'desa_id' => $this->desa->id,
            'nama' => 'Almarhumah Siti',
            'status' => Warga::STATUS_MENINGGAL,
        ]);

        $response = $this->actingAs($this->operator)
            ->getJson('/surat/cari-warga?q=Siti');

        $response->assertOk()
            ->assertJsonFragment([
                'id' => $almarhum->id,
                'status' => 'meninggal',
                'label_status' => 'Meninggal',
            ]);
    }

    public function test_cetak_domisili_memuat_keterangan(): void
    {
        $surat = Surat::factory()->selesai()->create([
            'desa_id' => $this->desa->id,
            'warga_id' => $this->warga->id,
            'user_id' => $this->wargaUser->id,
            'jenis' => 'domisili',
            'keterangan' => 'Draf keterangan khusus domisili dari asisten.',
        ]);

        $this->actingAs($this->wargaUser)
            ->get('/surat/'.$surat->id.'/cetak')
            ->assertOk()
            ->assertSee('Draf keterangan khusus domisili dari asisten.');
    }

    // --- Mayor 5: UI pengguna ---------------------------------------------

    public function test_index_pengguna_mengirim_boleh_diubah_dan_label_peran_aktual(): void
    {
        $superAdmin = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $superAdmin->assignRole('super_admin');

        $adminDesa = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => true]);
        $adminDesa->assignRole('admin_desa');

        $this->actingAs($adminDesa)
            ->get('/pengguna')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pengguna/Index')
                ->where('penggunas.data', function ($baris) use ($superAdmin) {
                    $barisSuper = collect($baris)->firstWhere('id', $superAdmin->id);

                    return $barisSuper !== null
                        && $barisSuper['boleh_diubah'] === false
                        && $barisSuper['label_peran'] === 'Super Admin';
                })
            );
    }

    // --- Minor: middleware profil, masking regex, presedensi ---------------

    public function test_akun_nonaktif_tidak_bisa_membuka_profil_dan_konfirmasi_sandi(): void
    {
        $nonaktif = User::factory()->create(['desa_id' => $this->desa->id, 'aktif' => false]);
        $nonaktif->assignRole('warga');

        $this->actingAs($nonaktif)
            ->get('/profile')
            ->assertRedirect(route('menunggu-verifikasi', absolute: false));

        $this->actingAs($nonaktif)
            ->get('/confirm-password')
            ->assertRedirect(route('menunggu-verifikasi', absolute: false));
    }

    public function test_masking_regex_menyapu_nik_di_alamat_dan_pertanyaan(): void
    {
        config(['services.ai.key' => 'kunci-uji-rahasia']);
        Http::fake([
            '*' => Http::response([
                'choices' => [['message' => ['content' => 'Jawaban asisten.']]],
            ], 200),
        ]);

        $nikLain = '3201010202850002';

        // NIK terselip di kolom alamat (bukan kolom nik) pada draf surat.
        $this->actingAs($this->wargaUser)
            ->postJson('/asisten-ai/draf-surat', [
                'jenis' => 'domisili',
                'nama' => 'Budi Santoso',
                'alamat' => 'Kp. Sukamaju, tercatat NIK '.$nikLain,
                'keperluan' => 'Persyaratan administrasi',
            ])
            ->assertOk();

        // NIK terselip di teks bebas pertanyaan info layanan.
        $this->actingAs($this->wargaUser)
            ->postJson('/asisten-ai/tanya', [
                'pertanyaan' => 'Apakah NIK '.$nikLain.' sudah terdaftar?',
            ])
            ->assertOk();

        Http::assertSentCount(2);
        // TIDAK ADA satu pun payload keluar yang memuat rangkaian
        // 16 digit (pola NIK) — masking regex bekerja di semua teks.
        foreach (Http::recorded() as [$request]) {
            $this->assertDoesNotMatchRegularExpression(
                '/\b\d{16}\b/',
                json_encode($request->data()),
                'Payload ke provider AI masih memuat rangkaian 16 digit.'
            );
        }
    }

    public function test_akun_tertaut_lintas_desa_tidak_ditawarkan_di_akun_tersedia(): void
    {
        $desaLain = Desa::factory()->create();
        $akunLuar = User::factory()->create(['desa_id' => $desaLain->id, 'aktif' => true]);
        $akunLuar->assignRole('warga');

        // Data tidak konsisten: warga desa ini tertaut ke akun desa lain.
        $warga = Warga::factory()->create(['desa_id' => $this->desa->id, 'user_id' => $akunLuar->id]);

        $this->actingAs($this->operator)
            ->get('/warga/'.$warga->id.'/edit')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Warga/Edit')
                ->where('akunTersedia', function ($daftar) use ($akunLuar) {
                    return collect($daftar)->doesntContain('id', $akunLuar->id);
                })
            );
    }
}
