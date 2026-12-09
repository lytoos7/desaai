# DesaAI

**DesaAI** adalah aplikasi layanan desa digital untuk **satu desa per instalasi**: kependudukan, pengajuan surat online, pengaduan warga, direktori UMKM, berita desa, dan asisten AI — dalam satu aplikasi web berbasis Laravel 13 + Inertia (React).

Satu lisensi berlaku untuk satu pembeli dan satu desa/deployment. Lihat [LICENSE](LICENSE).

## Fitur

- **Halaman publik desa** — profil desa, berita/pengumuman terbaru, dan direktori UMKM yang bisa dibuka pengunjung tanpa login.
- **Kependudukan (Data Warga)** — CRUD data warga (nama, NIK, nomor KK, tanggal lahir, alamat, RT/RW, dusun, agama, status perkawinan, pekerjaan, status kependudukan). Hanya staf kantor desa yang dapat mengakses data ini.
- **Layanan Surat** — warga mengajukan surat (domisili, usaha, tidak mampu, kelahiran, kematian, pengantar KTP, pengantar KK); operator memproses status *diajukan → diproses → selesai/ditolak*; surat yang selesai mendapat nomor surat otomatis dan dapat **dicetak** (tampilan cetak resmi berkop desa, siap print / simpan PDF dari browser).
- **Pengaduan Warga** — warga mengirim pengaduan berkategori, operator menanggapi dan mengubah statusnya; warga memantau pengaduannya sendiri.
- **Direktori UMKM** — warga mendaftarkan usahanya; usaha aktif tampil di halaman publik.
- **Berita Desa** — staf menulis dan menerbitkan berita/pengumuman desa.
- **Asisten AI** — (1) *Asisten Surat*: menyusun draf badan surat dari data terstruktur; (2) *Tanya Info Layanan*: menjawab pertanyaan layanan berdasarkan konteks data desa. Provider-agnostic lewat endpoint chat-completions yang diatur `.env`; **tanpa API key, asisten berjalan dalam Mode Demo** berbasis templat lokal dan selalu dilabeli jelas sebagai demo.
- **Dashboard per peran** — statistik untuk staf (total warga, surat per status, pengaduan terbuka, akun menunggu verifikasi) dan ringkasan pribadi untuk warga.
- **Manajemen pengguna** — admin desa mengaktifkan akun pendaftar baru dan mengatur peran pengguna.

## Peran Pengguna

Sebelas peran didefinisikan di `app/Enums/UserRole.php` dan dibuat oleh `RoleSeeder`:

| Peran | Hak utama |
|---|---|
| `super_admin` | Semua hak, termasuk pengaturan tertinggi |
| `admin_desa` | Mengelola pengguna, profil desa, dan seluruh layanan |
| `kepala_desa` | Staf desa + mengubah profil desa |
| `sekretaris` | Staf desa (data warga, surat, pengaduan, berita, UMKM) |
| `operator` | Staf desa (data warga, surat, pengaduan, berita, UMKM) |
| `rt`, `rw` | Peran komunitas (label peran; hak layanan sama seperti warga aktif) |
| `petani`, `nelayan`, `umkm` | Peran mata pencaharian (label peran; hak layanan warga + mengelola UMKM miliknya) |
| `warga` | Mengajukan surat, mengirim pengaduan, mendaftarkan UMKM |

Hak "staf desa" (mengelola data warga, memproses surat, menanggapi pengaduan, mengelola berita) berlaku untuk `super_admin`, `admin_desa`, `kepala_desa`, `sekretaris`, dan `operator`, ditegakkan lewat Policy Laravel dan middleware role Spatie Permission.

## Alur Akun Warga

1. Warga mendaftar lewat halaman **Daftar** — akun otomatis berperan `warga` pada desa yang terpasang dan berstatus **tidak aktif**.
2. Operator/admin membuka menu **Pengguna**, memeriksa pendaftar, lalu mengaktifkan akunnya.
3. Akun yang belum aktif hanya dapat membuka halaman "Menunggu Verifikasi" (ditegakkan middleware `akun.aktif`).
4. Agar warga dapat mengajukan surat atas namanya, operator menghubungkan akun warga dengan data kependudukannya (kolom `user_id` pada data warga) melalui pengelolaan data desa.

## Persyaratan

- PHP 8.3+ dengan ekstensi umum Laravel (mbstring, xml, curl, sqlite/mysql)
- Composer 2
- Node.js 20+ dan npm (untuk membangun aset frontend)
- Database SQLite (bawaan) atau MySQL/MariaDB

## Instalasi

```bash
git clone https://github.com/lytoos7/desaai.git
cd desaai
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Seeder membuat satu desa contoh (fiktif) beserta data contoh. Setelah login sebagai admin, ganti data desa lewat menu **Profil Desa** dan hapus/ganti akun demo sebelum dipakai sungguhan.

### Akun Demo (hasil seeder)

Semua akun demo memakai kata sandi **`password`** — wajib diganti/dihapus di produksi.

| Email | Peran |
|---|---|
| `admin@desaai.id` | Super Admin |
| `operator@desaai.id` | Operator Desa |
| `kades@desaai.id` | Kepala Desa |
| `warga@desaai.id` | Warga (terhubung ke data warga contoh "Budi Santoso") |

Data warga, UMKM, dan berita hasil seeder adalah **data fiktif untuk demonstrasi**, bukan data orang sungguhan.

## Konfigurasi

### Asisten AI (`.env`)

```dotenv
AI_API_URL=https://openrouter.ai/api/v1/chat/completions
AI_API_KEY=
AI_MODEL=openai/gpt-4o-mini
AI_TIMEOUT=20
```

- Endpoint harus kompatibel format *chat completions* OpenAI (mis. OpenRouter, atau endpoint kompatibel Gemini).
- Kosongkan `AI_API_KEY` untuk **Mode Demo**: jawaban dibuat dari templat lokal dan selalu dilabeli "Mode Demo".
- Bila provider gagal dihubungi/timeout, asisten otomatis jatuh ke templat lokal yang sama.
- Pemanggilan AI dibatasi 10 permintaan per menit per pengguna.

### Produksi

Ikuti panduan di `.env.example` (bagian "Panduan Produksi"): `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` sesuai domain, mailer SMTP, lalu `php artisan config:cache && php artisan route:cache`. Gunakan MySQL/MariaDB untuk beban sungguhan.

### API (Sanctum)

Endpoint JSON tersedia untuk integrasi, diamankan token Sanctum:

- `GET /api/user` — profil aman pengguna pemilik token.
- `POST /api/asisten/draf-surat` — draf surat (respons `ApiResponse`).
- `POST /api/asisten/tanya` — tanya info layanan.

## Pengujian

```bash
php artisan test
```

Cakupan tes fitur: registrasi & role default warga, penahanan akun nonaktif, RBAC (warga tidak dapat mengakses data kependudukan/surat orang lain/halaman admin), alur surat sampai cetak, pengaduan & tanggapan, halaman publik (draf berita dan UMKM nonaktif tidak tampil), serta Mode Demo asisten AI.

## Batasan Jujur

- Satu instalasi melayani **satu desa**. Seluruh data domain membawa `desa_id` sebagai fondasi, tetapi fitur multi-desa/tenant belum diaktifkan.
- Pencetakan surat menggunakan dialog print browser (Simpan sebagai PDF); belum ada generator PDF server-side.
- Peran `rt`, `rw`, `petani`, `nelayan`, `umkm` saat ini adalah label peran dengan hak setara warga aktif (kecuali pengelolaan UMKM milik sendiri); belum ada hak khusus per peran tersebut.
- Asisten AI bergantung pada provider eksternal bila `AI_API_KEY` diisi; kualitas jawaban mengikuti model yang dipilih pembeli.

## Lisensi

DesaAI dilisensikan dengan **DesaAI Commercial License** (lisensi komersial Lytoos per-pembeli) — lihat berkas [LICENSE](LICENSE). Komponen pihak ketiga (Laravel dan paket pendampingnya) tetap tunduk pada lisensi sumber terbukanya masing-masing.
