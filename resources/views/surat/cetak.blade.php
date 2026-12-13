<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @php
        // Surat selesai dirender MURNI dari snapshot arsip bila ada:
        // kolom yang saat terbit kosong (null) harus tetap kosong di
        // cetakan ulang, TIDAK boleh terisi data live kemudian hari
        // (mis. NIP kepala desa baru pada surat kepala desa lama).
        // Jalur legacy (surat lama tanpa snapshot) memakai data live.
        $snap = is_array($surat->snapshot) ? $surat->snapshot : null;
        if ($snap !== null) {
            $desa = $snap['desa'] ?? [];
            $warga = $snap['warga'] ?? [];
            $namaDesa = $desa['nama_desa'] ?? null;
            $kecamatan = $desa['kecamatan'] ?? null;
            $kabupaten = $desa['kabupaten'] ?? null;
            $provinsi = $desa['provinsi'] ?? null;
            $kodePos = $desa['kode_pos'] ?? null;
            $alamatKantor = $desa['alamat'] ?? null;
            $telepon = $desa['telepon'] ?? null;
            $email = $desa['email'] ?? null;
            $website = $desa['website'] ?? null;
            $logo = $desa['logo'] ?? null;
            $namaKades = $desa['nama_kepala_desa'] ?? null;
            $nipKades = $desa['nip_kepala_desa'] ?? null;

            $namaWarga = $warga['nama'] ?? null;
            $nikWarga = $warga['nik'] ?? null;
            $kkWarga = $warga['nomor_kk'] ?? null;
            $tempatLahir = $warga['tempat_lahir'] ?? null;
            $tanggalLahir = $warga['tanggal_lahir'] ?? null;
            $jenisKelaminMentah = $warga['jenis_kelamin'] ?? null;
            $agama = $warga['agama'] ?? null;
            $statusKawin = $warga['status_perkawinan'] ?? null;
            $pekerjaan = $warga['pekerjaan'] ?? null;
            $alamatWarga = $warga['alamat'] ?? null;
            $rt = $warga['rt'] ?? null;
            $rw = $warga['rw'] ?? null;
            $dusun = $warga['dusun'] ?? null;

            $keperluan = $snap['keperluan'] ?? null;
            $keterangan = $snap['keterangan'] ?? null;
            $nomorSurat = $snap['nomor_surat'] ?? null;
            $tanggalSurat = $snap['tanggal_selesai'] ?? now();
        } else {
            $namaDesa = $surat->desa->nama_desa;
            $kecamatan = $surat->desa->kecamatan;
            $kabupaten = $surat->desa->kabupaten;
            $provinsi = $surat->desa->provinsi;
            $kodePos = $surat->desa->kode_pos;
            $alamatKantor = $surat->desa->alamat;
            $telepon = $surat->desa->telepon;
            $email = $surat->desa->email;
            $website = $surat->desa->website;
            $logo = $surat->desa->logo;
            $namaKades = $surat->desa->nama_kepala_desa;
            $nipKades = $surat->desa->nip_kepala_desa;

            $namaWarga = $surat->warga->nama;
            $nikWarga = $surat->warga->nik;
            $kkWarga = $surat->warga->nomor_kk;
            $tempatLahir = $surat->warga->tempat_lahir;
            $tanggalLahir = $surat->warga->tanggal_lahir;
            $jenisKelaminMentah = $surat->warga->jenis_kelamin;
            $agama = $surat->warga->agama;
            $statusKawin = $surat->warga->status_perkawinan;
            $pekerjaan = $surat->warga->pekerjaan;
            $alamatWarga = $surat->warga->alamat;
            $rt = $surat->warga->rt;
            $rw = $surat->warga->rw;
            $dusun = $surat->warga->dusun;

            $keperluan = $surat->keperluan;
            $keterangan = $surat->keterangan;
            $nomorSurat = $surat->nomor_surat;
            $tanggalSurat = $surat->tanggal_selesai ?? now();
        }
        $jenisKelamin = $jenisKelaminMentah === 'perempuan'
            ? 'Perempuan'
            : ($jenisKelaminMentah ? 'Laki-laki' : '-');

        $alamatLengkapWarga = collect([
            $alamatWarga,
            $rt ? 'RT '.$rt : null,
            $rw ? 'RW '.$rw : null,
            $dusun ? 'Dusun '.$dusun : null,
            'Desa '.$namaDesa,
            'Kecamatan '.$kecamatan,
            'Kabupaten '.$kabupaten,
        ])->filter()->implode(', ');
    @endphp
    <title>{{ $surat->jenis->label() }} — {{ $namaWarga }}</title>
    <style>
        /* Format baku surat keterangan desa: kertas A4, Times New
           Roman 12pt, spasi 1,5. Tampilan layar dan hasil cetak sama. */
        @page { size: A4; margin: 2cm 2.5cm; }
        * { box-sizing: border-box; }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 12pt;
            line-height: 1.5;
            color: #000;
            margin: 0 auto;
            max-width: 21cm;
            padding: 2cm 2.5cm;
        }
        .cetak-btn { text-align: center; margin-bottom: 24px; font-family: sans-serif; }
        .cetak-btn button {
            font-size: 14px; padding: 8px 20px; cursor: pointer;
            border: 1px solid #065f46; border-radius: 6px;
            background: #059669; color: #fff;
        }
        @media print {
            .cetak-btn { display: none; }
            body { padding: 0; max-width: none; }
        }

        /* Kop surat: logo kiri, teks tengah bertingkat, garis ganda. */
        .kop {
            position: relative;
            text-align: center;
            border-bottom: 4px double #000;
            padding-bottom: 8px;
            min-height: 92px;
        }
        /* Ruang simetris agar teks kop panjang tidak menabrak logo. */
        .kop.dengan-logo { padding-left: 96px; padding-right: 96px; }
        .kop .logo {
            position: absolute; left: 0; top: 0;
            max-height: 88px; max-width: 88px;
        }
        .kop .baris { margin: 0; text-transform: uppercase; font-weight: bold; line-height: 1.25; }
        .kop .kabupaten { font-size: 14pt; }
        .kop .kecamatan { font-size: 14pt; }
        .kop .desa { font-size: 18pt; }
        .kop .alamat { margin: 2px 0 0; font-size: 10pt; line-height: 1.35; }
        .kop .kontak { margin: 0; font-size: 10pt; line-height: 1.35; }

        .judul { text-align: center; margin-top: 28px; }
        .judul h3 {
            margin: 0; font-size: 13pt; font-weight: bold;
            text-decoration: underline; text-transform: uppercase;
        }
        .judul p { margin: 2px 0 0; }

        .isi { margin-top: 20px; text-align: justify; }
        .isi p { margin: 0 0 12px; }
        table.data { border-collapse: collapse; margin: 4px 0 14px 36px; }
        table.data td { padding: 1px 6px; vertical-align: top; }
        table.data td.label { width: 190px; }
        table.data td.titik { width: 14px; }
        .nama-warga { font-weight: bold; text-transform: uppercase; }

        /* Blok tanda tangan kanan dengan ruang stempel/tanda tangan. */
        .ttd { margin-top: 36px; width: 320px; margin-left: auto; text-align: left; }
        .ttd p { margin: 0; }
        .ttd .ruang { height: 3.5cm; }
        .ttd .nama {
            font-weight: bold; text-decoration: underline; text-transform: uppercase;
        }
    </style>
</head>
<body>


    <div class="cetak-btn">
        <button onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="kop{{ $logo ? ' dengan-logo' : '' }}">
        @if($logo)
            <img class="logo" src="{{ $logo }}" alt="Logo Desa {{ $namaDesa }}">
        @endif
        <p class="baris kabupaten">Pemerintah Kabupaten {{ $kabupaten }}</p>
        <p class="baris kecamatan">Kecamatan {{ $kecamatan }}</p>
        <p class="baris desa">Desa {{ $namaDesa }}</p>
        <p class="alamat">
            {{ $alamatKantor ? $alamatKantor.', ' : '' }}Desa {{ $namaDesa }}, Kecamatan {{ $kecamatan }},
            Kabupaten {{ $kabupaten }}{{ $provinsi ? ', Provinsi '.$provinsi : '' }}{{ $kodePos ? ' '.$kodePos : '' }}
        </p>
        @if($telepon || $email || $website)
            <p class="kontak">
                @if($telepon)Telepon: {{ $telepon }}@endif
                @if($email){{ $telepon ? ' | ' : '' }}Email: {{ $email }}@endif
                @if($website){{ ($telepon || $email) ? ' | ' : '' }}Website: {{ $website }}@endif
            </p>
        @endif
    </div>

    <div class="judul">
        <h3>{{ $surat->jenis->label() }}</h3>
        <p>Nomor: {{ $nomorSurat }}</p>
    </div>

    <div class="isi">
        <p>Yang bertanda tangan di bawah ini:</p>

        <table class="data">
            <tr><td class="label">Nama</td><td class="titik">:</td><td>{{ $namaKades ?: '-' }}</td></tr>
            <tr><td class="label">Jabatan</td><td class="titik">:</td><td>Kepala Desa {{ $namaDesa }}</td></tr>
            <tr><td class="label">Alamat</td><td class="titik">:</td><td>Kantor Desa {{ $namaDesa }}{{ $alamatKantor ? ', '.$alamatKantor : '' }}, Kecamatan {{ $kecamatan }}, Kabupaten {{ $kabupaten }}</td></tr>
        </table>

        <p>Dengan ini menerangkan bahwa:</p>

        <table class="data">
            <tr><td class="label">Nama</td><td class="titik">:</td><td class="nama-warga">{{ $namaWarga }}</td></tr>
            <tr><td class="label">NIK</td><td class="titik">:</td><td>{{ $nikWarga ?: '-' }}</td></tr>
            <tr><td class="label">Tempat/Tanggal Lahir</td><td class="titik">:</td><td>{{ $tempatLahir ?: '-' }}{{ $tanggalLahir ? ', '.\App\Helpers\TanggalIndonesia::format($tanggalLahir) : '' }}</td></tr>
            <tr><td class="label">Jenis Kelamin</td><td class="titik">:</td><td>{{ $jenisKelamin }}</td></tr>
            <tr><td class="label">Agama</td><td class="titik">:</td><td>{{ $agama ?: '-' }}</td></tr>
            <tr><td class="label">Status Perkawinan</td><td class="titik">:</td><td>{{ $statusKawin ?: '-' }}</td></tr>
            <tr><td class="label">Pekerjaan</td><td class="titik">:</td><td>{{ $pekerjaan ?: '-' }}</td></tr>
            <tr><td class="label">Alamat</td><td class="titik">:</td><td>{{ $alamatLengkapWarga }}</td></tr>
        </table>

        {{-- Isi surat disesuaikan dengan jenisnya masing-masing. --}}
        @switch($surat->jenis)
            @case(\App\Enums\JenisSurat::DOMISILI)
                <p>Adalah benar warga Desa {{ $namaDesa }} dan yang bersangkutan benar-benar berdomisili/bertempat tinggal di alamat tersebut di atas sampai dengan surat keterangan ini diterbitkan. Surat keterangan domisili ini dibuat untuk keperluan: {{ $keperluan }}.@if($keterangan) {{ $keterangan }}@endif</p>
                @break

            @case(\App\Enums\JenisSurat::USAHA)
                <p>Adalah benar warga Desa {{ $namaDesa }} dan yang bersangkutan benar-benar memiliki dan menjalankan usaha di wilayah Desa {{ $namaDesa }}. Keterangan usaha: {{ $keterangan ?: $keperluan }}. Surat keterangan usaha ini dibuat untuk keperluan: {{ $keperluan }}.</p>
                @break

            @case(\App\Enums\JenisSurat::TIDAK_MAMPU)
                <p>Adalah benar warga Desa {{ $namaDesa }} dan berdasarkan data kependudukan serta pengamatan Pemerintah Desa, yang bersangkutan termasuk keluarga kurang mampu/prasejahtera di Desa {{ $namaDesa }}. Surat keterangan tidak mampu ini dibuat untuk keperluan: {{ $keperluan }}.@if($keterangan) {{ $keterangan }}@endif</p>
                @break

            @case(\App\Enums\JenisSurat::KELAHIRAN)
                <p>Adalah benar warga Desa {{ $namaDesa }} yang lahir di {{ $tempatLahir ?: '-' }} pada tanggal {{ $tanggalLahir ? \App\Helpers\TanggalIndonesia::format($tanggalLahir) : '-' }}@if($kkWarga), tercatat dalam Kartu Keluarga Nomor {{ $kkWarga }}@endif. Surat keterangan kelahiran ini dibuat untuk keperluan: {{ $keperluan }}.@if($keterangan) {{ $keterangan }}@endif</p>
                @break

            @case(\App\Enums\JenisSurat::KEMATIAN)
                <p>Adalah benar warga Desa {{ $namaDesa }} dan yang bersangkutan telah meninggal dunia.@if($keterangan) {{ $keterangan }}@endif Surat keterangan kematian ini dibuat untuk keperluan: {{ $keperluan }}.</p>
                @break

            @case(\App\Enums\JenisSurat::PENGANTAR_KTP)
                <p>Adalah benar warga Desa {{ $namaDesa }}. Surat ini diterbitkan sebagai pengantar bagi yang bersangkutan untuk mengurus pembuatan/perekaman Kartu Tanda Penduduk (KTP) pada instansi yang berwenang. Keperluan: {{ $keperluan }}.@if($keterangan) {{ $keterangan }}@endif</p>
                @break

            @case(\App\Enums\JenisSurat::PENGANTAR_KK)
                <p>Adalah benar warga Desa {{ $namaDesa }}@if($kkWarga) dan tercatat dalam Kartu Keluarga Nomor {{ $kkWarga }}@endif. Surat ini diterbitkan sebagai pengantar bagi yang bersangkutan untuk mengurus Kartu Keluarga (KK) pada instansi yang berwenang. Keperluan: {{ $keperluan }}.@if($keterangan) {{ $keterangan }}@endif</p>
                @break

            @default
                <p>Adalah benar warga Desa {{ $namaDesa }}. Surat keterangan ini dibuat untuk keperluan: {{ $keperluan }}.@if($keterangan) {{ $keterangan }}@endif</p>
        @endswitch

        <p>Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.</p>
    </div>

    <div class="ttd">
        <p>{{ $namaDesa }}, {{ \App\Helpers\TanggalIndonesia::format($tanggalSurat) }}</p>
        <p>Kepala Desa {{ $namaDesa }}</p>
        <div class="ruang"></div>
        <p class="nama">{{ $namaKades ?: '(............................)' }}</p>
        @if($nipKades)
            <p>NIP. {{ $nipKades }}</p>
        @endif
    </div>
</body>
</html>
