import PublicLayout from '@/Layouts/PublicLayout';
import { Head, Link, usePage } from '@inertiajs/react';

export default function Home({ desa, beritaTerbaru, umkmUnggulan }) {
    const user = usePage().props.auth.user;
    return (
        <PublicLayout desa={desa}>
            <Head title="Beranda" />

            <section className="bg-emerald-700 text-white">
                <div className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                    <h1 className="text-3xl font-bold sm:text-4xl">
                        Selamat Datang di Desa {desa?.nama_desa || 'Kami'}
                    </h1>
                    <p className="mt-3 max-w-2xl text-emerald-50">
                        {desa?.deskripsi ||
                            'Situs resmi layanan desa digital: pengajuan surat, pengaduan warga, direktori UMKM, dan berita desa.'}
                    </p>
                    {desa?.nama_kepala_desa && (
                        <p className="mt-4 text-sm text-emerald-100">
                            Kepala Desa: <span className="font-semibold">{desa.nama_kepala_desa}</span>
                        </p>
                    )}
                    <div className="mt-6 flex gap-3">
                        <Link
                            href={user ? route('surat.create') : route('register')}
                            className="rounded-md bg-white px-4 py-2 font-semibold text-emerald-800 hover:bg-emerald-50"
                        >
                            Ajukan Surat Online
                        </Link>
                        <Link
                            href={route('publik.umkm.index')}
                            className="rounded-md border border-white px-4 py-2 font-semibold text-white hover:bg-emerald-600"
                        >
                            Lihat UMKM Desa
                        </Link>
                    </div>
                </div>
            </section>

            <section className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-bold text-gray-900">Berita Terbaru</h2>
                    <Link href={route('publik.berita.index')} className="text-sm font-medium text-emerald-700">
                        Semua berita →
                    </Link>
                </div>
                {beritaTerbaru.length === 0 ? (
                    <p className="mt-4 text-gray-500">Belum ada berita yang diterbitkan.</p>
                ) : (
                    <div className="mt-4 grid gap-4 sm:grid-cols-3">
                        {beritaTerbaru.map((berita) => (
                            <Link
                                key={berita.id}
                                href={route('publik.berita.show', berita.slug)}
                                className="rounded-lg bg-white p-5 shadow-sm hover:shadow"
                            >
                                <h3 className="font-semibold text-gray-900">{berita.judul}</h3>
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
            </section>

            <section className="mx-auto max-w-7xl px-4 pb-10 sm:px-6 lg:px-8">
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-bold text-gray-900">UMKM Warga</h2>
                    <Link href={route('publik.umkm.index')} className="text-sm font-medium text-emerald-700">
                        Semua UMKM →
                    </Link>
                </div>
                {umkmUnggulan.length === 0 ? (
                    <p className="mt-4 text-gray-500">Belum ada UMKM yang terdaftar.</p>
                ) : (
                    <div className="mt-4 grid gap-4 sm:grid-cols-3">
                        {umkmUnggulan.map((umkm) => (
                            <div key={umkm.id} className="rounded-lg bg-white p-5 shadow-sm">
                                <span className="rounded bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">
                                    {umkm.kategori}
                                </span>
                                <h3 className="mt-2 font-semibold text-gray-900">{umkm.nama_usaha}</h3>
                                <p className="text-sm text-gray-500">oleh {umkm.nama_pemilik}</p>
                                <p className="mt-2 line-clamp-3 text-sm text-gray-600">{umkm.deskripsi}</p>
                                <p className="mt-3 text-sm font-medium text-emerald-700">{umkm.kontak}</p>
                            </div>
                        ))}
                    </div>
                )}
            </section>
        </PublicLayout>
    );
}
