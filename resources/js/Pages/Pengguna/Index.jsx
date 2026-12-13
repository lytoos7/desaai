import Pagination from '@/Components/Pagination';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import TextInput from '@/Components/TextInput';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

function BarisPengguna({ pengguna, daftarRole, bisaUbahPeran, akunSendiri }) {
    const { data, setData, patch, processing, errors } = useForm({
        aktif: !!pengguna.aktif,
        role: pengguna.roles?.[0]?.name || 'warga',
    });

    // Baris yang tidak boleh diubah aktor (dari policy di server):
    // tampilkan peran sebagai badge read-only dan nonaktifkan semua
    // kontrol, alih-alih membiarkan klik yang berujung 403.
    const bolehDiubah = !!pengguna.boleh_diubah && !akunSendiri;

    // Teks penjelasan baris terkunci disesuaikan dengan peran target dan
    // hak aktor (selaras UserPolicy): akun super_admin hanya boleh disentuh
    // super_admin; akun staf yang dilihat operator hanya boleh diubah
    // Admin Desa; kasus terkunci lain dinyatakan apa adanya.
    const peranTarget = pengguna.roles?.[0]?.name || 'warga';
    const teksTerkunci =
        peranTarget === 'super_admin'
            ? 'Hanya dapat diubah Super Admin'
            : !bisaUbahPeran
              ? 'Hanya dapat diubah Admin Desa'
              : 'Tidak dapat diubah';

    return (
        <tr>
            <td className="px-4 py-3">
                <div className="font-medium text-gray-900">{pengguna.name}</div>
                <div className="text-xs text-gray-500">{pengguna.email}</div>
            </td>
            <td className="px-4 py-3">
                {bolehDiubah && bisaUbahPeran ? (
                    <>
                        <select
                            value={data.role}
                            onChange={(e) => setData('role', e.target.value)}
                            className="rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                            {daftarRole.map((role) => (
                                <option key={role.value} value={role.value}>
                                    {role.label}
                                </option>
                            ))}
                        </select>
                        {errors.role && <p className="mt-1 text-xs text-red-600">{errors.role}</p>}
                    </>
                ) : (
                    <span className="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">
                        {pengguna.label_peran || data.role}
                    </span>
                )}
            </td>
            <td className="px-4 py-3">
                <label className="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        checked={data.aktif}
                        onChange={(e) => setData('aktif', e.target.checked)}
                        disabled={!bolehDiubah}
                        className="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 disabled:opacity-50"
                    />
                    {data.aktif ? 'Aktif' : pengguna.pernah_aktif ? 'Nonaktif' : 'Menunggu verifikasi'}
                </label>
                {errors.aktif && <p className="mt-1 text-xs text-red-600">{errors.aktif}</p>}
            </td>
            <td className="px-4 py-3 text-right">
                {akunSendiri ? (
                    <span className="text-xs text-gray-400">Akun Anda</span>
                ) : bolehDiubah ? (
                    <button
                        onClick={() =>
                            patch(route('pengguna.update', pengguna.id), {
                                preserveScroll: true,
                                // Server menolak (mis. super admin terakhir):
                                // kembalikan kontrol ke keadaan server agar
                                // tampilan tidak berbohong soal status akun.
                                onSuccess: (page) => {
                                    if (page.props.flash?.error) {
                                        setData({
                                            aktif: !!pengguna.aktif,
                                            role: pengguna.roles?.[0]?.name || 'warga',
                                        });
                                    }
                                },
                                onError: () =>
                                    setData({
                                        aktif: !!pengguna.aktif,
                                        role: pengguna.roles?.[0]?.name || 'warga',
                                    }),
                            })
                        }
                        disabled={processing}
                        className="rounded-md bg-emerald-600 px-3 py-1.5 text-sm font-medium text-white disabled:opacity-50"
                    >
                        Simpan
                    </button>
                ) : (
                    <span className="text-xs text-gray-400">{teksTerkunci}</span>
                )}
            </td>
        </tr>
    );
}

export default function Index({ penggunas, daftarRole, bisaUbahPeran, cari, statusFilter }) {
    const akunSaya = usePage().props.auth.user;
    const [kata, setKata] = useState(cari || '');

    const terapkan = (status) => {
        router.get(
            route('pengguna.index'),
            { cari: kata || undefined, status: status || undefined },
            { preserveState: true },
        );
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">Pengguna</h2>}>
            <Head title="Pengguna" />
            <div className="py-8">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <p className="text-sm text-gray-600">
                        Aktifkan akun warga yang baru mendaftar
                        {bisaUbahPeran ? ' dan atur peran pengguna' : ''} di sini. Akun yang belum
                        aktif tidak dapat memakai layanan.
                        {!bisaUbahPeran &&
                            ' Sebagai operator, Anda hanya dapat mengaktifkan/menonaktifkan akun warga — perubahan peran dilakukan oleh Admin Desa.'}
                    </p>
                    <form
                        className="mt-4 flex flex-wrap items-center gap-2"
                        onSubmit={(e) => {
                            e.preventDefault();
                            terapkan(statusFilter);
                        }}
                    >
                        <TextInput
                            value={kata}
                            onChange={(e) => setKata(e.target.value)}
                            placeholder="Cari nama atau email…"
                        />
                        <button className="rounded-md bg-gray-800 px-3 py-2 text-sm font-medium text-white">
                            Cari
                        </button>
                        {[
                            ['', 'Semua'],
                            ['menunggu', 'Menunggu verifikasi'],
                            ['nonaktif', 'Nonaktif'],
                            ['aktif', 'Aktif'],
                        ].map(([nilai, label]) => (
                            <button
                                key={nilai || 'semua'}
                                type="button"
                                onClick={() => terapkan(nilai)}
                                className={`rounded-md px-3 py-1.5 text-sm font-medium ${(statusFilter || '') === nilai ? 'bg-emerald-600 text-white' : 'bg-white text-gray-700'}`}
                            >
                                {label}
                            </button>
                        ))}
                    </form>
                    <div className="mt-4 overflow-x-auto rounded-lg bg-white shadow-sm">
                        <table className="min-w-full divide-y text-sm">
                            <thead className="bg-gray-50 text-left text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Pengguna</th>
                                    <th className="px-4 py-3">Peran</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3"></th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {penggunas.data.map((pengguna) => (
                                    <BarisPengguna
                                        key={pengguna.id}
                                        pengguna={pengguna}
                                        daftarRole={daftarRole}
                                        bisaUbahPeran={bisaUbahPeran}
                                        akunSendiri={pengguna.id === akunSaya?.id}
                                    />
                                ))}
                                {penggunas.data.length === 0 && (
                                    <tr>
                                        <td colSpan="4" className="px-4 py-6 text-center text-gray-500">
                                            Belum ada pengguna.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination paginator={penggunas} />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
