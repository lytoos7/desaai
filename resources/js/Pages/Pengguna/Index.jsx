import Pagination from '@/Components/Pagination';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm, usePage } from '@inertiajs/react';

function BarisPengguna({ pengguna, daftarRole, bisaUbahPeran, akunSendiri }) {
    const { data, setData, patch, processing } = useForm({
        aktif: !!pengguna.aktif,
        role: pengguna.roles?.[0]?.name || 'warga',
    });

    return (
        <tr>
            <td className="px-4 py-3">
                <div className="font-medium text-gray-900">{pengguna.name}</div>
                <div className="text-xs text-gray-500">{pengguna.email}</div>
            </td>
            <td className="px-4 py-3">
                <select
                    value={data.role}
                    onChange={(e) => setData('role', e.target.value)}
                    disabled={!bisaUbahPeran || akunSendiri}
                    className="rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500 disabled:bg-gray-100 disabled:text-gray-500"
                >
                    {daftarRole.map((role) => (
                        <option key={role.value} value={role.value}>
                            {role.label}
                        </option>
                    ))}
                </select>
            </td>
            <td className="px-4 py-3">
                <label className="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        checked={data.aktif}
                        onChange={(e) => setData('aktif', e.target.checked)}
                        disabled={akunSendiri}
                        className="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500"
                    />
                    {data.aktif ? 'Aktif' : 'Menunggu verifikasi'}
                </label>
            </td>
            <td className="px-4 py-3 text-right">
                {akunSendiri ? (
                    <span className="text-xs text-gray-400">Akun Anda</span>
                ) : (
                    <button
                        onClick={() =>
                            patch(route('pengguna.update', pengguna.id), { preserveScroll: true })
                        }
                        disabled={processing}
                        className="rounded-md bg-emerald-600 px-3 py-1.5 text-sm font-medium text-white disabled:opacity-50"
                    >
                        Simpan
                    </button>
                )}
            </td>
        </tr>
    );
}

export default function Index({ penggunas, daftarRole, bisaUbahPeran }) {
    const akunSaya = usePage().props.auth.user;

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
