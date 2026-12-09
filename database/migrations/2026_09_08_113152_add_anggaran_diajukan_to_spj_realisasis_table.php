<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom ini menyimpan "Anggaran Diajukan" per baris realisasi
     * (sesuai perubahan form SPJ sebelumnya). Dipakai untuk menghitung
     * batang hijau (total anggaran yang diajukan dari semua SPJ) di
     * grafik dashboard.
     */
    public function up(): void
    {
        Schema::table('spj_realisasis', function (Blueprint $table) {
            if (! Schema::hasColumn('spj_realisasis', 'anggaran_diajukan')) {
                $table->decimal('anggaran_diajukan', 18, 2)
                    ->default(0)
                    ->after('uraian');
            }
        });
    }

    public function down(): void
    {
        Schema::table('spj_realisasis', function (Blueprint $table) {
            if (Schema::hasColumn('spj_realisasis', 'anggaran_diajukan')) {
                $table->dropColumn('anggaran_diajukan');
            }
        });
    }
};