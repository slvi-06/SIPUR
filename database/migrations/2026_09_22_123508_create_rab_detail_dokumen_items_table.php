<?php
// database/migrations/2026_09_22_000001_create_rab_detail_dokumen_items_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rab_detail_dokumen_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('rab_detail_id')
                ->constrained('rab_details')
                ->cascadeOnDelete();

            $table->foreignId('master_dokumen_id')
                ->constrained('spj_dokumen_types')
                ->cascadeOnDelete();

            $table->boolean('ada')->default(false);
            $table->unsignedInteger('jumlah')->default(0);
            $table->text('catatan')->nullable();

            // Disiapkan untuk verifikasi per-baris oleh admin (opsional, lihat catatan di bawah)
            $table->timestamp('diverifikasi_at')->nullable();
            $table->foreignId('diverifikasi_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                ['rab_detail_id', 'master_dokumen_id'],
                'rab_detail_dokumen_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rab_detail_dokumen_items');
    }
};