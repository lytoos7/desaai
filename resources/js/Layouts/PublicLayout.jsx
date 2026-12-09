import ApplicationLogo from '@/Components/ApplicationLogo';
import { Link, usePage } from '@inertiajs/react';

export default function PublicLayout({ desa, children }) {
    const user = usePage().props.auth.user;
    const namaDesa = desa?.nama_desa || 'DesaAI';

    return (
        <div className="min-h-screen bg-gray-50">
            <header className="bg-white shadow-sm">
                <div className="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
                    <Link href={route('home')} className="flex items-center gap-3">
                        {desa?.logo ? (
                            <img src={desa.logo} alt={`Logo Desa ${namaDesa}`} className="h-10 w-auto" />
                        ) : (
                            <ApplicationLogo className="h-10 w-auto fill-current text-emerald-700" />
                        )}
                        <div>
                            <div className="text-lg font-bold leading-tight text-gray-900">
                                Desa {namaDesa}
                            </div>
                            <div className="text-xs text-gray-500">
                                {desa
                                    ? `Kec. ${desa.kecamatan}, Kab. ${desa.kabupaten}`
                                    : 'Layanan Desa Digital'}
                            </div>
                        </div>
                    </Link>
                    <nav className="flex items-center gap-4 text-sm font-medium">
                        <Link href={route('home')} className="text-gray-600 hover:text-emerald-700">
                            Beranda
                        </Link>
                        <Link
                            href={route('publik.berita.index')}
                            className="hidden text-gray-600 hover:text-emerald-700 sm:inline"
                        >
                            Berita
                        </Link>
                        <Link
                            href={route('publik.umkm.index')}
                            className="hidden text-gray-600 hover:text-emerald-700 sm:inline"
                        >
                            UMKM
                        </Link>
                        {user ? (
                            <Link
                                href={route('dashboard')}
                                className="rounded-md bg-emerald-600 px-3 py-2 text-white hover:bg-emerald-700"
                            >
                                Dashboard
                            </Link>
                        ) : (
                            <>
                                <Link href={route('login')} className="text-gray-600 hover:text-emerald-700">
                                    Masuk
                                </Link>
                                <Link
                                    href={route('register')}
                                    className="rounded-md bg-emerald-600 px-3 py-2 text-white hover:bg-emerald-700"
                                >
                                    Daftar
                                </Link>
                            </>
                        )}
                    </nav>
                </div>
                {/* Baris navigasi kedua khusus mobile: tautan Berita & UMKM
                    di baris utama disembunyikan pada layar kecil. */}
                <nav className="flex items-center gap-4 border-t px-4 py-2 text-sm font-medium sm:hidden">
                    <Link href={route('home')} className="text-gray-600 hover:text-emerald-700">
                        Beranda
                    </Link>
                    <Link href={route('publik.berita.index')} className="text-gray-600 hover:text-emerald-700">
                        Berita
                    </Link>
                    <Link href={route('publik.umkm.index')} className="text-gray-600 hover:text-emerald-700">
                        UMKM
                    </Link>
                </nav>
            </header>

            <main>{children}</main>

            <footer className="mt-12 border-t bg-white">
                <div className="mx-auto max-w-7xl px-4 py-6 text-sm text-gray-500 sm:px-6 lg:px-8">
                    <p className="font-semibold text-gray-700">Pemerintah Desa {namaDesa}</p>
                    {desa && <p>{desa.alamat}</p>}
                    {desa && (
                        <p>
                            {desa.telepon} {desa.email ? `• ${desa.email}` : ''}
                            {desa.website ? (
                                <>
                                    {' • '}
                                    <a href={desa.website} className="text-emerald-700 hover:underline" target="_blank" rel="noreferrer">
                                        {desa.website}
                                    </a>
                                </>
                            ) : (
                                ''
                            )}
                        </p>
                    )}
                    <p className="mt-2 text-xs">Diberdayakan oleh DesaAI — aplikasi layanan desa digital.</p>
                </div>
            </footer>
        </div>
    );
}
