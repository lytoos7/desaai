import Pagination from '@/Components/Pagination';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import DangerButton from '@/Components/DangerButton';
import { Head, Link, router } from '@inertiajs/react';

const labelKategori = (kategori) =>
    (kategori || '-').replace(/_/g, ' ').replace(/\b\w/g, (huruf) => huruf.toUpperCase());

export default function UmkmIndex({ umkms, adalahStaf }) {
    const judul = adalahStaf ? 'Kelola UMKM' : 'UMKM Saya';
    const hapus = (umkm) => {
        if (confirm(`Hapus UMKM ${umkm.nama_usaha}?`)) {
            router.delete(route('kelola.umkm.destroy', umkm.id));
        }
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">{judul}</h2>}>
            <Head title={judul} />
            <div className="py-8">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="flex justify-end">
                        <Link
                            href={route('kelola.umkm.create')}
                            className="rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
                        >
                            + Tambah UMKM
                        </Link>
                    </div>
                    <div className="mt-4 overflow-x-auto rounded-lg bg-white shadow-sm">
                        <table className="min-w-full divide-y text-sm">
                            <thead className="bg-gray-50 text-left text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Nama Usaha</th>
                                    <th className="px-4 py-3">Pemilik</th>
                                    <th className="px-4 py-3">Kategori</th>
                                    <th className="px-4 py-3">Kontak</th>
                                    <th className="px-4 py-3">Tampil Publik</th>
                                    <th className="px-4 py-3"></th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {umkms.data.map((umkm) => (
                                    <tr key={umkm.id}>
                                        <td className="px-4 py-3 font-medium text-gray-900">{umkm.nama_usaha}</td>
                                        <td className="px-4 py-3">{umkm.nama_pemilik}</td>
                                        <td className="px-4 py-3">{labelKategori(umkm.kategori)}</td>
                                        <td className="px-4 py-3">{umkm.kontak}</td>
                                        <td className="px-4 py-3">{umkm.aktif ? 'Ya' : 'Tidak'}</td>
                                        <td className="whitespace-nowrap px-4 py-3 text-right">
                                            <Link
                                                href={route('kelola.umkm.edit', umkm.id)}
                                                className="mr-3 font-medium text-emerald-700"
                                            >
                                                Ubah
                                            </Link>
                                            <DangerButton onClick={() => hapus(umkm)}>Hapus</DangerButton>
                                        </td>
                                    </tr>
                                ))}
                                {umkms.data.length === 0 && (
                                    <tr>
                                        <td colSpan="6" className="px-4 py-6 text-center text-gray-500">
                                            {adalahStaf
                                                ? 'Belum ada UMKM terdaftar di desa ini.'
                                                : 'Anda belum mendaftarkan UMKM.'}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination paginator={umkms} />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
