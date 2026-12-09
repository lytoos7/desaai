<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $surat->jenis->label() }} — {{ $surat->warga->nama }}</title>
    <style>
        body { font-family: "Times New Roman", serif; margin: 40px 56px; color: #000; }
        .kop { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; }
        .kop h1 { font-size: 18px; margin: 0; text-transform: uppercase; }
        .kop h2 { font-size: 16px; margin: 2px 0; text-transform: uppercase; }
        .kop p { margin: 2px 0; font-size: 12px; }
        .judul { text-align: center; margin-top: 24px; }
        .judul h3 { margin: 0; text-decoration: underline; text-transform: uppercase; font-size: 15px; }
        .judul p { margin: 4px 0; }
        .isi { margin-top: 20px; line-height: 1.6; text-align: justify; }
        table.data { margin: 12px 0 12px 24px; }
        table.data td { padding: 2px 8px; vertical-align: top; }
        .ttd { margin-top: 48px; width: 260px; margin-left: auto; text-align: center; }
        .ttd .nama { margin-top: 72px; font-weight: bold; text-decoration: underline; }
        .cetak-btn { text-align: center; margin-bottom: 24px; }
        @media print { .cetak-btn { display: none; } body { margin: 16px 24px; } }
    </style>
</head>
<body>
    <div class="cetak-btn">
        <button onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="kop">
        <h2>Pemerintah Kabupaten {{ $surat->desa->kabupaten }}</h2>
        <h2>Kecamatan {{ $surat->desa->kecamatan }}</h2>
        <h1>Pemerintah Desa {{ $surat->desa->nama_desa }}</h1>
        <p>{{ $surat->desa->alamatLengkap() }}@if($surat->desa->telepon) — Telp. {{ $surat->desa->telepon }}@endif @if($surat->desa->email) — {{ $surat->desa->email }}@endif</p>
    </div>

    <div class="judul">
        <h3>{{ $surat->jenis->label() }}</h3>
        <p>Nomor: {{ $surat->nomor_surat }}</p>
    </div>

    <div class="isi">
        <p>Yang bertanda tangan di bawah ini, Kepala Desa {{ $surat->desa->nama_desa }}, Kecamatan {{ $surat->desa->kecamatan }}, Kabupaten {{ $surat->desa->kabupaten }}, menerangkan dengan sebenarnya bahwa:</p>

        <table class="data">
            <tr><td>Nama</td><td>:</td><td>{{ $surat->warga->nama }}</td></tr>
            <tr><td>NIK</td><td>:</td><td>{{ $surat->warga->nik }}</td></tr>
            <tr><td>Tempat/Tgl. Lahir</td><td>:</td><td>{{ $surat->warga->tempat_lahir ?? '-' }}{{ $surat->warga->tanggal_lahir ? ', '.$surat->warga->tanggal_lahir->format('d-m-Y') : '' }}</td></tr>
            <tr><td>Jenis Kelamin</td><td>:</td><td>{{ $surat->warga->jenis_kelamin === 'perempuan' ? 'Perempuan' : 'Laki-laki' }}</td></tr>
            <tr><td>Alamat</td><td>:</td><td>{{ $surat->warga->alamat }}, RT {{ $surat->warga->rt }} / RW {{ $surat->warga->rw }}, Desa {{ $surat->desa->nama_desa }}</td></tr>
            <tr><td>Pekerjaan</td><td>:</td><td>{{ $surat->warga->pekerjaan ?? '-' }}</td></tr>
        </table>

        <p>adalah benar warga Desa {{ $surat->desa->nama_desa }}. Surat keterangan ini dibuat untuk keperluan: {{ $surat->keperluan }}.@if($surat->keterangan) {{ $surat->keterangan }}@endif</p>

        <p>Demikian surat keterangan ini dibuat dengan sebenarnya, agar dapat dipergunakan sebagaimana mestinya.</p>
    </div>

    <div class="ttd">
        <p>{{ $surat->desa->nama_desa }}, {{ ($surat->tanggal_selesai ?? now())->format('d-m-Y') }}</p>
        <p>Kepala Desa {{ $surat->desa->nama_desa }}</p>
        <p class="nama">{{ $surat->desa->nama_kepala_desa ?? '(............................)' }}</p>
    </div>
</body>
</html>
