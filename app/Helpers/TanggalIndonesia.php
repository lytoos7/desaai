<?php

namespace App\Helpers;

use Carbon\CarbonInterface;
use DateTimeInterface;

/**
 * Format tanggal Bahasa Indonesia (mis. "13 Desember 2026") dengan nama
 * bulan manual — tidak bergantung pada locale server, agar surat resmi
 * selalu tercetak sama di instalasi mana pun.
 */
class TanggalIndonesia
{
    /** @var array<int, string> */
    private const BULAN = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public static function format(CarbonInterface|DateTimeInterface|string|null $tanggal): string
    {
        if ($tanggal === null || $tanggal === '') {
            return '-';
        }

        if (is_string($tanggal)) {
            $tanggal = \Illuminate\Support\Carbon::parse($tanggal);
        }

        return sprintf(
            '%d %s %d',
            (int) $tanggal->format('j'),
            self::BULAN[(int) $tanggal->format('n')] ?? $tanggal->format('F'),
            (int) $tanggal->format('Y'),
        );
    }
}
