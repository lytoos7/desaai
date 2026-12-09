import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Checkbox from '@/Components/Checkbox';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { Head, Link, useForm } from '@inertiajs/react';

export default function BeritaForm({ berita }) {
    const { data, setData, post, patch, processing, errors } = useForm({
        judul: berita?.judul || '',
        ringkasan: berita?.ringkasan || '',
        isi: berita?.isi || '',
        gambar: berita?.gambar || '',
        terbit: berita ? !!berita.diterbitkan_pada : true,
    });

    const submit = (e) => {
        e.preventDefault();
        if (berita) {
            patch(route('kelola.berita.update', berita.id));
        } else {
            post(route('kelola.berita.store'));
        }
    };

    return (
        <AuthenticatedLayout
            header={<h2 className="text-xl font-semibold text-gray-800">{berita ? 'Ubah Berita' : 'Tulis Berita'}</h2>}
        >
            <Head title={berita ? 'Ubah Berita' : 'Tulis Berita'} />
            <div className="py-8">
                <div className="mx-auto max-w-3xl rounded-lg bg-white p-6 shadow-sm sm:px-6 lg:px-8">
                    <form onSubmit={submit} className="space-y-4">
                        <div>
                            <InputLabel htmlFor="judul" value="Judul" />
                            <TextInput
                                id="judul"
                                value={data.judul}
                                onChange={(e) => setData('judul', e.target.value)}
                                className="mt-1 block w-full"
                            />
                            <InputError message={errors.judul} className="mt-2" />
                        </div>
                        <div>
                            <InputLabel htmlFor="ringkasan" value="Ringkasan" />
                            <textarea
                                id="ringkasan"
                                value={data.ringkasan}
                                onChange={(e) => setData('ringkasan', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                rows="2"
                            />
                            <InputError message={errors.ringkasan} className="mt-2" />
                        </div>
                        <div>
                            <InputLabel htmlFor="isi" value="Isi Berita" />
                            <textarea
                                id="isi"
                                value={data.isi}
                                onChange={(e) => setData('isi', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                rows="10"
                            />
                            <InputError message={errors.isi} className="mt-2" />
                        </div>
                        <div>
                            <InputLabel htmlFor="gambar" value="URL Gambar (opsional)" />
                            <TextInput
                                id="gambar"
                                value={data.gambar}
                                onChange={(e) => setData('gambar', e.target.value)}
                                className="mt-1 block w-full"
                            />
                            <InputError message={errors.gambar} className="mt-2" />
                        </div>
                        <label className="flex items-center gap-2 text-sm text-gray-700">
                            <Checkbox checked={data.terbit} onChange={(e) => setData('terbit', e.target.checked)} />
                            Terbitkan sekarang
                        </label>
                        <div className="flex items-center gap-3">
                            <PrimaryButton disabled={processing}>Simpan</PrimaryButton>
                            <Link href={route('kelola.berita.index')} className="text-sm text-gray-600 hover:underline">
                                Batal
                            </Link>
                        </div>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
