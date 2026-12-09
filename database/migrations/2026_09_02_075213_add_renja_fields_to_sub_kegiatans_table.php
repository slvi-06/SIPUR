<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom-kolom yang ada di dokumen
     * "Penetapan Rencana Kerja Organisasi Perangkat Daerah (Renja OPD)"
     * ke tabel sub_kegiatans, supaya format Import/Export Excel
     * bisa 1:1 dengan format RENJA yang dipakai sebelum pengajuan SPJ.
     */
    public function up(): void
    {
        Schema::table('sub_kegiatans', function (Blueprint $table) {

            // Urusan / Bidang Urusan (opsional, biasanya sama untuk 1 OPD,
            // tapi disimpan per sub kegiatan supaya fleksibel saat import)
            $table->string('urusan_bidang')->nullable()->after('nama');

            // Indikator Program / Kegiatan / Sub Kegiatan
            $table->text('indikator')->nullable()->after('urusan_bidang');

            // Target Akhir Renstra
            $table->string('target_akhir_renstra')->nullable()->after('indikator');

            // Realisasi Capaian Renja OPD Tahun berjalan (n-1)
            $table->string('capaian_renja_berjalan')->nullable()->after('target_akhir_renstra');

            // Prakiraan Capaian Renja OPD Tahun berjalan (n)
            $table->string('prakiraan_capaian_renja')->nullable()->after('capaian_renja_berjalan');

            // Target Renja Tahun Rencana (n+1)
            $table->string('target_tahun_depan')->nullable()->after('prakiraan_capaian_renja');

            // Pagu Indikatif tahun rencana (n+1) — beda dengan pagu_anggaran
            // (pagu_anggaran = pagu yang benar-benar dipakai sistem berjalan)
            $table->decimal('pagu_indikatif', 20, 2)->nullable()->after('target_tahun_depan');

            $table->string('lokasi')->nullable()->after('pagu_indikatif');

            $table->string('sumber_dana')->nullable()->after('lokasi');

            $table->string('prioritas_nasional')->nullable()->after('sumber_dana');

            $table->string('prioritas_daerah')->nullable()->after('prioritas_nasional');

            $table->string('kelompok_sasaran')->nullable()->after('prioritas_daerah');

            // Prakiraan Maju (n+2)
            $table->string('target_tahun_n2')->nullable()->after('kelompok_sasaran');

            $table->decimal('pagu_indikatif_n2', 20, 2)->nullable()->after('target_tahun_n2');

            $table->string('perangkat_daerah_penanggungjawab')->nullable()->after('pagu_indikatif_n2');
        });
    }

    public function down(): void
    {
        Schema::table('sub_kegiatans', function (Blueprint $table) {
            $table->dropColumn([
                'urusan_bidang',
                'indikator',
                'target_akhir_renstra',
                'capaian_renja_berjalan',
                'prakiraan_capaian_renja',
                'target_tahun_depan',
                'pagu_indikatif',
                'lokasi',
                'sumber_dana',
                'prioritas_nasional',
                'prioritas_daerah',
                'kelompok_sasaran',
                'target_tahun_n2',
                'pagu_indikatif_n2',
                'perangkat_daerah_penanggungjawab',
            ]);
        });
    }
};