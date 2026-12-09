<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | 1. TABEL RELASI SPJ <-> SUB KEGIATAN
        |--------------------------------------------------------------------------
        */

        Schema::create('spj_sub_kegiatans', function (Blueprint $table) {

            $table->id();

            $table->foreignId('spj_id')
                ->constrained('spjs')
                ->cascadeOnDelete();

            $table->foreignId('sub_kegiatan_id')
                ->constrained('sub_kegiatans')
                ->cascadeOnDelete();

            $table->timestamps();

            $table->unique([
                'spj_id',
                'sub_kegiatan_id'
            ]);

            $table->index('spj_id');
            $table->index('sub_kegiatan_id');
        });


        /*
        |--------------------------------------------------------------------------
        | 2. PINDAHKAN RELASI SPJ LAMA KE PIVOT
        |--------------------------------------------------------------------------
        |
        | Data lama yang sebelumnya hanya mempunyai 1 sub kegiatan
        | tetap dipertahankan.
        |
        */

        $oldSpjs = DB::table('spjs')
            ->select(
                'id',
                'sub_kegiatan_id'
            )
            ->whereNotNull('sub_kegiatan_id')
            ->get();

        foreach ($oldSpjs as $spj) {

            DB::table('spj_sub_kegiatans')->insertOrIgnore([
                'spj_id' => $spj->id,
                'sub_kegiatan_id' => $spj->sub_kegiatan_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | 3. TAMBAHKAN RELASI REALISASI KE SPJ_SUB_KEGIATAN
        |--------------------------------------------------------------------------
        */

        Schema::table('spj_realisasis', function (Blueprint $table) {

            $table->foreignId('spj_sub_kegiatan_id')
                ->nullable()
                ->after('spj_id')
                ->constrained('spj_sub_kegiatans')
                ->cascadeOnDelete();

            $table->index('spj_sub_kegiatan_id');
        });


        /*
        |--------------------------------------------------------------------------
        | 4. HUBUNGKAN REALISASI LAMA
        |--------------------------------------------------------------------------
        |
        | Realisasi lama hanya punya spj_id.
        | Kita hubungkan ke pivot berdasarkan sub_kegiatan_id milik SPJ lama.
        |
        */

        $realisasis = DB::table('spj_realisasis')
            ->join(
                'spjs',
                'spj_realisasis.spj_id',
                '=',
                'spjs.id'
            )
            ->join(
                'spj_sub_kegiatans',
                function ($join) {
                    $join->on(
                        'spj_sub_kegiatans.spj_id',
                        '=',
                        'spjs.id'
                    )
                    ->on(
                        'spj_sub_kegiatans.sub_kegiatan_id',
                        '=',
                        'spjs.sub_kegiatan_id'
                    );
                }
            )
            ->select(
                'spj_realisasis.id',
                'spj_sub_kegiatans.id as pivot_id'
            )
            ->get();

        foreach ($realisasis as $realisasi) {

            DB::table('spj_realisasis')
                ->where('id', $realisasi->id)
                ->update([
                    'spj_sub_kegiatan_id' => $realisasi->pivot_id,
                ]);
        }
    }


    public function down(): void
    {
        /*
        |--------------------------------------------------------------------------
        | HAPUS FK DARI REALISASI
        |--------------------------------------------------------------------------
        */

        Schema::table('spj_realisasis', function (Blueprint $table) {

            $table->dropForeign([
                'spj_sub_kegiatan_id'
            ]);

            $table->dropIndex([
                'spj_sub_kegiatan_id'
            ]);

            $table->dropColumn(
                'spj_sub_kegiatan_id'
            );
        });


        /*
        |--------------------------------------------------------------------------
        | HAPUS TABEL PIVOT
        |--------------------------------------------------------------------------
        */

        Schema::dropIfExists(
            'spj_sub_kegiatans'
        );
    }
};