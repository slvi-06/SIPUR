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
        Schema::create('sub_kegiatans', function (Blueprint $table) {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | RELASI KE KEGIATAN
            |--------------------------------------------------------------------------
            */

            $table->foreignId('kegiatan_id')
                ->constrained('kegiatans')
                ->cascadeOnDelete();


            /*
            |--------------------------------------------------------------------------
            | DATA SUB KEGIATAN
            |--------------------------------------------------------------------------
            */

            $table->string('kode', 50);

            $table->string('nama');


            /*
            |--------------------------------------------------------------------------
            | PAGU ANGGARAN
            |--------------------------------------------------------------------------
            */

            $table->decimal('pagu_anggaran', 15, 2)
                ->default(0);


            $table->timestamps();


            /*
            |--------------------------------------------------------------------------
            | UNIQUE
            |--------------------------------------------------------------------------
            |
            | Satu kegiatan boleh mempunyai BANYAK sub kegiatan.
            |
            | Tetapi kode sub kegiatan yang sama tidak boleh
            | digunakan dua kali dalam kegiatan yang sama.
            |
            */

            $table->unique(
                ['kegiatan_id', 'kode'],
                'sub_kegiatans_kegiatan_id_kode_unique'
            );
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sub_kegiatans');
    }
};