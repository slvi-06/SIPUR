<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Jalankan migration.
     *
     * Pakai raw SQL (bukan Schema::table()->change())
     * supaya TIDAK perlu install doctrine/dbal.
     *
     * Kolom aslinya: $table->string('kode_spj', 50)->unique()
     * — jadi panjangnya VARCHAR(50), dan constraint UNIQUE
     * yang sudah ada tetap dipertahankan (MODIFY tidak
     * menghapus index unique). MySQL memperbolehkan banyak
     * baris dengan value NULL pada kolom unique, jadi aman
     * walau banyak SPJ baru yang kode_spj-nya masih kosong.
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE spjs MODIFY kode_spj VARCHAR(50) NULL');
    }

    /**
     * Rollback migration.
     *
     * Balikin lagi ke NOT NULL kalau migration di-rollback.
     * PENTING: kalau pas di-rollback ternyata sudah ada
     * baris dengan kode_spj = NULL, statement ini akan
     * GAGAL (karena MySQL tidak mengizinkan constraint
     * NOT NULL sementara ada data NULL). Kalau itu terjadi,
     * isi dulu data yang NULL sebelum rollback, atau skip
     * rollback ini secara manual.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE spjs MODIFY kode_spj VARCHAR(50) NOT NULL');
    }
};