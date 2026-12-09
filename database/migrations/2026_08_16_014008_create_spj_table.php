<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spjs', function (Blueprint $table) {
            $table->id();
            $table->string('kode_spj', 50)->unique();

            $table->foreignId('sub_kegiatan_id')
                ->constrained('sub_kegiatans')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->date('tanggal_pengajuan')->nullable();

            $table->enum('status', [
                'menunggu',
                'revisi',
                'disetujui',
                'cair',
            ])->default('menunggu');

            $table->text('catatan_revisi')->nullable();

            $table->timestamp('diverifikasi_at')->nullable();
            $table->foreignId('diverifikasi_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('disetujui_at')->nullable();
            $table->foreignId('disetujui_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('dicairkan_at')->nullable();

            $table->timestamps();

            $table->index(['status']);
            $table->index(['sub_kegiatan_id']);
            $table->index(['tanggal_pengajuan']);
        });

        Schema::create('spj_realisasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spj_id')
                ->constrained('spjs')
                ->cascadeOnDelete();

            $table->string('uraian', 255);
            $table->decimal('volume', 15, 2)->default(0);
            $table->string('satuan', 100)->nullable();
            $table->decimal('harga_satuan', 18, 2)->default(0);
            $table->decimal('jumlah', 18, 2)->default(0);
            $table->timestamps();

            $table->index('spj_id');
        });

        Schema::create('spj_dokumen_types', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->nullable()->unique();
            $table->string('nama', 255);
            $table->boolean('wajib')->default(true);
            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['aktif', 'urutan']);
        });

        Schema::create('spj_dokumens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spj_id')
                ->constrained('spjs')
                ->cascadeOnDelete();

            $table->foreignId('dokumen_type_id')
                ->constrained('spj_dokumen_types')
                ->restrictOnDelete();

            $table->string('nama_file', 255)->nullable();
            $table->string('file_path', 500)->nullable();

            $table->enum('status', [
                'belum_ada',
                'diunggah',
                'diterima',
                'ditolak',
            ])->default('belum_ada');

            $table->text('catatan')->nullable();
            $table->timestamp('diverifikasi_at')->nullable();

            $table->foreignId('diverifikasi_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(['spj_id', 'dokumen_type_id']);
            $table->index(['spj_id', 'status']);
        });

        Schema::create('spj_riwayats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spj_id')
                ->constrained('spjs')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('status_sebelum', 30)->nullable();
            $table->string('status_sesudah', 30);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['spj_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spj_riwayats');
        Schema::dropIfExists('spj_dokumens');
        Schema::dropIfExists('spj_dokumen_types');
        Schema::dropIfExists('spj_realisasis');
        Schema::dropIfExists('spjs');
    }
};
