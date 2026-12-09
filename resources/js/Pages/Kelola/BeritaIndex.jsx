import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import DangerButton from '@/Components/DangerButton';
import Pagination from '@/Components/Pagination';
import { Head, Link, router } from '@inertiajs/react';

export default function BeritaIndex({ beritas }) {
    const hapus = (berita) => {
        if (confirm(`Hapus berita "${berita.judul}"?`)) {
            router.delete(route('kelola.berita.destroy', berita.id));
        }
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">Kelola Berita</h2>}>
            <Head title="Kelola Berita" />
            <div className="py-8">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="flex justify-end">
                        <Link
                            href={route('kelola.berita.create')}
                            className="rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
                        >
                            + Tulis Berita
                        </Link>
                    </div>
                    <div className="mt-4 space-y-3">
                        {beritas.data.map((berita) => (
                            <div key={berita.id} className="flex items-start justify-between rounded-lg bg-white p-5 shadow-sm">
                                <div>
                                    <h3 className="font-semibold text-gray-900">{berita.judul}</h3>
                                    <p className="text-sm text-gray-500">
                                        {berita.diterbitkan_pada
                                            ? `Terbit ${new Date(berita.diterbitkan_pada).toLocaleDateString('id-ID')}`
                                            : 'Draf (belum terbit)'}
                                    </p>
                                    <p className="mt-1 line-clamp-2 text-sm text-gray-600">{berita.ringkasan}</p>
                                </div>
                                <div className="flex shrink-0 items-center gap-3">
                                    <Link href={route('kelola.berita.edit', berita.id)} className="font-medium text-emerald-700">
                                        Ubah
                                    </Link>
                                    <DangerButton onClick={() => hapus(berita)}>Hapus</DangerButton>
                                </div>
                            </div>
                        ))}
                        {beritas.data.length === 0 && (
                            <p className="rounded-lg bg-white p-6 text-center text-gray-500 shadow-sm">Belum ada berita.</p>
                        )}
                    </div>
                    <Pagination paginator={beritas} />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
