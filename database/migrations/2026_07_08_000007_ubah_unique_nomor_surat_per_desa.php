<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nomor surat unik per desa, bukan global: setiap desa menerbitkan
     * urutan nomornya sendiri, sehingga constraint gabungan
     * (desa_id, nomor_surat) adalah pengaman yang tepat.
     */
    public function up(): void
    {
        Schema::table('surats', function (Blueprint $table) {
            $table->dropUnique(['nomor_surat']);
            $table->unique(['desa_id', 'nomor_surat']);
        });
    }

    public function down(): void
    {
        Schema::table('surats', function (Blueprint $table) {
            $table->dropUnique(['desa_id', 'nomor_surat']);
            $table->unique(['nomor_surat']);
        });
    }
};
