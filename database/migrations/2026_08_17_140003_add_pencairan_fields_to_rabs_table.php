<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rabs', function (Blueprint $table) {

            if (!Schema::hasColumn('rabs', 'tanggal_pencairan')) {
                $table->date('tanggal_pencairan')
                    ->nullable()
                    ->after('tanggal_persetujuan');
            }

        });
    }

    public function down(): void
    {
        Schema::table('rabs', function (Blueprint $table) {

            if (Schema::hasColumn('rabs', 'tanggal_pencairan')) {
                $table->dropColumn('tanggal_pencairan');
            }

        });
    }
};