import Pagination from '@/Components/Pagination';
import PublicLayout from '@/Layouts/PublicLayout';
import { Head } from '@inertiajs/react';

export default function UmkmIndex({ desa, umkms }) {
    const daftar = umkms?.data || [];

    return (
        <PublicLayout desa={desa}>
            <Head title="Direktori UMKM" />
            <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <h1 className="text-2xl font-bold text-gray-900">Direktori UMKM Desa</h1>
                <p className="mt-1 text-gray-500">Usaha milik warga yang terdaftar di pemerintah desa.</p>
                {daftar.length === 0 ? (
                    <p className="mt-4 text-gray-500">Belum ada UMKM yang terdaftar.</p>
                ) : (
                    <div className="mt-6 grid gap-4 sm:grid-cols-3">
                        {daftar.map((umkm) => (
                            <div key={umkm.id} className="rounded-lg bg-white p-5 shadow-sm">
                                <span className="rounded bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">
                                    {umkm.kategori}
                                </span>
                                <h2 className="mt-2 font-semibold text-gray-900">{umkm.nama_usaha}</h2>
                                <p className="text-sm text-gray-500">oleh {umkm.nama_pemilik}</p>
                                <p className="mt-2 text-sm text-gray-600">{umkm.deskripsi}</p>
                                {umkm.alamat && <p className="mt-2 text-sm text-gray-500">{umkm.alamat}</p>}
                                <p className="mt-3 text-sm font-medium text-emerald-700">{umkm.kontak}</p>
                            </div>
                        ))}
                    </div>
                )}
                <Pagination paginator={umkms} />
            </section>
        </PublicLayout>
    );
}
