import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Create() {
    const { data, setData, post, processing, errors } = useForm({ judul: '', kategori: 'umum', isi: '' });

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">Buat Pengaduan</h2>}>
            <Head title="Buat Pengaduan" />
            <div className="py-8">
                <div className="mx-auto max-w-2xl rounded-lg bg-white p-6 shadow-sm sm:px-6 lg:px-8">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            post(route('pengaduan.store'));
                        }}
                        className="space-y-4"
                    >
                        <div>
                            <InputLabel htmlFor="judul" value="Judul Pengaduan" />
                            <TextInput
                                id="judul"
                                value={data.judul}
                                onChange={(e) => setData('judul', e.target.value)}
                                className="mt-1 block w-full"
                            />
                            <InputError message={errors.judul} className="mt-2" />
                        </div>
                        <div>
                            <InputLabel htmlFor="kategori" value="Kategori" />
                            <select
                                id="kategori"
                                value={data.kategori}
                                onChange={(e) => setData('kategori', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            >
                                <option value="umum">Umum</option>
                                <option value="infrastruktur">Infrastruktur</option>
                                <option value="kebersihan">Kebersihan</option>
                                <option value="keamanan">Keamanan</option>
                                <option value="administrasi">Administrasi</option>
                                <option value="sosial">Sosial</option>
                            </select>
                            <InputError message={errors.kategori} className="mt-2" />
                        </div>
                        <div>
                            <InputLabel htmlFor="isi" value="Isi Pengaduan" />
                            <textarea
                                id="isi"
                                value={data.isi}
                                onChange={(e) => setData('isi', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                rows="5"
                            />
                            <InputError message={errors.isi} className="mt-2" />
                        </div>
                        <div className="flex items-center gap-3">
                            <PrimaryButton disabled={processing}>Kirim Pengaduan</PrimaryButton>
                            <Link href={route('pengaduan.index')} className="text-sm text-gray-600 hover:underline">
                                Batal
                            </Link>
                        </div>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
