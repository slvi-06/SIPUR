<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {

            $table->id();

            // Admin yang menerima notifikasi
            $table->foreignId('recipient_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Jenis notifikasi
            // contoh:
            // user_register
            // kegiatan
            // spj
            // anggaran
            // approval
            $table->string('type');

            // Judul notifikasi
            $table->string('title');

            // Isi singkat notifikasi
            $table->text('message')->nullable();

            // Data tambahan dalam bentuk JSON
            $table->json('data')->nullable();

            // Waktu notifikasi dibaca
            $table->timestamp('read_at')->nullable();

            $table->timestamps();

            // Mempercepat pencarian notifikasi admin
            $table->index(['recipient_id', 'read_at']);

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};