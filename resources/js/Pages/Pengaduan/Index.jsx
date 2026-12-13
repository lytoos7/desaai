import Pagination from '@/Components/Pagination';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

const LABEL_STATUS = { baru: 'Baru', diproses: 'Diproses', selesai: 'Selesai', ditolak: 'Ditolak' };
const labelKategori = (kategori) =>
    (kategori || '-').replace(/_/g, ' ').replace(/\b\w/g, (huruf) => huruf.toUpperCase());

export default function Index({ pengaduans, adalahStaf }) {
    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">Pengaduan Warga</h2>}>
            <Head title="Pengaduan" />
            <div className="py-8">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="flex justify-end">
                        <Link
                            href={route('pengaduan.create')}
                            className="rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
                        >
                            + Buat Pengaduan
                        </Link>
                    </div>
                    <div className="mt-4 space-y-3">
                        {pengaduans.data.map((pengaduan) => (
                            <Link
                                key={pengaduan.id}
                                href={route('pengaduan.show', pengaduan.id)}
                                className="block rounded-lg bg-white p-5 shadow-sm hover:shadow"
                            >
                                <div className="flex items-start justify-between">
                                    <div>
                                        <h3 className="font-semibold text-gray-900">{pengaduan.judul}</h3>
                                        <p className="text-sm text-gray-500">
                                            {labelKategori(pengaduan.kategori)}
                                            {adalahStaf && pengaduan.pelapor ? ` • oleh ${pengaduan.pelapor.name}` : ''} •{' '}
                                            {new Date(pengaduan.created_at).toLocaleDateString('id-ID')}
                                        </p>
                                    </div>
                                    <span className="rounded bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">
                                        {LABEL_STATUS[pengaduan.status]}
                                    </span>
                                </div>
                                <p className="mt-2 line-clamp-2 text-sm text-gray-600">{pengaduan.isi}</p>
                            </Link>
                        ))}
                        {pengaduans.data.length === 0 && (
                            <p className="rounded-lg bg-white p-6 text-center text-gray-500 shadow-sm">
                                Belum ada pengaduan.
                            </p>
                        )}
                    </div>
                    <Pagination paginator={pengaduans} />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
