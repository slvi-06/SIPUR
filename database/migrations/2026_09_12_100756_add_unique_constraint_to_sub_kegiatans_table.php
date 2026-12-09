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
        $table->unique(
            ['kegiatan_id', 'bagian_id', 'kode'],
            'sub_kegiatans_kegiatan_bagian_kode_unique'
        );
    });
}

public function down(): void
{
    Schema::table('sub_kegiatans', function (Blueprint $table) {
        $table->dropUnique('sub_kegiatans_kegiatan_bagian_kode_unique');
    });
}
};
