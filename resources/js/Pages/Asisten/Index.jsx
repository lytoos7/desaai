import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { Head } from '@inertiajs/react';
import axios from 'axios';
import { useState } from 'react';

export default function Index({ jenisSurat, modeDemo, wargaSaya }) {
    const [draf, setDraf] = useState({
        jenis: 'domisili',
        nama: wargaSaya?.nama || '',
        nik: wargaSaya?.nik || '',
        alamat: wargaSaya?.alamat || '',
        keperluan: '',
    });
    const [hasilDraf, setHasilDraf] = useState(null);
    const [memuatDraf, setMemuatDraf] = useState(false);

    const [pertanyaan, setPertanyaan] = useState('');
    const [tersalin, setTersalin] = useState(false);

    const [gagalSalin, setGagalSalin] = useState(false);

    const salinDraf = async () => {
        if (!hasilDraf?.teks) return;
        setGagalSalin(false);
        try {
            // Clipboard API hanya tersedia di HTTPS/localhost; di
            // jaringan lokal HTTP kantor desa ia tidak ada.
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(hasilDraf.teks);
            } else {
                const area = document.createElement('textarea');
                area.value = hasilDraf.teks;
                area.style.position = 'fixed';
                area.style.opacity = '0';
                document.body.appendChild(area);
                try {
                    area.select();
                    const berhasil = document.execCommand('copy');
                    if (!berhasil) throw new Error('salin gagal');
                } finally {
                    // Elemen bantu tidak boleh tertinggal di DOM,
                    // termasuk bila execCommand melempar galat.
                    document.body.removeChild(area);
                }
            }
            setTersalin(true);
            setTimeout(() => setTersalin(false), 2000);
        } catch {
            setTersalin(false);
            setGagalSalin(true);
        }
    };

    const [jawaban, setJawaban] = useState(null);
    const [memuatJawab, setMemuatJawab] = useState(false);

    const buatDraf = async (e) => {
        e.preventDefault();
        setGagalSalin(false);
        setTersalin(false);
        setMemuatDraf(true);
        try {
            const response = await axios.post(route('asisten.draf'), draf);
            setHasilDraf(response.data.data);
        } catch (error) {
            setHasilDraf({ teks: pesanError(error, 'membuat draf'), demo: false, galat: true });
        } finally {
            setMemuatDraf(false);
        }
    };

    const tanya = async (e) => {
        e.preventDefault();
        setMemuatJawab(true);
        try {
            const response = await axios.post(route('asisten.tanya'), { pertanyaan });
            setJawaban(response.data.data);
        } catch (error) {
            setJawaban({ teks: pesanError(error, 'menjawab pertanyaan'), demo: false, galat: true });
        } finally {
            setMemuatJawab(false);
        }
    };

    const pesanError = (error, aksi) => {
        const status = error?.response?.status;
        if (status === 422) {
            const errors = error.response.data?.errors;
            const pertama = errors ? Object.values(errors).flat()[0] : null;
            return pertama || 'Data yang dimasukkan belum valid. Periksa kembali isian Anda.';
        }
        if (status === 429) {
            return 'Terlalu banyak permintaan dalam waktu singkat. Tunggu sebentar lalu coba lagi.';
        }
        return `Terjadi kesalahan saat ${aksi}. Silakan coba lagi.`;
    };

    const lencanaDemo = (demo) =>
        demo ? (
            <span className="ml-2 rounded bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">Mode Demo</span>
        ) : null;

    const lencanaFallback = (fallback) =>
        fallback ? (
            <span className="ml-2 rounded bg-orange-100 px-2 py-0.5 text-xs font-medium text-orange-800">Mode Fallback</span>
        ) : null;

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">Asisten AI Desa</h2>}>
            <Head title="Asisten AI" />
            <div className="py-8">
                <div className="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
                    <div className="rounded-lg bg-white p-6 shadow-sm">
                        <h3 className="font-semibold text-gray-900">Asisten Draf Surat {lencanaDemo(modeDemo)}</h3>
                        <p className="mt-1 text-sm text-gray-500">
                            Susun draf isi surat keterangan dari data terstruktur, lalu salin ke kolom
                            keterangan pengajuan surat.
                        </p>
                        <p className="mt-2 rounded-md bg-blue-50 px-3 py-2 text-xs text-blue-800">
                            Catatan privasi: saat AI aktif, NIK tidak dikirim mentah ke penyedia AI — NIK
                            diganti placeholder dan diisi kembali secara lokal di server desa (sesuai UU
                            Perlindungan Data Pribadi).
                        </p>
                        <form onSubmit={buatDraf} className="mt-4 space-y-4">
                            <div>
                                <InputLabel htmlFor="jenis" value="Jenis Surat" />
                                <select
                                    id="jenis"
                                    value={draf.jenis}
                                    onChange={(e) => setDraf({ ...draf, jenis: e.target.value })}
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                >
                                    {Object.entries(jenisSurat).map(([value, label]) => (
                                        <option key={value} value={value}>
                                            {label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <InputLabel htmlFor="nama" value="Nama Warga" />
                                <TextInput
                                    id="nama"
                                    value={draf.nama}
                                    onChange={(e) => setDraf({ ...draf, nama: e.target.value })}
                                    className="mt-1 block w-full"
                                />
                            </div>
                            <div>
                                <InputLabel htmlFor="nik" value="NIK" />
                                <TextInput
                                    id="nik"
                                    value={draf.nik}
                                    onChange={(e) => setDraf({ ...draf, nik: e.target.value })}
                                    className="mt-1 block w-full"
                                />
                            </div>
                            <div>
                                <InputLabel htmlFor="alamat" value="Alamat" />
                                <TextInput
                                    id="alamat"
                                    value={draf.alamat}
                                    onChange={(e) => setDraf({ ...draf, alamat: e.target.value })}
                                    className="mt-1 block w-full"
                                />
                            </div>
                            <div>
                                <InputLabel htmlFor="keperluan" value="Keperluan" />
                                <TextInput
                                    id="keperluan"
                                    value={draf.keperluan}
                                    onChange={(e) => setDraf({ ...draf, keperluan: e.target.value })}
                                    className="mt-1 block w-full"
                                />
                            </div>
                            <PrimaryButton disabled={memuatDraf}>{memuatDraf ? 'Menyusun…' : 'Buat Draf'}</PrimaryButton>
                        </form>
                        {hasilDraf && (
                            <div
                                className={`mt-4 rounded-md p-4 ${
                                    hasilDraf.galat
                                        ? 'border border-red-200 bg-red-50'
                                        : 'bg-gray-50'
                                }`}
                            >
                                <p
                                    className={`text-sm font-semibold ${
                                        hasilDraf.galat ? 'text-red-700' : 'text-gray-700'
                                    }`}
                                >
                                    {hasilDraf.galat ? 'Terjadi Kesalahan' : 'Hasil Draf'} {lencanaDemo(hasilDraf.demo)}{lencanaFallback(hasilDraf.fallback)}
                                </p>
                                <pre
                                    className={`mt-2 whitespace-pre-wrap font-sans text-sm ${
                                        hasilDraf.galat ? 'text-red-700' : 'text-gray-800'
                                    }`}
                                >
                                    {hasilDraf.teks}
                                </pre>
                                {!hasilDraf.galat && (
                                    <>
                                    <button
                                        type="button"
                                        onClick={salinDraf}
                                        className="mt-3 rounded-md border border-emerald-600 px-3 py-1.5 text-sm font-medium text-emerald-700 hover:bg-emerald-50"
                                    >
                                        {tersalin ? 'Tersalin' : 'Salin Draf'}
                                    </button>
                                        {gagalSalin && (
                                            <span className="ml-2 text-xs text-red-600">
                                                Gagal menyalin otomatis — blok teks draf lalu salin
                                                manual (Ctrl+C).
                                            </span>
                                        )}
                                    </>
                                )}
                            </div>
                        )}
                    </div>

                    <div className="rounded-lg bg-white p-6 shadow-sm">
                        <h3 className="font-semibold text-gray-900">Tanya Info Layanan {lencanaDemo(modeDemo)}</h3>
                        <p className="mt-1 text-sm text-gray-500">
                            Bertanya seputar layanan desa: pengajuan surat, pengaduan, UMKM, dan pendaftaran akun.
                        </p>
                        <form onSubmit={tanya} className="mt-4 space-y-4">
                            <div>
                                <InputLabel htmlFor="pertanyaan" value="Pertanyaan" />
                                <textarea
                                    id="pertanyaan"
                                    value={pertanyaan}
                                    onChange={(e) => setPertanyaan(e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                    rows="3"
                                    placeholder="cth. Bagaimana cara mengajukan surat domisili?"
                                />
                            </div>
                            <PrimaryButton disabled={memuatJawab}>{memuatJawab ? 'Menjawab…' : 'Tanya'}</PrimaryButton>
                        </form>
                        {jawaban && (
                            <div
                                className={`mt-4 rounded-md p-4 ${
                                    jawaban.galat
                                        ? 'border border-red-200 bg-red-50'
                                        : 'bg-gray-50'
                                }`}
                            >
                                <p
                                    className={`text-sm font-semibold ${
                                        jawaban.galat ? 'text-red-700' : 'text-gray-700'
                                    }`}
                                >
                                    {jawaban.galat ? 'Terjadi Kesalahan' : 'Jawaban'} {lencanaDemo(jawaban.demo)}{lencanaFallback(jawaban.fallback)}
                                </p>
                                <p
                                    className={`mt-2 whitespace-pre-line text-sm ${
                                        jawaban.galat ? 'text-red-700' : 'text-gray-800'
                                    }`}
                                >
                                    {jawaban.teks}
                                </p>
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
