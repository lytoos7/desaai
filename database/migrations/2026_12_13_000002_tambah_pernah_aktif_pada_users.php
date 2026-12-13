<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Membedakan akun yang belum pernah disetujui ("menunggu
            // verifikasi") dari akun yang pernah aktif lalu
            // dinonaktifkan ("nonaktif") pada halaman Pengguna.
            $table->boolean('pernah_aktif')->default(false)->after('aktif');
        });

        DB::table('users')->where('aktif', true)->update(['pernah_aktif' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('pernah_aktif');
        });
    }
};
