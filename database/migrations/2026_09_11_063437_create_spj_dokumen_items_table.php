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
    | Menyimpan hasil checklist dokumen yang dicentang PENGAJU per Sub
    | Kegiatan (mis. "Kwitansi: ada", "Faktur Pajak: belum, catatan:
    | menyusul"). Ini beda dengan `spj_dokumens.status` yang isinya
    | verdict ADMIN (lengkap/tidak_lengkap) untuk Sub Kegiatan itu
    | secara keseluruhan — jadi ditaruh sebagai anak dari spj_dokumens,
    | bukan menimpa kolom yang sudah ada.
    |
    | master_dokumen_id nullable: null berarti baris "Dokumen lain di
    | luar daftar" yang namanya user ketik manual (nama_dokumen diisi
    | dari input dokumen_lainnya_keterangan).
    |
    */

    public function up(): void
    {
        Schema::create('spj_dokumen_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('spj_dokumen_id')
                ->constrained('spj_dokumens')
                ->cascadeOnDelete();

            $table->unsignedBigInteger('master_dokumen_id')->nullable();

            $table->string('nama_dokumen');
            $table->boolean('ada')->default(false);
            $table->text('catatan')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spj_dokumen_items');
    }
};