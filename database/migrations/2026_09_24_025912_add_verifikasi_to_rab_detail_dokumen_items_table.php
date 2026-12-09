<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rab_detail_dokumen_items', function (Blueprint $table) {

            if (!Schema::hasColumn('rab_detail_dokumen_items', 'diverifikasi_at')) {
                $table->timestamp('diverifikasi_at')->nullable();
            }

            if (!Schema::hasColumn('rab_detail_dokumen_items', 'diverifikasi_oleh')) {
                $table->unsignedBigInteger('diverifikasi_oleh')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('rab_detail_dokumen_items', function (Blueprint $table) {

            if (Schema::hasColumn('rab_detail_dokumen_items', 'diverifikasi_at')) {
                $table->dropColumn('diverifikasi_at');
            }

            if (Schema::hasColumn('rab_detail_dokumen_items', 'diverifikasi_oleh')) {
                $table->dropColumn('diverifikasi_oleh');
            }
        });
    }
};