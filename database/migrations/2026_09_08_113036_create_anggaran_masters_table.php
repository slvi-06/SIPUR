<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel ini menyimpan riwayat input "Total Anggaran" yang diberikan
     * untuk SETDA. Total Anggaran di dashboard = SUM(jumlah) dari tabel
     * ini, jadi setiap kali admin menambahkan alokasi baru, Total
     * Anggaran otomatis bertambah tanpa menghapus riwayat sebelumnya.
     */
    public function up(): void
    {
        Schema::create('anggaran_masters', function (Blueprint $table) {
            $table->id();
            $table->decimal('jumlah', 18, 2);
            $table->string('keterangan')->nullable();
            $table->date('tanggal')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anggaran_masters');
    }
};