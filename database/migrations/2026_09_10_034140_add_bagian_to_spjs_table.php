<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom 'bagian' di tabel spjs.
     * Menyimpan Bagian pengaju SPJ pada saat pengajuan dibuat,
     * terpisah dari kolom 'bagian' milik User (supaya riwayat
     * tetap akurat walau bagian user berubah di kemudian hari).
     */
    public function up(): void
    {
        Schema::table('spjs', function (Blueprint $table) {
            $table->string('bagian')->nullable()->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('spjs', function (Blueprint $table) {
            $table->dropColumn('bagian');
        });
    }
};