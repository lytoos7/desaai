<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu akun pengguna hanya boleh tertaut ke satu data warga —
     * ditegakkan juga di level basis data (constraint unique), bukan
     * hanya validasi formulir. Nilai NULL (warga belum tertaut) tetap
     * boleh berulang.
     */
    public function up(): void
    {
        Schema::table('wargas', function (Blueprint $table) {
            $table->unique(['user_id']);
        });
    }

    public function down(): void
    {
        Schema::table('wargas', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
        });
    }
};
