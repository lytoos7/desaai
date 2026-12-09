import PublicLayout from '@/Layouts/PublicLayout';
import { Head } from '@inertiajs/react';

export default function BeritaShow({ desa, berita }) {
    return (
        <PublicLayout desa={desa}>
            <Head title={berita.judul} />
            <article className="mx-auto max-w-3xl px-4 py-10 sm:px-6">
                <h1 className="text-3xl font-bold text-gray-900">{berita.judul}</h1>
                <p className="mt-2 text-sm text-gray-400">
                    {berita.diterbitkan_pada
                        ? new Date(berita.diterbitkan_pada).toLocaleDateString('id-ID', {
                              day: 'numeric',
                              month: 'long',
                              year: 'numeric',
                          })
                        : ''}
                </p>
                {berita.gambar && (
                    <img src={berita.gambar} alt="" className="mt-6 w-full rounded-lg object-cover" />
                )}
                <div className="prose mt-6 max-w-none whitespace-pre-line text-gray-800">{berita.isi}</div>
            </article>
        </PublicLayout>
    );
}
