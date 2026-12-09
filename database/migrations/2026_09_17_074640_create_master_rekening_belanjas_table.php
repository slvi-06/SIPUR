<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_rekening_belanjas', function (Blueprint $table) {
            $table->id();

            $table->string('kode_rekening', 100)->unique();
            $table->string('uraian', 500);

            // opsional: kalau mau kaitkan ke sub kegiatan tertentu
            // (boleh dihapus kalau kode rekening ini generic, tidak terikat sub kegiatan)
            $table->foreignId('sub_kegiatan_id')
                ->nullable()
                ->constrained('sub_kegiatans')
                ->nullOnDelete();

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_rekening_belanjas');
    }
};