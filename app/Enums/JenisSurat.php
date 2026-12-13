<?php

namespace App\Enums;

enum JenisSurat: string
{
    case DOMISILI = 'domisili';
    case USAHA = 'usaha';
    case TIDAK_MAMPU = 'tidak_mampu';
    case KELAHIRAN = 'kelahiran';
    case KEMATIAN = 'kematian';
    case PENGANTAR_KTP = 'pengantar_ktp';
    case PENGANTAR_KK = 'pengantar_kk';

    public function label(): string
    {
        return match ($this) {
            self::DOMISILI => 'Surat Keterangan Domisili',
            self::USAHA => 'Surat Keterangan Usaha',
            self::TIDAK_MAMPU => 'Surat Keterangan Tidak Mampu',
            self::KELAHIRAN => 'Surat Keterangan Kelahiran',
            self::KEMATIAN => 'Surat Keterangan Kematian',
            self::PENGANTAR_KTP => 'Surat Pengantar KTP',
            self::PENGANTAR_KK => 'Surat Pengantar KK',
        };
    }

    /**
     * Kode klasifikasi arsip surat (pola tata naskah desa). Peta ini
     * adalah bawaan yang masuk akal — desa dapat mengubahnya di sini
     * mengikuti pedoman kearsipan kabupaten masing-masing.
     */
    public function kodeKlasifikasi(): string
    {
        return match ($this) {
            self::DOMISILI, self::PENGANTAR_KTP, self::PENGANTAR_KK => '470',
            self::TIDAK_MAMPU => '460',
            self::USAHA => '510',
            self::KELAHIRAN, self::KEMATIAN => '474',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $jenis) => $jenis->value, self::cases());
    }

    /**
     * Daftar untuk pilihan di formulir: value => label.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $jenis) {
            $options[$jenis->value] = $jenis->label();
        }

        return $options;
    }
}
