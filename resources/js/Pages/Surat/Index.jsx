import Pagination from '@/Components/Pagination';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';

const LABEL_JENIS = {
    domisili: 'Surat Keterangan Domisili',
    usaha: 'Surat Keterangan Usaha',
    tidak_mampu: 'Surat Keterangan Tidak Mampu',
    kelahiran: 'Surat Keterangan Kelahiran',
    kematian: 'Surat Keterangan Kematian',
    pengantar_ktp: 'Surat Pengantar KTP',
    pengantar_kk: 'Surat Pengantar KK',
};
const LABEL_STATUS = { diajukan: 'Diajukan', diproses: 'Diproses', selesai: 'Selesai', ditolak: 'Ditolak' };
const WARNA_STATUS = {
    diajukan: 'bg-amber-50 text-amber-700',
    diproses: 'bg-blue-50 text-blue-700',
    selesai: 'bg-emerald-50 text-emerald-700',
    ditolak: 'bg-red-50 text-red-700',
};

export default function Index({ surats, statusFilter, adalahStaf }) {
    const ubahFilter = (status) => {
        router.get(route('surat.index'), status ? { status } : {}, { preserveState: true });
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">Layanan Surat</h2>}>
            <Head title="Layanan Surat" />
            <div className="py-8">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="flex gap-2">
                            {['', 'diajukan', 'diproses', 'selesai', 'ditolak'].map((status) => (
                                <button
                                    key={status || 'semua'}
                                    onClick={() => ubahFilter(status)}
                                    className={`rounded-md px-3 py-1.5 text-sm font-medium ${statusFilter === status ? 'bg-emerald-600 text-white' : 'bg-white text-gray-700'}`}
                                >
                                    {status ? LABEL_STATUS[status] : 'Semua'}
                                </button>
                            ))}
                        </div>
                        <Link
                            href={route('surat.create')}
                            className="rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
                        >
                            + Ajukan Surat
                        </Link>
                    </div>

                    <div className="mt-4 overflow-x-auto rounded-lg bg-white shadow-sm">
                        <table className="min-w-full divide-y text-sm">
                            <thead className="bg-gray-50 text-left text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Jenis Surat</th>
                                    {adalahStaf && <th className="px-4 py-3">Pemohon</th>}
                                    <th className="px-4 py-3">Keperluan</th>
                                    <th className="px-4 py-3">Nomor Surat</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3">Tanggal</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {surats.data.map((surat) => (
                                    <tr key={surat.id} className="hover:bg-gray-50">
                                        <td className="px-4 py-3 font-medium">
                                            <Link href={route('surat.show', surat.id)} className="text-emerald-700 hover:underline">
                                                {LABEL_JENIS[surat.jenis] || surat.jenis}
                                            </Link>
                                        </td>
                                        {adalahStaf && <td className="px-4 py-3">{surat.warga?.nama}</td>}
                                        <td className="px-4 py-3">{surat.keperluan}</td>
                                        <td className="px-4 py-3">{surat.nomor_surat || '-'}</td>
                                        <td className="px-4 py-3">
                                            <span className={`rounded px-2 py-0.5 text-xs font-medium ${WARNA_STATUS[surat.status]}`}>
                                                {LABEL_STATUS[surat.status]}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3">{new Date(surat.created_at).toLocaleDateString('id-ID')}</td>
                                    </tr>
                                ))}
                                {surats.data.length === 0 && (
                                    <tr>
                                        <td colSpan={adalahStaf ? 6 : 5} className="px-4 py-6 text-center text-gray-500">
                                            Belum ada pengajuan surat.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination paginator={surats} />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
