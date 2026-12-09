<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| TAMBAH 'bagian_id' DI TABEL spjs
|--------------------------------------------------------------------------
|
| Kolom 'bagian' (string) yang sudah ada TETAP dipertahankan sebagai
| "snapshot" nama bagian pengaju pada saat SPJ dibuat (untuk riwayat/
| laporan, supaya tidak berubah walau bagian user berubah nanti).
|
| Kolom 'bagian_id' ini yang dipakai untuk FILTER hak akses
| (query "SPJ milik bagian saya"), karena lebih andal dibanding
| mencocokkan string.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spjs', function (Blueprint $table) {

            if (!Schema::hasColumn('spjs', 'bagian_id')) {
                $table->foreignId('bagian_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('bagians')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('spjs', function (Blueprint $table) {

            if (Schema::hasColumn('spjs', 'bagian_id')) {
                $table->dropConstrainedForeignId('bagian_id');
            }
        });
    }
};
