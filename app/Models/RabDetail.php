<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\SpjDokumenItem; // tambahkan ini

class RabDetail extends Model
{
    protected $fillable = [
        'rab_id',
        'kode_rekening',
        'uraian',
        'anggaran',
        'akumulasi_spj_sebelumnya',
        'jumlah_spj_periode_ini',
        'sisa_anggaran',
        'corrected_by',
        'corrected_at',
        'correction_note',
    ];

    protected $casts = [
        'anggaran' => 'decimal:2',
        'akumulasi_spj_sebelumnya' => 'decimal:2',
        'jumlah_spj_periode_ini' => 'decimal:2',
        'sisa_anggaran' => 'decimal:2',
        'corrected_at' => 'datetime',
    ];

    public function rab()
    {
        return $this->belongsTo(Rab::class);
    }

    public function correctedBy()
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }

    // Relasi baru — ini yang sebelumnya hilang
   

    public function isCorrected(): bool
    {
        return !is_null($this->corrected_at);
    }

    public function dokumenItems()
{
    return $this->hasMany(RabDetailDokumenItem::class);
}
}