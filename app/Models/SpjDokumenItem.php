<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpjDokumenItem extends Model
{
    use HasFactory;

    protected $table = 'spj_dokumen_items';

    protected $fillable = [
        'spj_dokumen_id',
        'rab_detail_id',
        'master_dokumen_id',
        'nama_dokumen',
        'ada',
        'catatan',
        'diverifikasi_at',
        'diverifikasi_oleh',
    ];

    protected $casts = [
        'ada' => 'boolean',
        'diverifikasi_at' => 'datetime',
    ];

    public function dokumen()
    {
        return $this->belongsTo(SpjDokumen::class, 'spj_dokumen_id');
    }

    public function rabDetail()
    {
        return $this->belongsTo(RabDetail::class, 'rab_detail_id');
    }

    public function masterDokumen()
    {
        return $this->belongsTo(SpjDokumenType::class, 'master_dokumen_id');
    }

    public function verifikator()
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }
}