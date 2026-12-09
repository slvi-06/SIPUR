<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spj_dokumen_types', function (Blueprint $table) {
            $table->json('jenis_transaksi')->nullable()->after('kategori');
        });
    }

    public function down(): void
    {
        Schema::table('spj_dokumen_types', function (Blueprint $table) {
            $table->dropColumn('jenis_transaksi');
        });
    }
};