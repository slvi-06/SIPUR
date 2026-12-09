<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('rabs', function (Blueprint $table) {

            $table->id();

            // Relasi ke sub kegiatan
            // Satu sub kegiatan dapat memiliki banyak RAB
            $table->foreignId('sub_kegiatan_id')
                ->constrained('sub_kegiatans')
                ->cascadeOnDelete();

            // Nomor RAB
            $table->string('nomor_rab')
                ->nullable();

            // Status RAB
            $table->enum('status', [
                'draft',
                'diajukan',
                'disetujui',
                'ditolak'
            ])->default('draft');

            // Tanggal pengajuan RAB
            $table->date('tanggal_pengajuan')
                ->nullable();

            // Tanggal persetujuan RAB
            $table->date('tanggal_persetujuan')
                ->nullable();

            // Total seluruh rincian RAB
            $table->decimal('total', 15, 2)
                ->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rabs');
    }
};
