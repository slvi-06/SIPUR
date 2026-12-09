<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('up_isi_ulangs')) {
            return;
        }

        Schema::create('up_isi_ulangs', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->string('nomor_sp2d', 100);
            $table->date('tanggal_sp2d');
            $table->decimal('jumlah', 15, 2);
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->timestamps();

            $table->index(['tahun', 'nomor_sp2d']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('up_isi_ulangs');
    }
};