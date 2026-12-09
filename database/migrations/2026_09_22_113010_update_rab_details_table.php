<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rab_details', function (Blueprint $table) {
            // 1. Hapus kolom legacy yang udah ga kepake
            $table->dropColumn(['volume', 'satuan', 'harga_satuan']);

            // 2. Samain nama kolom kaya form Ajukan SPJ
            $table->string('kode_rekening')->nullable()->after('rab_id');
            $table->decimal('anggaran', 15, 2)->default(0)->after('uraian');
            $table->decimal('akumulasi_spj_sebelumnya', 15, 2)->default(0)->after('anggaran');
            $table->decimal('jumlah_spj_periode_ini', 15, 2)->default(0)->after('akumulasi_spj_sebelumnya');
            $table->decimal('sisa_anggaran', 15, 2)->default(0)->after('jumlah_spj_periode_ini');

            // 3. Audit trail untuk koreksi admin
            $table->unsignedBigInteger('corrected_by')->nullable()->after('sisa_anggaran');
            $table->timestamp('corrected_at')->nullable()->after('corrected_by');
            $table->text('correction_note')->nullable()->after('corrected_at');

            $table->foreign('corrected_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('rab_details', function (Blueprint $table) {
            $table->dropForeign(['corrected_by']);
            $table->dropColumn([
                'kode_rekening',
                'anggaran',
                'akumulasi_spj_sebelumnya',
                'jumlah_spj_periode_ini',
                'sisa_anggaran',
                'corrected_by',
                'corrected_at',
                'correction_note',
            ]);
            $table->decimal('volume', 15, 2)->default(0);
            $table->string('satuan')->nullable();
            $table->decimal('harga_satuan', 15, 2)->default(0);
        });
    }
};