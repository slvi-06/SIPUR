<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spj_dokumen_items', function (Blueprint $table) {
            $table->timestamp('diverifikasi_at')->nullable()->after('catatan');
            $table->foreignId('diverifikasi_oleh')
                  ->nullable()
                  ->after('diverifikasi_at')
                  ->constrained('users')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('spj_dokumen_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diverifikasi_oleh');
            $table->dropColumn('diverifikasi_at');
        });
    }
};