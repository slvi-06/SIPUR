<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuRiwayat extends Model
{
    protected $table = 'gu_riwayats';

    protected $guarded = [];

    protected $casts = [
        'tahun'        => 'integer',
        'nomor_urut'   => 'integer',
        'jumlah_spj'   => 'integer',
        'nominal'      => 'decimal:2',
        'tanggal_sp2d' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function gu()
    {
        return $this->belongsTo(Gu::class);
    }
}