<?php

namespace App\Helpers;

use Illuminate\Database\Eloquent\Builder;

/**
 * Pencarian LIKE yang aman lintas SQLite/MySQL/PostgreSQL.
 *
 * Karakter %, _ dan ! dari masukan pengguna di-escape dengan "!"
 * sebagai karakter escape eksplisit (klausa ESCAPE '!'), karena
 * backslash bukan escape bawaan SQLite sehingga pencarian literal
 * %/_ tidak akan cocok di sana. Nama kolom selalu harfiah dari kode
 * (bukan masukan pengguna), nilai pencarian terikat sebagai parameter.
 */
class LikeAman
{
    /**
     * Tambahkan syarat "(kolom1 LIKE ? OR kolom2 LIKE ?)" ke query.
     *
     * @param  Builder<*>  $query
     * @param  list<string>  $kolom
     */
    public static function cari(Builder $query, array $kolom, string $kata): void
    {
        // Escape manual dengan "!" (addcslashes selalu memakai
        // backslash, yang bukan escape bawaan SQLite).
        $aman = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $kata);
        $pola = "%{$aman}%";

        // LIKE PostgreSQL sensitif huruf besar/kecil (beda dengan
        // SQLite/MySQL), jadi di sana pakai ILIKE agar pencarian
        // "budi" tetap menemukan "Budi".
        $operator = $query->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';

        $query->where(function (Builder $q) use ($kolom, $pola, $operator) {
            foreach ($kolom as $i => $namaKolom) {
                $metode = $i === 0 ? 'whereRaw' : 'orWhereRaw';
                $q->{$metode}("{$namaKolom} {$operator} ? ESCAPE '!'", [$pola]);
            }
        });
    }
}
