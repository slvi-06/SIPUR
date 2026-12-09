<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Modal Uang Persediaan (UP) per tahun anggaran.
        Schema::create('uang_persediaans', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
            $table->decimal('modal', 16, 2)->default(0);
            $table->timestamps();
        });

        // Bundel GU (Ganti Uang). Nomor urut GU 1, GU 2, ... per tahun.
        Schema::create('gus', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('nomor_urut');
            $table->string('status', 20)->default('draft'); // draft | diajukan | sp2d_cair
            $table->date('tanggal_pengajuan')->nullable();
            $table->string('nomor_sp2d', 100)->nullable();
            $table->date('tanggal_sp2d')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diajukan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('dicairkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tahun', 'nomor_urut']);
        });

        // SPJ yang sudah dibundel ke sebuah GU. Kosong = belum masuk GU.
        Schema::table('spjs', function (Blueprint $table) {
            $table->foreignId('gu_id')->nullable()->after('status')
                ->constrained('gus')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('spjs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('gu_id');
        });

        Schema::dropIfExists('gus');
        Schema::dropIfExists('uang_persediaans');
    }
};