<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rab_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('rab_id')
                ->constrained('rabs')
                ->cascadeOnDelete();

            $table->string('uraian');

            $table->decimal('volume', 15, 2)
                ->default(0);

            $table->string('satuan');

            $table->decimal('harga_satuan', 15, 2)
                ->default(0);

            $table->decimal('jumlah', 15, 2)
                ->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rab_details');
    }
};