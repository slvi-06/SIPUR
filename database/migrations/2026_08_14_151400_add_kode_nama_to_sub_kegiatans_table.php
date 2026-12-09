<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sub_kegiatans', function (Blueprint $table) {

            if (!Schema::hasColumn('sub_kegiatans', 'kode')) {
                $table->string('kode')->after('kegiatan_id');
            }

            if (!Schema::hasColumn('sub_kegiatans', 'nama')) {
                $table->string('nama')->after('kode');
            }

        });
    }

    public function down(): void
    {
        Schema::table('sub_kegiatans', function (Blueprint $table) {

            if (Schema::hasColumn('sub_kegiatans', 'nama')) {
                $table->dropColumn('nama');
            }

            if (Schema::hasColumn('sub_kegiatans', 'kode')) {
                $table->dropColumn('kode');
            }

        });
    }
};