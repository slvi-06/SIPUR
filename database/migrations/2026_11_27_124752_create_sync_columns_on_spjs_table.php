<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'kode_spj'            => fn (Blueprint $t) => $t->string('kode_spj', 50)->nullable(),
            'jenis_spj'           => fn (Blueprint $t) => $t->string('jenis_spj', 2)->default('GU'),
            'sub_kegiatan_id'     => fn (Blueprint $t) => $t->unsignedBigInteger('sub_kegiatan_id')->nullable(),
            'user_id'             => fn (Blueprint $t) => $t->unsignedBigInteger('user_id')->nullable(),
            'bagian_id'           => fn (Blueprint $t) => $t->unsignedBigInteger('bagian_id')->nullable(),
            'bagian'              => fn (Blueprint $t) => $t->string('bagian')->nullable(),
            'tanggal_pengajuan'   => fn (Blueprint $t) => $t->date('tanggal_pengajuan')->nullable(),
            'penerima_nama'       => fn (Blueprint $t) => $t->string('penerima_nama')->nullable(),
            'penerima_npwp'       => fn (Blueprint $t) => $t->string('penerima_npwp', 30)->nullable(),
            'penerima_bank'       => fn (Blueprint $t) => $t->string('penerima_bank', 100)->nullable(),
            'penerima_rekening'   => fn (Blueprint $t) => $t->string('penerima_rekening', 50)->nullable(),
            'penerima_atas_nama'  => fn (Blueprint $t) => $t->string('penerima_atas_nama')->nullable(),
            'tanggal_update'      => fn (Blueprint $t) => $t->timestamp('tanggal_update')->nullable(),
            'gu_id'               => fn (Blueprint $t) => $t->unsignedBigInteger('gu_id')->nullable()->index(),
            'catatan_revisi'      => fn (Blueprint $t) => $t->text('catatan_revisi')->nullable(),
            'diverifikasi_at'     => fn (Blueprint $t) => $t->timestamp('diverifikasi_at')->nullable(),
            'diverifikasi_oleh'   => fn (Blueprint $t) => $t->unsignedBigInteger('diverifikasi_oleh')->nullable(),
            'disetujui_at'        => fn (Blueprint $t) => $t->timestamp('disetujui_at')->nullable(),
            'disetujui_oleh'      => fn (Blueprint $t) => $t->unsignedBigInteger('disetujui_oleh')->nullable(),
            'dicairkan_at'        => fn (Blueprint $t) => $t->timestamp('dicairkan_at')->nullable(),
            'nominal_cair'        => fn (Blueprint $t) => $t->decimal('nominal_cair', 15, 2)->nullable(),
        ];

        foreach ($columns as $name => $definition) {
            if (!Schema::hasColumn('spjs', $name)) {
                Schema::table('spjs', function (Blueprint $table) use ($definition) {
                    $definition($table);
                });
            }
        }
    }

    public function down(): void
    {
        // Sengaja dikosongkan supaya kolom yang sudah ada sebelumnya tidak ikut terhapus.
    }
};