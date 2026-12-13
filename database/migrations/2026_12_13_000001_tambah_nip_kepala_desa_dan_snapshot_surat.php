<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('desas', function (Blueprint $table) {
            // NIP kepala desa untuk blok tanda tangan surat resmi
            // (ditampilkan di bawah nama bila terisi).
            $table->string('nip_kepala_desa', 50)->nullable()->after('nama_kepala_desa');
        });

        Schema::table('surats', function (Blueprint $table) {
            // Snapshot arsip: salinan data warga, kop desa, dan penanda
            // tangan pada saat surat SELESAI. Cetakan surat selesai
            // dirender dari snapshot ini agar perubahan data sesudahnya
            // (nama kades, alamat warga) tidak mengubah arsip resmi.
            $table->json('snapshot')->nullable()->after('tanggal_selesai');
        });

        // Slug berita unik PER DESA, bukan global: dua desa boleh
        // memiliki berita berjudul sama.
        Schema::table('beritas', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->unique(['desa_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::table('beritas', function (Blueprint $table) {
            $table->dropUnique(['desa_id', 'slug']);
            $table->unique(['slug']);
        });

        Schema::table('surats', function (Blueprint $table) {
            $table->dropColumn('snapshot');
        });

        Schema::table('desas', function (Blueprint $table) {
            $table->dropColumn('nip_kepala_desa');
        });
    }
};
