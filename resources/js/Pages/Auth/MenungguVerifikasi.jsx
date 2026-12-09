import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link } from '@inertiajs/react';

export default function MenungguVerifikasi() {
    return (
        <GuestLayout>
            <Head title="Menunggu Verifikasi" />
            <div className="text-center">
                <h1 className="text-lg font-semibold text-gray-900">Akun Menunggu Verifikasi</h1>
                <p className="mt-3 text-sm text-gray-600">
                    Terima kasih sudah mendaftar. Akun Anda saat ini berstatus{' '}
                    <span className="font-semibold">menunggu verifikasi operator desa</span>. Operator akan
                    memeriksa data pendaftar dan mengaktifkan akun Anda. Silakan coba masuk kembali nanti,
                    atau hubungi kantor desa bila memerlukan bantuan.
                </p>
                <Link
                    href={route('logout')}
                    method="post"
                    as="button"
                    className="mt-6 inline-block rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700"
                >
                    Keluar
                </Link>
            </div>
        </GuestLayout>
    );
}
