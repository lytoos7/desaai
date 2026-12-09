import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { Head, Link, useForm, usePage } from '@inertiajs/react';

export default function Create({ jenisSurat, adalahStaf, wargaSaya, daftarWarga }) {
    const flash = usePage().props.flash;
    const { data, setData, post, processing, errors } = useForm({
        jenis: 'domisili',
        keperluan: '',
        keterangan: '',
        warga_id: '',
    });

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">Ajukan Surat</h2>}>
            <Head title="Ajukan Surat" />
            <div className="py-8">
                <div className="mx-auto max-w-2xl rounded-lg bg-white p-6 shadow-sm sm:px-6 lg:px-8">
                    {!adalahStaf && !wargaSaya && (
                        <div className="mb-4 rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            Akun Anda belum terhubung dengan data kependudukan, sehingga pengajuan akan ditolak
                            sistem. Silakan hubungi operator desa untuk menghubungkan akun Anda terlebih dahulu.
                        </div>
                    )}
                    {flash?.error && (
                        <div className="mb-4 rounded-md bg-red-50 px-4 py-3 text-sm text-red-800">{flash.error}</div>
                    )}
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            post(route('surat.store'));
                        }}
                        className="space-y-4"
                    >
                        {adalahStaf ? (
                            <div>
                                <InputLabel htmlFor="warga_id" value="Warga Pemohon" />
                                <select
                                    id="warga_id"
                                    value={data.warga_id}
                                    onChange={(e) => setData('warga_id', e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                >
                                    <option value="">— Pilih warga —</option>
                                    {daftarWarga.map((warga) => (
                                        <option key={warga.id} value={warga.id}>
                                            {warga.nama} ({warga.nik})
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.warga_id} className="mt-2" />
                            </div>
                        ) : (
                            wargaSaya && (
                                <p className="text-sm text-gray-600">
                                    Mengajukan sebagai <span className="font-semibold">{wargaSaya.nama}</span> (NIK{' '}
                                    {wargaSaya.nik})
                                </p>
                            )
                        )}

                        <div>
                            <InputLabel htmlFor="jenis" value="Jenis Surat" />
                            <select
                                id="jenis"
                                value={data.jenis}
                                onChange={(e) => setData('jenis', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            >
                                {Object.entries(jenisSurat).map(([value, label]) => (
                                    <option key={value} value={value}>
                                        {label}
                                    </option>
                                ))}
                            </select>
                            <InputError message={errors.jenis} className="mt-2" />
                        </div>

                        <div>
                            <InputLabel htmlFor="keperluan" value="Keperluan" />
                            <TextInput
                                id="keperluan"
                                value={data.keperluan}
                                onChange={(e) => setData('keperluan', e.target.value)}
                                className="mt-1 block w-full"
                                placeholder="cth. Persyaratan melamar pekerjaan"
                            />
                            <InputError message={errors.keperluan} className="mt-2" />
                        </div>

                        <div>
                            <InputLabel htmlFor="keterangan" value="Keterangan Tambahan (opsional)" />
                            <textarea
                                id="keterangan"
                                value={data.keterangan}
                                onChange={(e) => setData('keterangan', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                rows="3"
                            />
                            <InputError message={errors.keterangan} className="mt-2" />
                        </div>

                        <div className="flex items-center gap-3">
                            <PrimaryButton disabled={processing}>Kirim Pengajuan</PrimaryButton>
                            <Link href={route('surat.index')} className="text-sm text-gray-600 hover:underline">
                                Batal
                            </Link>
                        </div>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
