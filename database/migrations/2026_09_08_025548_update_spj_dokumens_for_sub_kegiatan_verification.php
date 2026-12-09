<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spj_dokumens', function (Blueprint $table) {
            /*
            |--------------------------------------------------------------------------
            | SUB KEGIATAN
            |--------------------------------------------------------------------------
            */

            $table->foreignId('sub_kegiatan_id')
                ->nullable()
                ->after('spj_id')
                ->constrained('sub_kegiatans')
                ->cascadeOnDelete();

            /*
            |--------------------------------------------------------------------------
            | ALASAN TIDAK LENGKAP
            |--------------------------------------------------------------------------
            */

            $table->text('alasan')
                ->nullable()
                ->after('status');

            $table->index([
                'spj_id',
                'sub_kegiatan_id',
            ]);
        });

        /*
        |--------------------------------------------------------------------------
        | STATUS BARU
        |--------------------------------------------------------------------------
        |
        | Kalau database MySQL menggunakan ENUM, kita ubah menjadi:
        |
        | belum_diperiksa
        | lengkap
        | tidak_lengkap
        |
        */

        \DB::statement("
            ALTER TABLE spj_dokumens
            MODIFY status ENUM(
                'belum_diperiksa',
                'lengkap',
                'tidak_lengkap',
                'belum_ada',
                'diunggah',
                'diterima',
                'ditolak'
            ) NOT NULL DEFAULT 'belum_diperiksa'
        ");
    }

    public function down(): void
    {
        Schema::table('spj_dokumens', function (Blueprint $table) {
            $table->dropForeign([
                'sub_kegiatan_id'
            ]);

            $table->dropIndex([
                'spj_id',
                'sub_kegiatan_id'
            ]);

            $table->dropColumn([
                'sub_kegiatan_id',
                'alasan',
            ]);
        });

        \DB::statement("
            ALTER TABLE spj_dokumens
            MODIFY status ENUM(
                'belum_ada',
                'diunggah',
                'diterima',
                'ditolak'
            ) NOT NULL DEFAULT 'belum_ada'
        ");
    }
};