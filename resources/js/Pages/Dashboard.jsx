import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, usePage } from '@inertiajs/react';

function KartuStatistik({ judul, nilai, href }) {
    const isi = (
        <div className="rounded-lg bg-white p-5 shadow-sm">
            <div className="text-sm text-gray-500">{judul}</div>
            <div className="mt-1 text-3xl font-bold text-gray-900">{nilai ?? 0}</div>
        </div>
    );
    return href ? (
        <Link href={href} className="block hover:opacity-90">
            {isi}
        </Link>
    ) : (
        isi
    );
}

const LABEL_JENIS = {
    domisili: 'Surat Keterangan Domisili',
    usaha: 'Surat Keterangan Usaha',
    tidak_mampu: 'Surat Keterangan Tidak Mampu',
    kelahiran: 'Surat Keterangan Kelahiran',
    kematian: 'Surat Keterangan Kematian',
    pengantar_ktp: 'Surat Pengantar KTP',
    pengantar_kk: 'Surat Pengantar KK',
};
const LABEL_STATUS = {
    diajukan: 'Diajukan',
    diproses: 'Diproses',
    selesai: 'Selesai',
    ditolak: 'Ditolak',
};

export default function Dashboard({ statistik, surat_terbaru }) {
    const user = usePage().props.auth.user;
    const adalahStaf = statistik.jumlah_warga !== undefined;

    return (
        <AuthenticatedLayout
            header={<h2 className="text-xl font-semibold leading-tight text-gray-800">Dashboard</h2>}
        >
            <Head title="Dashboard" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <p className="text-gray-600">
                        Selamat datang, <span className="font-semibold">{user.name}</span>
                        {user.desa ? ` — Desa ${user.desa.nama_desa}` : ''}.
                    </p>

                    {adalahStaf ? (
                        <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <KartuStatistik judul="Total Warga" nilai={statistik.jumlah_warga} href={route('warga.index')} />
                            <KartuStatistik
                                judul="Surat Diajukan"
                                nilai={statistik.surat_diajukan}
                                href={route('surat.index', { status: 'diajukan' })}
                            />
                            <KartuStatistik
                                judul="Surat Diproses"
                                nilai={statistik.surat_diproses}
                                href={route('surat.index', { status: 'diproses' })}
                            />
                            <KartuStatistik
                                judul="Surat Selesai"
                                nilai={statistik.surat_selesai}
                                href={route('surat.index', { status: 'selesai' })}
                            />
                            <KartuStatistik
                                judul="Pengaduan Terbuka"
                                nilai={statistik.pengaduan_terbuka}
                                href={route('pengaduan.index')}
                            />
                            <KartuStatistik judul="UMKM Terdaftar" nilai={statistik.jumlah_umkm} href={route('kelola.umkm.index')} />
                            <KartuStatistik judul="Berita" nilai={statistik.jumlah_berita} href={route('kelola.berita.index')} />
                            {statistik.akun_menunggu > 0 && (
                                <KartuStatistik
                                    judul="Akun Menunggu Verifikasi"
                                    nilai={statistik.akun_menunggu}
                                    href={route('pengguna.index')}
                                />
                            )}
                        </div>
                    ) : (
                        <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <KartuStatistik judul="Surat Saya" nilai={statistik.surat_saya} href={route('surat.index')} />
                            <KartuStatistik judul="Surat Sedang Berjalan" nilai={statistik.surat_saya_berjalan} href={route('surat.index')} />
                            <KartuStatistik judul="Pengaduan Saya" nilai={statistik.pengaduan_saya} href={route('pengaduan.index')} />
                            <KartuStatistik judul="Pengaduan Terbuka" nilai={statistik.pengaduan_saya_terbuka} href={route('pengaduan.index')} />
                        </div>
                    )}

                    <div className="mt-8 rounded-lg bg-white p-5 shadow-sm">
                        <div className="flex items-center justify-between">
                            <h3 className="font-semibold text-gray-900">
                                {adalahStaf ? 'Pengajuan Surat Terbaru' : 'Surat Terbaru Saya'}
                            </h3>
                            <Link href={route('surat.create')} className="text-sm font-medium text-emerald-700">
                                + Ajukan Surat
                            </Link>
                        </div>
                        {surat_terbaru.length === 0 ? (
                            <p className="mt-3 text-sm text-gray-500">Belum ada pengajuan surat.</p>
                        ) : (
                            <ul className="mt-3 divide-y">
                                {surat_terbaru.map((surat) => (
                                    <li key={surat.id} className="flex items-center justify-between py-2">
                                        <Link href={route('surat.show', surat.id)} className="text-sm text-gray-800 hover:underline">
                                            {LABEL_JENIS[surat.jenis] || surat.jenis}
                                            {surat.warga ? ` — ${surat.warga.nama}` : ''}
                                            {surat.nomor_surat ? ` (${surat.nomor_surat})` : ''}
                                        </Link>
                                        <span className="rounded bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">
                                            {LABEL_STATUS[surat.status] || surat.status}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
