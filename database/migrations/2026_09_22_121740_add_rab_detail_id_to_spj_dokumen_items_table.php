<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spj_dokumen_items', function (Blueprint $table) {
            $table->foreignId('rab_detail_id')
                ->nullable()
                ->after('spj_dokumen_id')
                ->constrained('rab_details')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('spj_dokumen_items', function (Blueprint $table) {
            $table->dropForeign(['rab_detail_id']);
            $table->dropColumn('rab_detail_id');
        });
    }
};