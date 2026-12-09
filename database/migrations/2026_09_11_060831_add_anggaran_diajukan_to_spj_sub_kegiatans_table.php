<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
    |--------------------------------------------------------------------------
    | UP
    |--------------------------------------------------------------------------
    |
    | Sebelum ini, tabel spj_sub_kegiatans cuma pivot polos
    | (spj_id, sub_kegiatan_id) tanpa tempat menyimpan nominal
    | "Pagu Diajukan" per SPJ. Akibatnya nilai yang diisi user di
    | form pengajuan (sub_kegiatans[i][anggaran_diajukan]) tidak
    | pernah tersimpan kemanapun.
    |
    | anggaran_diajukan sengaja ditaruh di PIVOT (bukan di
    | sub_kegiatans langsung), karena 1 Sub Kegiatan (master) bisa
    | dipakai berulang oleh SPJ yang berbeda-beda dengan nominal
    | diajukan yang berbeda pula tiap pengajuan.
    |
    */

    public function up(): void
    {
        Schema::table('spj_sub_kegiatans', function (Blueprint $table) {
            $table->decimal('anggaran_diajukan', 20, 2)
                ->nullable()
                ->default(0)
                ->after('sub_kegiatan_id');
        });
    }

    public function down(): void
    {
        Schema::table('spj_sub_kegiatans', function (Blueprint $table) {
            $table->dropColumn('anggaran_diajukan');
        });
    }
};