import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { Head, useForm } from '@inertiajs/react';

export default function Edit({ desa }) {
    const { data, setData, patch, processing, errors, recentlySuccessful } = useForm({
        nama_desa: desa.nama_desa || '',
        kecamatan: desa.kecamatan || '',
        kabupaten: desa.kabupaten || '',
        provinsi: desa.provinsi || '',
        kode_pos: desa.kode_pos || '',
        alamat: desa.alamat || '',
        telepon: desa.telepon || '',
        email: desa.email || '',
        website: desa.website || '',
        logo: desa.logo || '',
        nama_kepala_desa: desa.nama_kepala_desa || '',
        nip_kepala_desa: desa.nip_kepala_desa || '',
        deskripsi: desa.deskripsi || '',
    });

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
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">Profil Desa</h2>}>
            <Head title="Profil Desa" />
            <div className="py-8">
                <div className="mx-auto max-w-4xl rounded-lg bg-white p-6 shadow-sm sm:px-6 lg:px-8">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            patch(route('profil-desa.update'));
                        }}
                        className="grid gap-4 sm:grid-cols-2"
                    >
                        {field('nama_desa', 'Nama Desa')}
                        {field('nama_kepala_desa', 'Nama Kepala Desa')}
                        {field('nip_kepala_desa', 'NIP Kepala Desa (opsional)')}
                        {field('kecamatan', 'Kecamatan')}
                        {field('kabupaten', 'Kabupaten')}
                        {field('provinsi', 'Provinsi')}
                        {field('kode_pos', 'Kode Pos')}
                        {field('telepon', 'Telepon')}
                        {field('email', 'Email')}
                        {field('website', 'Website')}
                        {field('logo', 'URL Logo')}
                        <div className="sm:col-span-2">{field('alamat', 'Alamat Kantor Desa')}</div>
                        <div className="sm:col-span-2">
                            <InputLabel htmlFor="deskripsi" value="Deskripsi Desa (tampil di halaman publik)" />
                            <textarea
                                id="deskripsi"
                                value={data.deskripsi}
                                onChange={(e) => setData('deskripsi', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                rows="4"
                            />
                            <InputError message={errors.deskripsi} className="mt-2" />
                        </div>
                        <div className="flex items-center gap-3 sm:col-span-2">
                            <PrimaryButton disabled={processing}>Simpan Profil</PrimaryButton>
                            {recentlySuccessful && <span className="text-sm text-emerald-700">Tersimpan.</span>}
                        </div>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
