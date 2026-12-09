import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import WargaForm from './Form';
import { Head, useForm } from '@inertiajs/react';

export default function Create({ akunTersedia }) {
    const { data, setData, post, processing, errors } = useForm({
        nama: '',
        nik: '',
        nomor_kk: '',
        jenis_kelamin: 'laki-laki',
        tempat_lahir: '',
        tanggal_lahir: '',
        alamat: '',
        rt: '001',
        rw: '001',
        dusun: '',
        agama: '',
        status_perkawinan: '',
        pekerjaan: '',
        status: 'aktif',
        user_id: '',
    });

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">Tambah Warga</h2>}>
            <Head title="Tambah Warga" />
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
                            post(route('warga.store'));
                        }}
                        submitLabel="Simpan"
                    />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
