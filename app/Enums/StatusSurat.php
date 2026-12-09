<?php

namespace App\Enums;

enum StatusSurat: string
{
    case DIAJUKAN = 'diajukan';
    case DIPROSES = 'diproses';
    case SELESAI = 'selesai';
    case DITOLAK = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::DIAJUKAN => 'Diajukan',
            self::DIPROSES => 'Diproses',
            self::SELESAI => 'Selesai',
            self::DITOLAK => 'Ditolak',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $status) => $status->value, self::cases());
    }

    /**
     * Status yang boleh dituju dari status ini. Status akhir (selesai,
     * ditolak) tidak dapat dibuka kembali agar nomor surat dan tanggal
     * selesai yang sudah terbit tetap konsisten.
     *
     * @return array<int, self>
     */
    public function transisiBerikutnya(): array
    {
        return match ($this) {
            self::DIAJUKAN => [self::DIAJUKAN, self::DIPROSES, self::SELESAI, self::DITOLAK],
            self::DIPROSES => [self::DIPROSES, self::SELESAI, self::DITOLAK],
            self::SELESAI => [self::SELESAI],
            self::DITOLAK => [self::DITOLAK],
        };
    }

    /** Apakah perpindahan ke status lain ini diizinkan? */
    public function bolehPindahKe(self $tujuan): bool
    {
        return in_array($tujuan, $this->transisiBerikutnya(), true);
    }
}
