<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sub_kegiatans', function (Blueprint $table) {

            // Kalau kolom kode_sub_kegiatan masih ada,
            // kita hapus karena sekarang menggunakan kolom "kode".
            if (Schema::hasColumn('sub_kegiatans', 'kode_sub_kegiatan')) {
                $table->dropColumn('kode_sub_kegiatan');
            }

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sub_kegiatans', function (Blueprint $table) {

            $table->string('kode_sub_kegiatan')
                ->nullable()
                ->after('kegiatan_id');

        });
    }
};