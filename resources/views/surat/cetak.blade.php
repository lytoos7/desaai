<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @php
        // Surat selesai dirender dari snapshot arsip bila ada, agar
        // perubahan data sesudahnya tidak mengubah surat resmi.
        // Surat lama tanpa snapshot memakai data live (fallback).
        $snap = $surat->snapshot;
        $desa = $snap['desa'] ?? null;
        $warga = $snap['warga'] ?? null;
        $namaDesa = $desa['nama_desa'] ?? $surat->desa->nama_desa;
        $kecamatan = $desa['kecamatan'] ?? $surat->desa->kecamatan;
        $kabupaten = $desa['kabupaten'] ?? $surat->desa->kabupaten;
        $provinsi = $desa['provinsi'] ?? $surat->desa->provinsi;
        $kodePos = $desa['kode_pos'] ?? $surat->desa->kode_pos;
        $alamatKantor = $desa['alamat'] ?? $surat->desa->alamat;
        $telepon = $desa['telepon'] ?? $surat->desa->telepon;
        $email = $desa['email'] ?? $surat->desa->email;
        $website = $desa['website'] ?? $surat->desa->website;
        $logo = $desa['logo'] ?? $surat->desa->logo;
        $namaKades = $desa['nama_kepala_desa'] ?? $surat->desa->nama_kepala_desa;
        $nipKades = $desa['nip_kepala_desa'] ?? $surat->desa->nip_kepala_desa;

        $namaWarga = $warga['nama'] ?? $surat->warga->nama;
        $nikWarga = $warga['nik'] ?? $surat->warga->nik;
        $kkWarga = $warga['nomor_kk'] ?? $surat->warga->nomor_kk;
        $tempatLahir = $warga['tempat_lahir'] ?? $surat->warga->tempat_lahir;
        $tanggalLahir = $warga['tanggal_lahir'] ?? $surat->warga->tanggal_lahir;
        $jenisKelamin = ($warga['jenis_kelamin'] ?? $surat->warga->jenis_kelamin) === 'perempuan' ? 'Perempuan' : 'Laki-laki';
        $agama = $warga['agama'] ?? $surat->warga->agama;
        $statusKawin = $warga['status_perkawinan'] ?? $surat->warga->status_perkawinan;
        $pekerjaan = $warga['pekerjaan'] ?? $surat->warga->pekerjaan;
        $alamatWarga = $warga['alamat'] ?? $surat->warga->alamat;
        $rt = $warga['rt'] ?? $surat->warga->rt;
        $rw = $warga['rw'] ?? $surat->warga->rw;
        $dusun = $warga['dusun'] ?? $surat->warga->dusun;

        $keperluan = $snap['keperluan'] ?? $surat->keperluan;
        $keterangan = $snap['keterangan'] ?? $surat->keterangan;
        $nomorSurat = $snap['nomor_surat'] ?? $surat->nomor_surat;
        $tanggalSurat = $snap['tanggal_selesai'] ?? $surat->tanggal_selesai ?? now();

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

    <div class="kop">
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
