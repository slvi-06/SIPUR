<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class SubKegiatan extends Model
{
    protected $table = 'sub_kegiatans';

    protected $fillable = [
        'kegiatan_id',
        'bagian_id',
        'kode',
        'nama',
        'pagu_anggaran',
        'diajukan',
        'jenis_transaksi',
    ];

    protected $casts = [
        'pagu_anggaran' => 'decimal:2',
        'diajukan' => 'boolean',
    ];

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(
            Kegiatan::class,
            'kegiatan_id'
        );
    }

    public function bagian(): BelongsTo
    {
        return $this->belongsTo(
            Bagian::class,
            'bagian_id'
        );
    }

    public function spjSubKegiatans(): HasMany
    {
        return $this->hasMany(
            SpjSubKegiatan::class,
            'sub_kegiatan_id'
        );
    }

    public function realisasis(): HasManyThrough
    {
        return $this->hasManyThrough(
            SpjRealisasi::class,
            SpjSubKegiatan::class,
            'sub_kegiatan_id',
            'spj_sub_kegiatan_id',
            'id',
            'id'
        );
    }
}