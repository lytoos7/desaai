# DesaAI

**DesaAI** adalah aplikasi layanan desa digital untuk **satu desa per instalasi**: kependudukan, pengajuan surat online, pengaduan warga, direktori UMKM, berita desa, dan asisten AI — dalam satu aplikasi web berbasis Laravel 13 + Inertia (React).

Satu lisensi berlaku untuk satu pembeli dan satu desa/deployment. Lihat [LICENSE](LICENSE).

## Fitur

- **Halaman publik desa** — profil desa, berita/pengumuman terbaru, dan direktori UMKM yang bisa dibuka pengunjung tanpa login.
- **Kependudukan (Data Warga)** — CRUD data warga (nama, NIK, nomor KK, tanggal lahir, alamat, RT/RW, dusun, agama, status perkawinan, pekerjaan, status kependudukan). Hanya staf kantor desa yang dapat mengakses data ini.
- **Layanan Surat** — warga mengajukan surat (domisili, usaha, tidak mampu, kelahiran, kematian, pengantar KTP, pengantar KK); operator memproses status *diajukan → diproses → selesai/ditolak*; surat yang selesai mendapat nomor surat otomatis dan dapat **dicetak** (tampilan cetak resmi berkop desa, siap print / simpan PDF dari browser).
- **Pengaduan Warga** — warga mengirim pengaduan berkategori, operator menanggapi dan mengubah statusnya; warga memantau pengaduannya sendiri.
- **Direktori UMKM** — warga mendaftarkan usahanya; usaha baru berstatus menunggu moderasi dan tampil di halaman publik setelah diaktifkan staf desa.
- **Berita Desa** — staf menulis dan menerbitkan berita/pengumuman desa.
- **Asisten AI** — (1) *Asisten Surat*: menyusun draf isi surat dari data terstruktur; (2) *Tanya Info Layanan*: menjawab pertanyaan layanan berdasarkan konteks data desa. Provider-agnostic lewat endpoint chat-completions yang diatur `.env`; **tanpa API key, asisten berjalan dalam Mode Demo** berbasis templat lokal dan selalu dilabeli jelas sebagai demo; bila provider gagal dihubungi, asisten jatuh ke **Mode Fallback** (templat lokal) dengan label yang berbeda. **Privasi:** NIK tidak pernah dikirim mentah ke provider AI — NIK diganti placeholder `[NIK-PEMOHON]` di prompt dan diisi kembali secara lokal di server (lihat bagian Konfigurasi).
- **Dashboard per peran** — statistik untuk staf (total warga, surat per status, pengaduan terbuka, akun menunggu verifikasi) dan ringkasan pribadi untuk warga.
- **Manajemen pengguna** — admin desa mengaktifkan akun pendaftar baru dan mengatur peran pengguna; operator desa dapat mengaktifkan/menonaktifkan akun warga (tanpa mengubah peran). Akun `super_admin` hanya dapat dikelola oleh `super_admin`, dan pengelolaan akun selalu terbatas pada desa yang sama.

## Peran Pengguna

Sebelas peran didefinisikan di `app/Enums/UserRole.php` dan dibuat oleh `RoleSeeder`:

| Peran | Hak utama |
|---|---|
| `super_admin` | Semua hak, termasuk pengaturan tertinggi |
| `admin_desa` | Mengelola pengguna, profil desa, dan seluruh layanan |
| `kepala_desa` | Staf desa + mengubah profil desa |
| `sekretaris` | Staf desa (data warga, surat, pengaduan, berita, UMKM) |
| `operator` | Staf desa (data warga, surat, pengaduan, berita, UMKM) + mengaktifkan/menonaktifkan akun warga |
| `rt`, `rw` | Peran komunitas (label peran; hak layanan sama seperti warga aktif) |
| `petani`, `nelayan`, `umkm` | Peran mata pencaharian (label peran; hak layanan warga + mengelola UMKM miliknya) |
| `warga` | Mengajukan surat, mengirim pengaduan, mendaftarkan UMKM |

Hak "staf desa" (mengelola data warga, memproses surat, menanggapi pengaduan, mengelola berita) berlaku untuk `super_admin`, `admin_desa`, `kepala_desa`, `sekretaris`, dan `operator`. Penegakan hak dilakukan lewat **Policy Laravel** pada setiap aksi (termasuk pemeriksaan `desa_id` agar data tidak bocor antar-desa); alias middleware `role`/`permission` dari Spatie Permission terdaftar di `bootstrap/app.php` dan tersedia bila rute memerlukannya, sedangkan middleware `akun.aktif` menegakkan status aktif akun di rute web dan API.

## Alur Akun Warga

1. Warga mendaftar lewat halaman **Daftar** — akun otomatis berperan `warga` pada desa yang terpasang dan berstatus **tidak aktif** (menunggu verifikasi).
2. Operator/admin membuka menu **Pengguna**, memeriksa pendaftar, lalu mengaktifkan akunnya (operator hanya dapat mengaktifkan/menonaktifkan akun warga; perubahan peran hanya oleh admin).
3. Akun yang belum aktif hanya dapat membuka halaman "Menunggu Verifikasi" (ditegakkan middleware `akun.aktif`; pada API, akun nonaktif ditolak dengan respons JSON 403).
4. Agar warga dapat mengajukan surat atas namanya, operator/staf menghubungkan akun warga dengan data kependudukannya lewat kolom **Akun Pengguna Terhubung** pada formulir **Data Warga** (hubungan 1-ke-1, hanya akun dari desa yang sama). Surat yang dibuatkan staf atas nama warga tetap terlihat dan dapat dicetak oleh warga yang bersangkutan.

## Persyaratan

- PHP 8.3+ dengan ekstensi umum Laravel (mbstring, xml, curl, sqlite/mysql)
- Composer 2
- Node.js 20+ dan npm (untuk membangun aset frontend)
- Database SQLite (bawaan) atau MySQL/MariaDB

## Instalasi

DesaAI adalah produk komersial berlisensi per-pembeli (bukan repositori publik). Instalasi dilakukan dari **paket rilis** yang diterima pembeli:

```bash
# 1. Ekstrak paket rilis DesaAI ke folder aplikasi, lalu masuk ke foldernya
unzip desaai-<versi>.zip -d desaai
cd desaai

# 2. Pasang dependensi dan siapkan konfigurasi
composer install --no-dev
npm install
cp .env.example .env
php artisan key:generate

# 3. Siapkan database dan aset frontend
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
- Bila provider gagal dihubungi/timeout, asisten otomatis jatuh ke templat lokal yang sama, tetapi dilabeli **"Mode Fallback"** agar tidak tertukar dengan Mode Demo.
- **Privasi data (UU PDP):** sebelum prompt dikirim ke provider, NIK warga diganti placeholder `[NIK-PEMOHON]`; nilai NIK asli hanya diisi kembali secara lokal pada jawaban di server desa dan tidak pernah meninggalkan server dalam keadaan mentah.
- Pemanggilan AI dibatasi satu ember bersama web+API: 10 permintaan per menit dan 100 per hari per pengguna. NIK berpemisah spasi/strip/titik ikut tersamar, dan hanya NIK pemohon yang dipulihkan lokal.

### Produksi

Ikuti panduan di `.env.example` (bagian "Panduan Produksi"): `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` sesuai domain, mailer SMTP, lalu `php artisan config:cache && php artisan route:cache`. Gunakan MySQL/MariaDB untuk beban sungguhan.

### API (Sanctum)

Endpoint JSON tersedia untuk integrasi, diamankan token Sanctum:

- `POST /api/login` — tukar email + kata sandi menjadi token API (hanya akun berstatus aktif; akun nonaktif ditolak 403).
- `POST /api/logout` — cabut token yang sedang dipakai (wajib token).
- `GET /api/user` — profil aman pengguna pemilik token.
- `POST /api/asisten/draf-surat` — draf surat (respons `ApiResponse`).
- `POST /api/asisten/tanya` — tanya info layanan.

Semua rute API (selain `/api/login`) mewajibkan token Sanctum **dan** akun berstatus aktif: token milik akun yang kemudian dinonaktifkan akan ditolak dengan JSON 403 oleh middleware `akun.aktif`, dan seluruh token akun tersebut dicabut dari basis data pada saat penonaktifan. Token API **kedaluwarsa 90 hari** sejak diterbitkan (expiresAt per token + `expiration` di `config/sanctum.php`) dengan abilities terbatas (`asisten.gunakan`, `profil.baca`); mengganti/mereset kata sandi mencabut semua token lama. Setelah kedaluwarsa pengguna cukup login ulang lewat `POST /api/login`.

## Pengujian

```bash
php artisan test
```

Cakupan tes fitur: registrasi & role default warga, penahanan akun nonaktif, RBAC (warga tidak dapat mengakses data kependudukan/surat orang lain/halaman admin), penautan akun ↔ data warga, isolasi antar-desa (data warga, surat, pengaduan, UMKM, berita publik), pencegahan eskalasi peran (admin desa tidak dapat menyentuh/menetapkan `super_admin`; operator hanya mengaktifkan akun warga), alur surat sampai cetak (termasuk surat buatan staf yang terlihat oleh warga, transisi status, dan nomor surat unik berurutan), pengaduan & tanggapan, halaman publik (draf berita dan UMKM nonaktif tidak tampil), Mode Demo & Mode Fallback asisten AI termasuk penyamaran NIK pada prompt ke provider, serta penerbitan/pencabutan token API dan penolakan token akun nonaktif.

## Batasan Jujur

- Satu instansi melayani **satu desa**; skema basis data siap multi-desa (`desa_id` di seluruh data domain), tetapi tenant routing/pemilih desa belum diaktifkan. Bila basis data memuat lebih dari satu desa aktif, pendaftaran mandiri ditolak dengan pesan jelas (pendaftar tidak dimasukkan diam-diam ke desa pertama) dan situs publik menampilkan desa aktif pertama.
- Pencetakan surat menggunakan dialog print browser (Simpan sebagai PDF); belum ada generator PDF server-side.
- Peran `rt`, `rw`, `petani`, `nelayan`, `umkm` saat ini adalah label peran dengan hak setara warga aktif (kecuali pengelolaan UMKM milik sendiri); belum ada hak khusus per peran tersebut.
- Asisten AI bergantung pada provider eksternal bila `AI_API_KEY` diisi; kualitas jawaban mengikuti model yang dipilih pembeli.

## Lisensi

DesaAI dilisensikan dengan **DesaAI Commercial License** (lisensi komersial Lytoos per-pembeli) — lihat berkas [LICENSE](LICENSE). Komponen pihak ketiga (Laravel dan paket pendampingnya) tetap tunduk pada lisensi sumber terbukanya masing-masing.
