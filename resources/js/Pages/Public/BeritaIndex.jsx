import Pagination from '@/Components/Pagination';
import PublicLayout from '@/Layouts/PublicLayout';
import { Head, Link } from '@inertiajs/react';

export default function BeritaIndex({ desa, beritas }) {
    const daftar = beritas?.data || [];

    return (
        <PublicLayout desa={desa}>
            <Head title="Berita Desa" />
            <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <h1 className="text-2xl font-bold text-gray-900">Berita & Pengumuman Desa</h1>
                {daftar.length === 0 ? (
                    <p className="mt-4 text-gray-500">Belum ada berita yang diterbitkan.</p>
                ) : (
                    <div className="mt-6 grid gap-4 sm:grid-cols-3">
                        {daftar.map((berita) => (
                            <Link
                                key={berita.id}
                                href={route('publik.berita.show', berita.slug)}
                                className="rounded-lg bg-white p-5 shadow-sm hover:shadow"
                            >
                                <h2 className="font-semibold text-gray-900">{berita.judul}</h2>
                                <p className="mt-2 line-clamp-3 text-sm text-gray-600">{berita.ringkasan}</p>
                                <p className="mt-3 text-xs text-gray-400">
                                    {berita.diterbitkan_pada
                                        ? new Date(berita.diterbitkan_pada).toLocaleDateString('id-ID')
                                        : ''}
                                </p>
                            </Link>
                        ))}
                    </div>
                )}
                <Pagination paginator={beritas} />
            </section>
        </PublicLayout>
    );
}
