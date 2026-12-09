<?php

namespace App\Services;

use App\Enums\JenisSurat;
use App\Models\Desa;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Asisten AI DesaAI.
 *
 * Provider-agnostic: berbicara ke endpoint chat-completions yang kompatibel
 * OpenAI (OpenRouter, Gemini via endpoint kompatibel, dsb.) yang diatur
 * lewat .env (AI_API_URL, AI_API_KEY, AI_MODEL).
 *
 * Tanpa AI_API_KEY, layanan berjalan dalam MODE DEMO: jawaban dibuat dari
 * templat lokal dan selalu dilabeli jelas sebagai demo. Bila provider
 * gagal/timeout, layanan jatuh kembali ke templat lokal yang sama.
 */
class AsistenAiService
{
    public function modeDemo(): bool
    {
        return empty(config('services.ai.key'));
    }

    /**
     * Susun draf badan surat keterangan dari data terstruktur.
     *
     * @param  array{nama: string, nik?: ?string, alamat?: ?string, jenis: string, keperluan: string}  $data
     * @return array{teks: string, demo: bool}
     */
    public function drafSurat(array $data, ?Desa $desa = null): array
    {
        $jenis = JenisSurat::tryFrom($data['jenis']) ?? JenisSurat::DOMISILI;

        if (! $this->modeDemo()) {
            $prompt = sprintf(
                "Susun badan surat resmi berbahasa Indonesia untuk %s dari Pemerintah Desa %s. ".
                'Data warga: nama %s, NIK %s, alamat %s. Keperluan: %s. '.
                'Tulis hanya badan surat (3-4 kalimat pernyataan resmi bahwa data tersebut benar adanya), tanpa kop dan tanpa tanda tangan.',
                $jenis->label(),
                $desa?->nama_desa ?? 'setempat',
                $data['nama'],
                $data['nik'] ?? '-',
                $data['alamat'] ?? '-',
                $data['keperluan'],
            );

            $jawaban = $this->chat([
                ['role' => 'system', 'content' => 'Kamu adalah asisten administrasi kantor desa di Indonesia. Tulis surat resmi yang sopan, ringkas, dan faktual. Jangan mengarang data di luar yang diberikan.'],
                ['role' => 'user', 'content' => $prompt],
            ]);

            if ($jawaban !== null) {
                return ['teks' => $jawaban, 'demo' => false];
            }
        }

        return ['teks' => $this->templatSurat($data, $jenis, $desa), 'demo' => true];
    }

    /**
     * Jawab pertanyaan warga tentang layanan desa berdasarkan konteks data
     * desa (jenis surat, profil desa, jumlah UMKM/berita) — bukan pengetahuan
     * bebas.
     *
     * @return array{teks: string, demo: bool}
     */
    public function jawabInfo(string $pertanyaan, ?Desa $desa = null): array
    {
        if (! $this->modeDemo()) {
            $konteks = $this->konteksDesa($desa);

            $jawaban = $this->chat([
                ['role' => 'system', 'content' => 'Kamu adalah asisten informasi layanan desa. Jawab hanya berdasarkan konteks berikut, dalam Bahasa Indonesia yang ramah dan ringkas. Bila informasi tidak ada di konteks, katakan warga dapat menghubungi kantor desa. Konteks: '.$konteks],
                ['role' => 'user', 'content' => $pertanyaan],
            ]);

            if ($jawaban !== null) {
                return ['teks' => $jawaban, 'demo' => false];
            }
        }

        return ['teks' => $this->jawabanTemplat($pertanyaan, $desa), 'demo' => true];
    }

    private function konteksDesa(?Desa $desa): string
    {
        $daftarSurat = collect(JenisSurat::cases())
            ->map(fn (JenisSurat $jenis) => $jenis->label())
            ->implode(', ');

        if (! $desa) {
            return 'Layanan surat yang tersedia: '.$daftarSurat.'.';
        }

        return sprintf(
            'Desa %s, Kecamatan %s, Kabupaten %s. Kepala Desa: %s. Kontak: %s / %s. Layanan surat yang tersedia: %s. Warga mengajukan surat dan pengaduan setelah login; pengajuan diproses operator desa.',
            $desa->nama_desa,
            $desa->kecamatan,
            $desa->kabupaten,
            $desa->nama_kepala_desa ?? '-',
            $desa->telepon ?? '-',
            $desa->email ?? '-',
            $daftarSurat,
        );
    }

    private function templatSurat(array $data, JenisSurat $jenis, ?Desa $desa): string
    {
        $namaDesa = $desa?->nama_desa ?? 'setempat';

        return sprintf(
            "Yang bertanda tangan di bawah ini, Kepala Desa %s, menerangkan dengan sebenarnya bahwa:\n\n".
            "Nama: %s\nNIK: %s\nAlamat: %s\n\n".
            'adalah benar warga Desa %s. Surat keterangan %s ini dibuat untuk keperluan: %s. '.
            'Demikian surat keterangan ini dibuat dengan sebenarnya agar dapat dipergunakan sebagaimana mestinya.'.
            "\n\n[Mode Demo — draf dibuat dari templat lokal DesaAI karena AI_API_KEY belum diatur.]",
            $namaDesa,
            $data['nama'],
            $data['nik'] ?? '-',
            $data['alamat'] ?? '-',
            $namaDesa,
            $jenis->label(),
            $data['keperluan'],
        );
    }

    private function jawabanTemplat(string $pertanyaan, ?Desa $desa): string
    {
        $tanya = mb_strtolower($pertanyaan);
        $namaDesa = $desa?->nama_desa ?? 'kami';

        $jawab = match (true) {
            str_contains($tanya, 'surat'), str_contains($tanya, 'domisili'), str_contains($tanya, 'ktp'), str_contains($tanya, 'kk') => 'Untuk mengajukan surat, silakan login lalu buka menu Layanan Surat dan pilih jenis surat (domisili, usaha, tidak mampu, kelahiran, kematian, pengantar KTP/KK). Operator desa akan memproses pengajuan dan surat yang selesai dapat dicetak dari halaman detail pengajuan.',
            str_contains($tanya, 'pengaduan'), str_contains($tanya, 'lapor'), str_contains($tanya, 'aduan') => 'Pengaduan dapat dikirim lewat menu Pengaduan setelah login. Sampaikan judul, kategori, dan isi laporan; operator desa akan menanggapi dan statusnya dapat dipantau di halaman yang sama.',
            str_contains($tanya, 'umkm'), str_contains($tanya, 'usaha'), str_contains($tanya, 'dagang') => 'Direktori UMKM Desa '.$namaDesa.' dapat dilihat di halaman publik UMKM situs ini. Warga yang memiliki usaha dapat mendaftarkan usahanya lewat menu UMKM setelah login.',
            str_contains($tanya, 'daftar'), str_contains($tanya, 'registrasi'), str_contains($tanya, 'akun') => 'Pendaftaran akun dilakukan lewat halaman Daftar. Akun baru berstatus menunggu verifikasi — operator desa akan mengaktifkan akun setelah memeriksa data pendaftar.',
            str_contains($tanya, 'kepala desa'), str_contains($tanya, 'kades') => 'Kepala Desa '.$namaDesa.' saat ini adalah '.($desa?->nama_kepala_desa ?? '-').'. Profil lengkap desa tersedia di halaman utama situs ini.',
            default => 'Terima kasih atas pertanyaannya. Informasi layanan Desa '.$namaDesa.' meliputi pengajuan surat, pengaduan warga, direktori UMKM, dan berita desa. Silakan buka menu layanan terkait atau hubungi kantor desa di '.($desa?->telepon ?? '-').'.',
        };

        return $jawab."\n\n[Mode Demo — jawaban dibuat dari templat lokal DesaAI karena AI_API_KEY belum diatur.]";
    }

    /**
     * Panggil provider AI. Mengembalikan null bila gagal agar pemanggil
     * dapat jatuh ke templat lokal.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    private function chat(array $messages): ?string
    {
        try {
            $response = Http::timeout((int) config('services.ai.timeout', 20))
                ->withToken((string) config('services.ai.key'))
                ->acceptJson()
                ->post((string) config('services.ai.url'), [
                    'model' => config('services.ai.model'),
                    'messages' => $messages,
                ]);

            if ($response->successful()) {
                $content = $response->json('choices.0.message.content');

                return is_string($content) && trim($content) !== '' ? trim($content) : null;
            }

            Log::warning('Provider AI mengembalikan status gagal.', ['status' => $response->status()]);
        } catch (\Throwable $e) {
            Log::warning('Provider AI tidak dapat dihubungi.', ['error' => $e->getMessage()]);
        }

        return null;
    }
}
