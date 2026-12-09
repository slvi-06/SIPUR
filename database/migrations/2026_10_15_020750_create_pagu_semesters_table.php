<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagu_semesters', function (Blueprint $table) {
            $table->id();

            $table->foreignId('sub_kegiatan_id')
                ->constrained('sub_kegiatans')
                ->cascadeOnDelete();

            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('semester'); // 1 atau 2

            $table->decimal('pagu_dasar', 18, 2)->default(0);
            $table->decimal('sisa_terbawa', 18, 2)->default(0);

            $table->timestamp('dibuka_pada')->nullable();
            $table->timestamp('ditutup_pada')->nullable();

            $table->timestamps();

            $table->unique(['sub_kegiatan_id', 'tahun', 'semester']);
            $table->index(['tahun', 'semester']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagu_semesters');
    }
};