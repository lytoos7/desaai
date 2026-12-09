import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Checkbox from '@/Components/Checkbox';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { Head, Link, useForm } from '@inertiajs/react';

export default function UmkmForm({ umkm, adalahStaf }) {
    const { data, setData, post, patch, processing, errors } = useForm({
        nama_usaha: umkm?.nama_usaha || '',
        nama_pemilik: umkm?.nama_pemilik || '',
        kategori: umkm?.kategori || 'kuliner',
        deskripsi: umkm?.deskripsi || '',
        kontak: umkm?.kontak || '',
        alamat: umkm?.alamat || '',
        aktif: umkm ? !!umkm.aktif : true,
    });

    const submit = (e) => {
        e.preventDefault();
        if (umkm) {
            patch(route('kelola.umkm.update', umkm.id));
        } else {
            post(route('kelola.umkm.store'));
        }
    };

    const field = (id, label) => (
        <div>
            <InputLabel htmlFor={id} value={label} />
            <TextInput
                id={id}
                value={data[id]}
                onChange={(e) => setData(id, e.target.value)}
                className="mt-1 block w-full"
            />
            <InputError message={errors[id]} className="mt-2" />
        </div>
    );

    return (
        <AuthenticatedLayout
            header={<h2 className="text-xl font-semibold text-gray-800">{umkm ? 'Ubah UMKM' : 'Tambah UMKM'}</h2>}
        >
            <Head title={umkm ? 'Ubah UMKM' : 'Tambah UMKM'} />
            <div className="py-8">
                <div className="mx-auto max-w-2xl rounded-lg bg-white p-6 shadow-sm sm:px-6 lg:px-8">
                    <form onSubmit={submit} className="space-y-4">
                        {field('nama_usaha', 'Nama Usaha')}
                        {field('nama_pemilik', 'Nama Pemilik')}
                        <div>
                            <InputLabel htmlFor="kategori" value="Kategori" />
                            <select
                                id="kategori"
                                value={data.kategori}
                                onChange={(e) => setData('kategori', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            >
                                <option value="kuliner">Kuliner</option>
                                <option value="pertanian">Pertanian</option>
                                <option value="peternakan">Peternakan</option>
                                <option value="perikanan">Perikanan</option>
                                <option value="kerajinan">Kerajinan</option>
                                <option value="jasa">Jasa</option>
                                <option value="perdagangan">Perdagangan</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                            <InputError message={errors.kategori} className="mt-2" />
                        </div>
                        <div>
                            <InputLabel htmlFor="deskripsi" value="Deskripsi" />
                            <textarea
                                id="deskripsi"
                                value={data.deskripsi}
                                onChange={(e) => setData('deskripsi', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                rows="3"
                            />
                            <InputError message={errors.deskripsi} className="mt-2" />
                        </div>
                        {field('kontak', 'Kontak (Telepon/WA)')}
                        {field('alamat', 'Alamat Usaha')}
                        {adalahStaf ? (
                            <label className="flex items-center gap-2 text-sm text-gray-700">
                                <Checkbox checked={data.aktif} onChange={(e) => setData('aktif', e.target.checked)} />
                                Tampilkan di direktori publik
                            </label>
                        ) : (
                            <p className="rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-800">
                                UMKM yang Anda daftarkan akan tampil di direktori publik setelah dimoderasi
                                (diaktifkan) oleh staf desa.
                            </p>
                        )}
                        <div className="flex items-center gap-3">
                            <PrimaryButton disabled={processing}>Simpan</PrimaryButton>
                            <Link href={route('kelola.umkm.index')} className="text-sm text-gray-600 hover:underline">
                                Batal
                            </Link>
                        </div>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
