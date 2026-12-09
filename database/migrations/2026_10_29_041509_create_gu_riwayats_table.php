<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gu_riwayats')) {
            return;
        }

        Schema::create('gu_riwayats', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('gu_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('nomor_urut');
            $table->string('aksi', 30);
            $table->unsignedInteger('jumlah_spj')->default(0);
            $table->decimal('nominal', 15, 2)->default(0);
            $table->string('nomor_sp2d', 100)->nullable();
            $table->date('tanggal_sp2d')->nullable();
            $table->timestamps();

            $table->index(['tahun', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gu_riwayats');
    }
};