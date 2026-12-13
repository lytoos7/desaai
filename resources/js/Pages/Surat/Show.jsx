import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import { Head, Link, useForm } from '@inertiajs/react';

const LABEL_JENIS = {
    domisili: 'Surat Keterangan Domisili',
    usaha: 'Surat Keterangan Usaha',
    tidak_mampu: 'Surat Keterangan Tidak Mampu',
    kelahiran: 'Surat Keterangan Kelahiran',
    kematian: 'Surat Keterangan Kematian',
    pengantar_ktp: 'Surat Pengantar KTP',
    pengantar_kk: 'Surat Pengantar KK',
};
const LABEL_STATUS = { diajukan: 'Diajukan', diproses: 'Diproses', selesai: 'Selesai', ditolak: 'Ditolak' };

export default function Show({ surat, adalahStaf, transisiStatus = [] }) {
    const { data, setData, patch, processing, errors } = useForm({
        status: surat.status,
        catatan_operator: surat.catatan_operator || '',
    });

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">Detail Surat</h2>}>
            <Head title="Detail Surat" />
            <div className="py-8">
                <div className="mx-auto max-w-3xl space-y-4 px-4 sm:px-6 lg:px-8">
                    <div className="rounded-lg bg-white p-6 shadow-sm">
                        <div className="flex items-start justify-between">
                            <div>
                                <h3 className="text-lg font-semibold text-gray-900">{LABEL_JENIS[surat.jenis] || surat.jenis}</h3>
                                <p className="text-sm text-gray-500">
                                    Diajukan {new Date(surat.created_at).toLocaleDateString('id-ID')} oleh{' '}
                                    {surat.pengaju?.name || 'Akun terhapus'}
                                </p>
                            </div>
                            <span className="rounded bg-gray-100 px-2 py-1 text-xs font-medium text-gray-700">
                                {LABEL_STATUS[surat.status]}
                            </span>
                        </div>
                        <dl className="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                            <div>
                                <dt className="text-gray-500">Nama Warga</dt>
                                <dd className="font-medium">{surat.warga?.nama}</dd>
                            </div>
                            <div>
                                <dt className="text-gray-500">NIK</dt>
                                <dd className="font-medium">{surat.warga?.nik}</dd>
                            </div>
                            <div>
                                <dt className="text-gray-500">Keperluan</dt>
                                <dd className="font-medium">{surat.keperluan}</dd>
                            </div>
                            <div>
                                <dt className="text-gray-500">Nomor Surat</dt>
                                <dd className="font-medium">{surat.nomor_surat || '—'}</dd>
                            </div>
                            {surat.keterangan && (
                                <div className="sm:col-span-2">
                                    <dt className="text-gray-500">Keterangan</dt>
                                    <dd>{surat.keterangan}</dd>
                                </div>
                            )}
                            {surat.catatan_operator && (
                                <div className="sm:col-span-2">
                                    <dt className="text-gray-500">Catatan Operator</dt>
                                    <dd>{surat.catatan_operator}</dd>
                                </div>
                            )}
                            {surat.petugas && (
                                <div>
                                    <dt className="text-gray-500">Diproses oleh</dt>
                                    <dd className="font-medium">{surat.petugas.name}</dd>
                                </div>
                            )}
                        </dl>

                        {surat.status === 'selesai' && (
                            <a
                                href={route('surat.cetak', surat.id)}
                                target="_blank"
                                rel="noreferrer"
                                className="mt-5 inline-block rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
                            >
                                Cetak Surat
                            </a>
                        )}
                    </div>

                    {adalahStaf && transisiStatus.length === 0 && (
                        <div className="rounded-lg bg-white p-6 shadow-sm">
                            <h3 className="font-semibold text-gray-900">Proses Pengajuan</h3>
                            <p className="mt-2 text-sm text-gray-600">
                                Surat ini sudah berstatus akhir ({LABEL_STATUS[surat.status]}) dan
                                tidak dapat diubah lagi.
                            </p>
                        </div>
                    )}

                    {adalahStaf && transisiStatus.length > 0 && (
                        <div className="rounded-lg bg-white p-6 shadow-sm">
                            <h3 className="font-semibold text-gray-900">Proses Pengajuan</h3>
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    patch(route('surat.status', surat.id));
                                }}
                                className="mt-4 space-y-4"
                            >
                                <div>
                                    <InputLabel htmlFor="status" value="Status" />
                                    <select
                                        id="status"
                                        value={data.status}
                                        onChange={(e) => setData('status', e.target.value)}
                                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                    >
                                        <option value={surat.status}>
                                            {LABEL_STATUS[surat.status]} (saat ini)
                                        </option>
                                        {transisiStatus.map((opsi) => (
                                            <option key={opsi.value} value={opsi.value}>
                                                {opsi.label}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.status} className="mt-2" />
                                </div>
                                <div>
                                    <InputLabel htmlFor="catatan_operator" value="Catatan Operator" />
                                    <textarea
                                        id="catatan_operator"
                                        value={data.catatan_operator}
                                        onChange={(e) => setData('catatan_operator', e.target.value)}
                                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                        rows="3"
                                    />
                                    <InputError message={errors.catatan_operator} className="mt-2" />
                                </div>
                                <PrimaryButton disabled={processing}>Simpan Status</PrimaryButton>
                            </form>
                        </div>
                    )}

                    <Link href={route('surat.index')} className="text-sm text-gray-600 hover:underline">
                        ← Kembali ke daftar surat
                    </Link>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
