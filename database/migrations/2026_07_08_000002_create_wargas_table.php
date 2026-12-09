<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wargas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('desa_id')->constrained('desas')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama');
            $table->string('nik', 16);
            $table->string('nomor_kk', 16)->nullable();
            $table->string('jenis_kelamin', 20)->default('laki-laki');
            $table->string('tempat_lahir')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->text('alamat');
            $table->string('rt', 3)->default('001');
            $table->string('rw', 3)->default('001');
            $table->string('dusun')->nullable();
            $table->string('agama')->nullable();
            $table->string('status_perkawinan')->nullable();
            $table->string('pekerjaan')->nullable();
            $table->string('status')->default('aktif');
            $table->timestamps();

            $table->unique(['desa_id', 'nik']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wargas');
    }
};
