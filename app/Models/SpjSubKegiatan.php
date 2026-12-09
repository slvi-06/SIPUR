<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpjSubKegiatan extends Model
{
    protected $table = 'spj_sub_kegiatans';

    protected $fillable = [
        'spj_id',
        'sub_kegiatan_id',
        'anggaran_diajukan',
    ];

    protected $casts = [
        'anggaran_diajukan' => 'decimal:2',
    ];

    public function spj(): BelongsTo
    {
        return $this->belongsTo(
            Spj::class
        );
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(
            SubKegiatan::class
        );
    }

    public function realisasis(): HasMany
    {
        return $this->hasMany(
            SpjRealisasi::class,
            'spj_sub_kegiatan_id'
        );
    }
}