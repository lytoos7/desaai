import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import WargaForm from './Form';
import { Head, useForm } from '@inertiajs/react';

export default function Edit({ warga, akunTersedia }) {
    const { data, setData, patch, processing, errors } = useForm({
        nama: warga.nama || '',
        nik: warga.nik || '',
        nomor_kk: warga.nomor_kk || '',
        jenis_kelamin: warga.jenis_kelamin || 'laki-laki',
        tempat_lahir: warga.tempat_lahir || '',
        tanggal_lahir: warga.tanggal_lahir ? warga.tanggal_lahir.substring(0, 10) : '',
        alamat: warga.alamat || '',
        rt: warga.rt || '001',
        rw: warga.rw || '001',
        dusun: warga.dusun || '',
        agama: warga.agama || '',
        status_perkawinan: warga.status_perkawinan || '',
        pekerjaan: warga.pekerjaan || '',
        status: warga.status || 'aktif',
        user_id: warga.user_id || '',
    });

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">Ubah Warga</h2>}>
            <Head title="Ubah Warga" />
            <div className="py-8">
                <div className="mx-auto max-w-4xl rounded-lg bg-white p-6 shadow-sm sm:px-6 lg:px-8">
                    <WargaForm
                        data={data}
                        setData={setData}
                        errors={errors}
                        processing={processing}
                        akunTersedia={akunTersedia}
                        submit={(e) => {
                            e.preventDefault();
                            patch(route('warga.update', warga.id));
                        }}
                        submitLabel="Simpan Perubahan"
                    />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
