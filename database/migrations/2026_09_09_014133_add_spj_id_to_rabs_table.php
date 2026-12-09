<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rabs', function (Blueprint $table) {
            $table->foreignId('spj_id')
                ->nullable()
                ->after('sub_kegiatan_id')
                ->constrained('spjs')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('rabs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('spj_id');
        });
    }
};