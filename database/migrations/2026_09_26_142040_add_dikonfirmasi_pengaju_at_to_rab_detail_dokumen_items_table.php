<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rab_detail_dokumen_items', function (Blueprint $table) {
            $table->timestamp('dikonfirmasi_pengaju_at')
                ->nullable()
                ->after('diverifikasi_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('rab_detail_dokumen_items', function (Blueprint $table) {
            $table->dropColumn('dikonfirmasi_pengaju_at');
        });
    }
};