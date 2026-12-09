<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagu_plafons', function (Blueprint $table) {
            $table->id();

            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('semester');

            // Batas total pagu dasar semester ini. 0 / tidak ada = belum diisi.
            $table->decimal('plafon', 20, 2)->default(0);

            $table->timestamps();

            $table->unique(['tahun', 'semester']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagu_plafons');
    }
};