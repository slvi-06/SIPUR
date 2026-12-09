<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Spj extends Model
{
    protected $table = 'spjs';

    protected $fillable = [
        'kode_spj',
        'jenis_spj',
        'penerima_nama',
        'penerima_npwp',
        'penerima_bank',
        'penerima_rekening',
        'penerima_atas_nama',
        'sub_kegiatan_id',
        'user_id',
        'bagian_id',
        'bagian',
        'tanggal_pengajuan',
        'status',
        'catatan_revisi',
        'diverifikasi_at',
        'diverifikasi_oleh',
        'disetujui_at',
        'disetujui_oleh',
        'dicairkan_at',
        'nominal_cair',
        'tanggal_cair',
    ];

    protected $casts = [
        'tanggal_pengajuan' => 'date',
        'diverifikasi_at'   => 'datetime',
        'disetujui_at'      => 'datetime',
        'dicairkan_at'      => 'datetime',
        'tanggal_cair'      => 'date',
        'nominal_cair'      => 'decimal:2',
    ];


    /* =========================================================
       JENIS SPJ
       ---------------------------------------------------------
       GU = Ganti Uang (lewat uang persediaan)
       LS = Langsung (ditransfer ke rekening penerima)
       Data lama yang jenis_spj-nya kosong dianggap GU.
    ========================================================= */

    public const JENIS_GU = 'GU';
    public const JENIS_LS = 'LS';

    public function isLs(): bool
    {
        return strtoupper((string) $this->jenis_spj) === self::JENIS_LS;
    }

    public function labelJenis(): string
    {
        return $this->isLs() ? 'LS (Langsung)' : 'GU (Ganti Uang)';
    }

    public function labelTahap(): string
    {
        return $this->isLs() ? 'SPM-LS' : 'SPMGU';
    }


    /* =========================================================
       USER / PEMOHON
    ========================================================= */

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }


    /* =========================================================
       SUB KEGIATAN LAMA
       ---------------------------------------------------------
       Tetap dipertahankan agar halaman lama yang masih memakai
       $spj->subKegiatan tidak langsung error.
    ========================================================= */

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(
            SubKegiatan::class,
            'sub_kegiatan_id'
        );
    }


    /* =========================================================
       BANYAK SUB KEGIATAN
       ---------------------------------------------------------
       Relasi baru:
       1 SPJ dapat memiliki banyak Sub Kegiatan.
    ========================================================= */

    public function spjSubKegiatans(): HasMany
    {
        return $this->hasMany(
            SpjSubKegiatan::class,
            'spj_id'
        );
    }


    public function subKegiatans(): BelongsToMany
    {
        return $this->belongsToMany(
            SubKegiatan::class,
            'spj_sub_kegiatans',
            'spj_id',
            'sub_kegiatan_id'
        )->withTimestamps();
    }


    /* =========================================================
       REALISASI
    ========================================================= */

    public function realisasis(): HasMany
    {
        return $this->hasMany(
            SpjRealisasi::class,
            'spj_id'
        );
    }


    /* =========================================================
       RIWAYAT
    ========================================================= */

    public function riwayats(): HasMany
    {
        return $this->hasMany(
            SpjRiwayat::class,
            'spj_id'
        )->latest();
    }


    /* =========================================================
       DOKUMEN
    ========================================================= */

    public function dokumens(): HasMany
    {
        return $this->hasMany(
            SpjDokumen::class,
            'spj_id'
        );
    }


    /* =========================================================
       VERIFIKASI
    ========================================================= */

    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'diverifikasi_oleh'
        );
    }


    /* =========================================================
       PERSETUJUAN
    ========================================================= */

    public function disetujuiOleh(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'disetujui_oleh'
        );
    }


    /* =========================================================
       ACCESSOR
       ---------------------------------------------------------
       Total seluruh realisasi SPJ.
    ========================================================= */

    public function getTotalRealisasiAttribute()
    {
        return $this->realisasis()
            ->sum('jumlah');
    }


    /* =========================================================
       ACCESSOR
       ---------------------------------------------------------
       Total pagu dari seluruh Sub Kegiatan.
    ========================================================= */

    public function getTotalPaguAttribute()
    {
        return $this->subKegiatans()
            ->sum('pagu_anggaran');
    }


    /* =========================================================
       ACCESSOR
       ---------------------------------------------------------
       Sisa pagu SPJ.
    ========================================================= */

    public function getSisaPaguAttribute()
    {
        return $this->total_pagu -
               $this->total_realisasi;
    }


    /* =========================================================
       ACCESSOR
       ---------------------------------------------------------
       Jumlah Sub Kegiatan.
    ========================================================= */

    public function getJumlahSubKegiatanAttribute()
    {
        return $this->subKegiatans()->count();
    }


    /* =========================================================
       ACCESSOR
       ---------------------------------------------------------
       Jumlah item realisasi.
    ========================================================= */

    public function getJumlahRealisasiAttribute()
    {
        return $this->realisasis()->count();
    }
}