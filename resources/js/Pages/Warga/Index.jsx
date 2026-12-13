import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import DangerButton from '@/Components/DangerButton';
import Pagination from '@/Components/Pagination';
import TextInput from '@/Components/TextInput';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

const LABEL_STATUS = { aktif: 'Aktif', pindah: 'Pindah', meninggal: 'Meninggal' };

export default function Index({ wargas, cari }) {
    const [kata, setKata] = useState(cari || '');

    const cariData = (e) => {
        e.preventDefault();
        router.get(route('warga.index'), { cari: kata }, { preserveState: true });
    };

    const hapus = (warga) => {
        if (confirm(`Hapus data warga ${warga.nama}?`)) {
            router.delete(route('warga.destroy', warga.id));
        }
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">Data Warga</h2>}>
            <Head title="Data Warga" />
            <div className="py-8">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <form onSubmit={cariData} className="flex gap-2">
                            <TextInput
                                value={kata}
                                onChange={(e) => setKata(e.target.value)}
                                placeholder="Cari nama atau NIK…"
                            />
                            <button className="rounded-md bg-gray-800 px-3 py-2 text-sm font-medium text-white">
                                Cari
                            </button>
                        </form>
                        <Link
                            href={route('warga.create')}
                            className="rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
                        >
                            + Tambah Warga
                        </Link>
                    </div>

                    <div className="mt-4 overflow-x-auto rounded-lg bg-white shadow-sm">
                        <table className="min-w-full divide-y text-sm">
                            <thead className="bg-gray-50 text-left text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Nama</th>
                                    <th className="px-4 py-3">NIK</th>
                                    <th className="px-4 py-3">RT/RW</th>
                                    <th className="px-4 py-3">Pekerjaan</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3">Akun Tertaut</th>
                                    <th className="px-4 py-3"></th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {wargas.data.map((warga) => (
                                    <tr key={warga.id}>
                                        <td className="px-4 py-3 font-medium text-gray-900">{warga.nama}</td>
                                        <td className="px-4 py-3">{warga.nik}</td>
                                        <td className="px-4 py-3">
                                            {warga.rt}/{warga.rw}
                                        </td>
                                        <td className="px-4 py-3">{warga.pekerjaan || '-'}</td>
                                        <td className="px-4 py-3">{LABEL_STATUS[warga.status] || warga.status}</td>
                                        <td className="px-4 py-3">
                                            {warga.user ? (
                                                <span className="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-800">
                                                    Tertaut: {warga.user.name}
                                                </span>
                                            ) : (
                                                <span className="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-500">
                                                    Belum tertaut
                                                </span>
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-3 text-right">
                                            <Link
                                                href={route('warga.edit', warga.id)}
                                                className="mr-3 font-medium text-emerald-700"
                                            >
                                                Ubah
                                            </Link>
                                            <DangerButton onClick={() => hapus(warga)}>Hapus</DangerButton>
                                        </td>
                                    </tr>
                                ))}
                                {wargas.data.length === 0 && (
                                    <tr>
                                        <td colSpan="7" className="px-4 py-6 text-center text-gray-500">
                                            Tidak ada data warga.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    <Pagination paginator={wargas} />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
