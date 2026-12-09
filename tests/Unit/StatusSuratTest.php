<?php

namespace Tests\Unit;

use App\Enums\StatusSurat;
use PHPUnit\Framework\TestCase;

class StatusSuratTest extends TestCase
{
    public function test_diajukan_boleh_pindah_ke_semua_status(): void
    {
        foreach (StatusSurat::cases() as $tujuan) {
            $this->assertTrue(
                StatusSurat::DIAJUKAN->bolehPindahKe($tujuan),
                'Diajukan harus boleh pindah ke '.$tujuan->value,
            );
        }
    }

    public function test_diproses_tidak_boleh_kembali_ke_diajukan(): void
    {
        $this->assertFalse(StatusSurat::DIPROSES->bolehPindahKe(StatusSurat::DIAJUKAN));
        $this->assertTrue(StatusSurat::DIPROSES->bolehPindahKe(StatusSurat::DIPROSES));
        $this->assertTrue(StatusSurat::DIPROSES->bolehPindahKe(StatusSurat::SELESAI));
        $this->assertTrue(StatusSurat::DIPROSES->bolehPindahKe(StatusSurat::DITOLAK));
    }

    public function test_status_akhir_terkunci_pada_dirinya_sendiri(): void
    {
        foreach ([StatusSurat::SELESAI, StatusSurat::DITOLAK] as $akhir) {
            foreach (StatusSurat::cases() as $tujuan) {
                $this->assertSame(
                    $akhir === $tujuan,
                    $akhir->bolehPindahKe($tujuan),
                    $akhir->value.' hanya boleh tetap di statusnya sendiri',
                );
            }
        }
    }

    public function test_label_dan_values_lengkap_untuk_semua_status(): void
    {
        $this->assertSame(
            ['diajukan', 'diproses', 'selesai', 'ditolak'],
            StatusSurat::values(),
        );

        foreach (StatusSurat::cases() as $status) {
            $this->assertNotSame('', $status->label());
        }
    }
}
