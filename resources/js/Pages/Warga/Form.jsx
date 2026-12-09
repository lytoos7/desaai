import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { Link } from '@inertiajs/react';

export default function WargaForm({ data, setData, errors, processing, submit, submitLabel, akunTersedia = [] }) {
    const field = (id, label, props = {}) => (
        <div>
            <InputLabel htmlFor={id} value={label} />
            <TextInput
                id={id}
                value={data[id] ?? ''}
                onChange={(e) => setData(id, e.target.value)}
                className="mt-1 block w-full"
                {...props}
            />
            <InputError message={errors[id]} className="mt-2" />
        </div>
    );

    const select = (id, label, options) => (
        <div>
            <InputLabel htmlFor={id} value={label} />
            <select
                id={id}
                value={data[id] ?? ''}
                onChange={(e) => setData(id, e.target.value)}
                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
            >
                {options.map(([value, text]) => (
                    <option key={value} value={value}>
                        {text}
                    </option>
                ))}
            </select>
            <InputError message={errors[id]} className="mt-2" />
        </div>
    );

    return (
        <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
            {field('nama', 'Nama Lengkap')}
            {field('nik', 'NIK (16 digit)')}
            {field('nomor_kk', 'Nomor KK (16 digit)')}
            {select('jenis_kelamin', 'Jenis Kelamin', [
                ['laki-laki', 'Laki-laki'],
                ['perempuan', 'Perempuan'],
            ])}
            {field('tempat_lahir', 'Tempat Lahir')}
            {field('tanggal_lahir', 'Tanggal Lahir', { type: 'date' })}
            <div className="sm:col-span-2">{field('alamat', 'Alamat')}</div>
            {field('rt', 'RT')}
            {field('rw', 'RW')}
            {field('dusun', 'Dusun')}
            {field('agama', 'Agama')}
            {select('status_perkawinan', 'Status Perkawinan', [
                ['', '—'],
                ['belum_kawin', 'Belum Kawin'],
                ['kawin', 'Kawin'],
                ['cerai_hidup', 'Cerai Hidup'],
                ['cerai_mati', 'Cerai Mati'],
            ])}
            {field('pekerjaan', 'Pekerjaan')}
            {select('status', 'Status Kependudukan', [
                ['aktif', 'Aktif'],
                ['pindah', 'Pindah'],
                ['meninggal', 'Meninggal'],
            ])}
            <div className="sm:col-span-2">
                <InputLabel htmlFor="user_id" value="Akun Pengguna Terhubung" />
                <select
                    id="user_id"
                    value={data.user_id ?? ''}
                    onChange={(e) => setData('user_id', e.target.value)}
                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                >
                    <option value="">— Tidak terhubung —</option>
                    {akunTersedia.map((akun) => (
                        <option key={akun.id} value={akun.id}>
                            {akun.name} ({akun.email})
                        </option>
                    ))}
                </select>
                <p className="mt-1 text-xs text-gray-500">
                    Hubungkan data warga ini dengan akun login miliknya agar warga dapat mengajukan
                    surat atas namanya sendiri. Satu akun hanya dapat terhubung ke satu data warga.
                </p>
                <InputError message={errors.user_id} className="mt-2" />
            </div>
            <div className="flex items-center gap-3 sm:col-span-2">
                <PrimaryButton disabled={processing}>{submitLabel}</PrimaryButton>
                <Link href={route('warga.index')} className="text-sm text-gray-600 hover:underline">
                    Batal
                </Link>
            </div>
        </form>
    );
}
