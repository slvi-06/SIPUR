<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaguSemester extends Model
{
    protected $table = 'pagu_semesters';

    protected $fillable = [
        'sub_kegiatan_id',
        'tahun',
        'semester',
        'pagu_dasar',
        'sisa_terbawa',
        'dibuka_pada',
        'ditutup_pada',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'semester' => 'integer',
        'pagu_dasar' => 'float',
        'sisa_terbawa' => 'float',
        'dibuka_pada' => 'datetime',
        'ditutup_pada' => 'datetime',
    ];

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class);
    }

    /** Pagu efektif = pagu dasar + sisa terbawa. */
    public function getPaguEfektifAttribute(): float
    {
        return (float) $this->pagu_dasar + (float) $this->sisa_terbawa;
    }
}