<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
    |--------------------------------------------------------------------------
    | UP
    |--------------------------------------------------------------------------
    |
    | Field-field RENJA (format Excel RENJA OPD) sudah tidak dipakai
    | sama sekali oleh form pengajuan SPJ saat ini (create.blade.php
    | tidak punya input untuk field-field ini), jadi dihapus supaya
    | tabel sub_kegiatans tidak menyimpan kolom mati.
    |
    | CATATAN SEBELUM MENJALANKAN INI DI PRODUKSI:
    | Migration ini MENGHAPUS DATA secara permanen kalau kolom ini
    | sudah pernah terisi sebelumnya. Backup dulu tabel sub_kegiatans
    | (mis. `mysqldump` khusus tabel ini) sebelum migrate di server
    | produksi, jaga-jaga kalau ternyata datanya masih dibutuhkan.
    |
    */

    private array $kolomRenja = [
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
    ];

    public function up(): void
    {
        Schema::table('sub_kegiatans', function (Blueprint $table) {
            $kolomAda = array_filter(
                $this->kolomRenja,
                fn (string $kolom) => Schema::hasColumn('sub_kegiatans', $kolom)
            );

            if (!empty($kolomAda)) {
                $table->dropColumn($kolomAda);
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | DOWN
    |--------------------------------------------------------------------------
    |
    | Kolom dikembalikan sebagai nullable string/decimal supaya
    | migration bisa di-rollback tanpa error, TAPI datanya sendiri
    | tidak bisa dikembalikan (sudah terhapus permanen saat up()).
    |
    */

    public function down(): void
    {
        Schema::table('sub_kegiatans', function (Blueprint $table) {
            $table->string('urusan_bidang')->nullable();
            $table->string('indikator')->nullable();
            $table->string('target_akhir_renstra')->nullable();
            $table->string('capaian_renja_berjalan')->nullable();
            $table->string('prakiraan_capaian_renja')->nullable();
            $table->string('target_tahun_depan')->nullable();
            $table->decimal('pagu_indikatif', 20, 2)->nullable();
            $table->string('lokasi')->nullable();
            $table->string('sumber_dana')->nullable();
            $table->string('prioritas_nasional')->nullable();
            $table->string('prioritas_daerah')->nullable();
            $table->string('kelompok_sasaran')->nullable();
            $table->string('target_tahun_n2')->nullable();
            $table->decimal('pagu_indikatif_n2', 20, 2)->nullable();
            $table->string('perangkat_daerah_penanggungjawab')->nullable();
        });
    }
};