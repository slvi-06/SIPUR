<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rab extends Model
{
    use HasFactory;

    protected $table = 'rabs';

    protected $fillable = [
        'spj_id',
        'sub_kegiatan_id',
        'nomor_rab',
        'status',
        'tanggal_pengajuan',
        'tanggal_persetujuan',
        'tanggal_pencairan',
        'total',
    ];

    protected $casts = [
        'tanggal_pengajuan' => 'date',
        'tanggal_persetujuan' => 'date',
        'tanggal_pencairan' => 'date',
        'total' => 'decimal:2',
    ];


    /*
    |--------------------------------------------------------------------------
    | RELASI KE SUB KEGIATAN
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
    | RELASI KE DETAIL RAB
    |--------------------------------------------------------------------------
    */

    public function details()
    {
        return $this->hasMany(
            RabDetail::class,
            'rab_id'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CEK APAKAH SUDAH CAIR
    |--------------------------------------------------------------------------
    */

    public function isCair()
    {
        return strtolower(trim($this->status ?? '')) === 'cair';
    }

    public function spj()
    {
        return $this->belongsTo(Spj::class);
    }
}