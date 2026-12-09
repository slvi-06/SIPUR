<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spj_uraian_belanjas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('spj_id')
                ->constrained('spjs')
                ->cascadeOnDelete();

            $table->foreignId('spj_sub_kegiatan_id')
                ->constrained('spj_sub_kegiatans')
                ->cascadeOnDelete();

            $table->string('kode_rekening', 100)->nullable();
            $table->string('uraian', 500);

            $table->decimal('anggaran', 20, 2)->default(0);
            $table->decimal('akumulasi_spd_sebelumnya', 20, 2)->default(0);
            $table->decimal('jumlah_spd_periode_ini', 20, 2)->default(0);
            $table->decimal('sisa_anggaran', 20, 2)->default(0);

            $table->timestamps();

            $table->index(['spj_id', 'spj_sub_kegiatan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spj_uraian_belanjas');
    }
};
