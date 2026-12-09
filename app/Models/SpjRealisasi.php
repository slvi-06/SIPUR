<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpjRealisasi extends Model
{
    protected $table = 'spj_realisasis';

    protected $fillable = [
        'spj_id',
        'spj_sub_kegiatan_id',
        'uraian',
        'volume',
        'satuan',
        'harga_satuan',
        'jumlah',
        'anggaran_diajukan',
    ];

    protected $casts = [
        'volume' => 'decimal:2',
        'harga_satuan' => 'decimal:2',
        'jumlah' => 'decimal:2',
        'anggaran_diajukan' => 'decimal:2',
    ];

    public function spj(): BelongsTo
    {
        return $this->belongsTo(
            Spj::class
        );
    }

    public function spjSubKegiatan(): BelongsTo
    {
        return $this->belongsTo(
            SpjSubKegiatan::class,
            'spj_sub_kegiatan_id'
        );
    }
}