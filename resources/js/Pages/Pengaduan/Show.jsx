import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import { Head, Link, useForm } from '@inertiajs/react';

const LABEL_STATUS = { baru: 'Baru', diproses: 'Diproses', selesai: 'Selesai', ditolak: 'Ditolak' };

export default function Show({ pengaduan, adalahStaf }) {
    const { data, setData, patch, processing, errors } = useForm({
        status: pengaduan.status === 'baru' ? 'diproses' : pengaduan.status,
        tanggapan: pengaduan.tanggapan || '',
    });

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">Detail Pengaduan</h2>}>
            <Head title="Detail Pengaduan" />
            <div className="py-8">
                <div className="mx-auto max-w-3xl space-y-4 px-4 sm:px-6 lg:px-8">
                    <div className="rounded-lg bg-white p-6 shadow-sm">
                        <div className="flex items-start justify-between">
                            <div>
                                <h3 className="text-lg font-semibold text-gray-900">{pengaduan.judul}</h3>
                                <p className="text-sm text-gray-500">
                                    {pengaduan.kategori} • oleh {pengaduan.pelapor?.name ?? 'Akun terhapus'} •{' '}
                                    {new Date(pengaduan.created_at).toLocaleDateString('id-ID')}
                                </p>
                            </div>
                            <span className="rounded bg-gray-100 px-2 py-1 text-xs font-medium text-gray-700">
                                {LABEL_STATUS[pengaduan.status]}
                            </span>
                        </div>
                        <p className="mt-4 whitespace-pre-line text-gray-800">{pengaduan.isi}</p>
                        {pengaduan.tanggapan && (
                            <div className="mt-5 rounded-md bg-emerald-50 p-4">
                                <p className="text-sm font-semibold text-emerald-800">
                                    Tanggapan {pengaduan.penanggap ? `— ${pengaduan.penanggap.name}` : 'Petugas'}
                                </p>
                                <p className="mt-1 whitespace-pre-line text-sm text-emerald-900">{pengaduan.tanggapan}</p>
                            </div>
                        )}
                    </div>

                    {adalahStaf && (
                        <div className="rounded-lg bg-white p-6 shadow-sm">
                            <h3 className="font-semibold text-gray-900">Tanggapi Pengaduan</h3>
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    patch(route('pengaduan.tanggapi', pengaduan.id));
                                }}
                                className="mt-4 space-y-4"
                            >
                                <div>
                                    <InputLabel htmlFor="status" value="Status" />
                                    <select
                                        id="status"
                                        value={data.status}
                                        onChange={(e) => setData('status', e.target.value)}
                                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                    >
                                        {Object.entries(LABEL_STATUS).map(([value, label]) => (
                                            <option key={value} value={value}>
                                                {label}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.status} className="mt-2" />
                                </div>
                                <div>
                                    <InputLabel htmlFor="tanggapan" value="Tanggapan" />
                                    <textarea
                                        id="tanggapan"
                                        value={data.tanggapan}
                                        onChange={(e) => setData('tanggapan', e.target.value)}
                                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                        rows="4"
                                    />
                                    <InputError message={errors.tanggapan} className="mt-2" />
                                </div>
                                <PrimaryButton disabled={processing}>Simpan Tanggapan</PrimaryButton>
                            </form>
                        </div>
                    )}

                    <Link href={route('pengaduan.index')} className="text-sm text-gray-600 hover:underline">
                        ← Kembali ke daftar pengaduan
                    </Link>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
