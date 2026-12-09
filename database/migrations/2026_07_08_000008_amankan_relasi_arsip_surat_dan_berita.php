<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Amankan arsip dari penghapusan berantai:
     * - surats.warga_id: cascadeOnDelete → restrictOnDelete. Arsip surat
     *   resmi desa tidak boleh lenyap hanya karena data warga dihapus;
     *   penghapusan warga yang masih memiliki arsip ditolak basis data
     *   (dan ditolak lebih dulu secara sopan oleh WargaController).
     * - beritas.user_id: cascadeOnDelete → nullable + nullOnDelete. Berita
     *   yang sudah terbit tetap tersimpan sebagai arsip desa walau akun
     *   penulisnya dihapus; kolom penulis menjadi null.
     */
    public function up(): void
    {
        Schema::table('surats', function (Blueprint $table) {
            $table->dropForeign(['warga_id']);
            $table->foreign('warga_id')->references('id')->on('wargas')->restrictOnDelete();
        });

        Schema::table('beritas', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreignId('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('surats', function (Blueprint $table) {
            $table->dropForeign(['warga_id']);
            $table->foreign('warga_id')->references('id')->on('wargas')->cascadeOnDelete();
        });

        Schema::table('beritas', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreignId('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
