import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import axios from 'axios';
import { useEffect, useRef, useState } from 'react';

// Pencarian warga sisi server untuk staf: daftar warga tidak dimuat
// seluruhnya ke halaman; hasil pencarian berisi NIK tersamar.
function PencariWarga({ onPilih, error }) {
    const [kata, setKata] = useState('');
    const [hasil, setHasil] = useState([]);
    const [memuat, setMemuat] = useState(false);
    const [terpilih, setTerpilih] = useState(null);
    const timer = useRef(null);

    useEffect(() => {
        if (terpilih) {
            return;
        }
        clearTimeout(timer.current);
        timer.current = setTimeout(async () => {
            setMemuat(true);
            try {
                const response = await axios.get(route('surat.cari-warga'), {
                    params: { q: kata },
                });
                setHasil(response.data.data || []);
            } catch {
                setHasil([]);
            } finally {
                setMemuat(false);
            }
        }, 300);
        return () => clearTimeout(timer.current);
    }, [kata, terpilih]);

    const pilih = (warga) => {
        setTerpilih(warga);
        onPilih(warga.id);
    };

    const ganti = () => {
        setTerpilih(null);
        onPilih('');
        setKata('');
        setHasil([]);
    };

    return (
        <div>
            <InputLabel htmlFor="cari_warga" value="Warga Pemohon" />
            {terpilih ? (
                <div className="mt-1 flex items-center justify-between rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm">
                    <span>
                        <span className="font-medium">{terpilih.nama}</span>{' '}
                        <span className="text-gray-500">(NIK {terpilih.nik_samar})</span>
                        {terpilih.status && terpilih.status !== 'aktif' && (
                            <span className="ml-2 rounded bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">
                                {terpilih.label_status}
                            </span>
                        )}
                    </span>
                    <button type="button" onClick={ganti} className="font-medium text-emerald-700 hover:underline">
                        Ganti
                    </button>
                </div>
            ) : (
                <>
                    <TextInput
                        id="cari_warga"
                        value={kata}
                        onChange={(e) => setKata(e.target.value)}
                        className="mt-1 block w-full"
                        placeholder="Ketik nama atau awal NIK warga…"
                        autoComplete="off"
                    />
                    {memuat && <p className="mt-1 text-xs text-gray-500">Mencari…</p>}
                    {!memuat && hasil.length > 0 && (
                        <ul className="mt-1 divide-y rounded-md border border-gray-200 bg-white">
                            {hasil.map((warga) => (
                                <li key={warga.id}>
                                    <button
                                        type="button"
                                        onClick={() => pilih(warga)}
                                        className="block w-full px-3 py-2 text-left text-sm hover:bg-emerald-50"
                                    >
                                        <span className="font-medium">{warga.nama}</span>{' '}
                                        <span className="text-gray-500">(NIK {warga.nik_samar})</span>
                                        {warga.status && warga.status !== 'aktif' && (
                                            <span className="ml-2 rounded bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">
                                                {warga.label_status}
                                            </span>
                                        )}
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                    {!memuat && kata && hasil.length === 0 && (
                        <p className="mt-1 text-xs text-gray-500">Tidak ada warga yang cocok.</p>
                    )}
                </>
            )}
            <InputError message={error} className="mt-2" />
        </div>
    );
}

export default function Create({ jenisSurat, adalahStaf, wargaSaya }) {
    const flash = usePage().props.flash;
    const { data, setData, post, processing, errors } = useForm({
        jenis: 'domisili',
        keperluan: '',
        keterangan: '',
        warga_id: '',
    });

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">Ajukan Surat</h2>}>
            <Head title="Ajukan Surat" />
            <div className="py-8">
                <div className="mx-auto max-w-2xl rounded-lg bg-white p-6 shadow-sm sm:px-6 lg:px-8">
                    {!adalahStaf && !wargaSaya && (
                        <div className="mb-4 rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            Akun Anda belum terhubung dengan data kependudukan, sehingga pengajuan akan ditolak
                            sistem. Silakan hubungi operator desa untuk menghubungkan akun Anda terlebih dahulu.
                        </div>
                    )}
                    {flash?.error && (
                        <div className="mb-4 rounded-md bg-red-50 px-4 py-3 text-sm text-red-800">{flash.error}</div>
                    )}
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            post(route('surat.store'));
                        }}
                        className="space-y-4"
                    >
                        {adalahStaf ? (
                            <PencariWarga onPilih={(id) => setData('warga_id', id)} error={errors.warga_id} />
                        ) : (
                            wargaSaya && (
                                <p className="text-sm text-gray-600">
                                    Mengajukan sebagai <span className="font-semibold">{wargaSaya.nama}</span> (NIK{' '}
                                    {wargaSaya.nik})
                                </p>
                            )
                        )}

                        <div>
                            <InputLabel htmlFor="jenis" value="Jenis Surat" />
                            <select
                                id="jenis"
                                value={data.jenis}
                                onChange={(e) => setData('jenis', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            >
                                {Object.entries(jenisSurat).map(([value, label]) => (
                                    <option key={value} value={value}>
                                        {label}
                                    </option>
                                ))}
                            </select>
                            <InputError message={errors.jenis} className="mt-2" />
                        </div>

                        <div>
                            <InputLabel htmlFor="keperluan" value="Keperluan" />
                            <TextInput
                                id="keperluan"
                                value={data.keperluan}
                                onChange={(e) => setData('keperluan', e.target.value)}
                                className="mt-1 block w-full"
                                placeholder="cth. Persyaratan melamar pekerjaan"
                            />
                            <InputError message={errors.keperluan} className="mt-2" />
                        </div>

                        <div>
                            <InputLabel htmlFor="keterangan" value="Keterangan Tambahan (opsional)" />
                            <textarea
                                id="keterangan"
                                value={data.keterangan}
                                onChange={(e) => setData('keterangan', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                rows="3"
                            />
                            <InputError message={errors.keterangan} className="mt-2" />
                        </div>

                        <div className="flex items-center gap-3">
                            <PrimaryButton disabled={processing}>Kirim Pengajuan</PrimaryButton>
                            <Link href={route('surat.index')} className="text-sm text-gray-600 hover:underline">
                                Batal
                            </Link>
                        </div>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
