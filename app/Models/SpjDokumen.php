<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpjDokumen extends Model
{
    use HasFactory;

    protected $table = 'spj_dokumens';

    protected $fillable = [
        'spj_id',
        'sub_kegiatan_id',
        'status',
        'alasan',
        'diverifikasi_at',
        'diverifikasi_oleh',
    ];

    protected $casts = [
        'diverifikasi_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELASI SPJ
    |--------------------------------------------------------------------------
    */

    public function spj()
    {
        return $this->belongsTo(
            Spj::class,
            'spj_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI SUB KEGIATAN
    |--------------------------------------------------------------------------
    */

    public function subKegiatan()
    {
        return $this->belongsTo(
            SubKegiatan::class,
            'sub_kegiatan_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI ITEM DOKUMEN
    |--------------------------------------------------------------------------
    */

    public function items()
    {
        return $this->hasMany(
            SpjDokumenItem::class,
            'spj_dokumen_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI VERIFIKATOR
    |--------------------------------------------------------------------------
    */

    public function diverifikasiOleh()
    {
        return $this->belongsTo(
            User::class,
            'diverifikasi_oleh'
        );
    }
}