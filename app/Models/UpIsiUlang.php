<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu kali Isi Ulang Kas UP (penambahan saldo UP berdasarkan SP2D).
 */
class UpIsiUlang extends Model
{
    protected $table = 'up_isi_ulangs';

    protected $guarded = [];

    protected $casts = [
        'tahun'        => 'integer',
        'jumlah'       => 'decimal:2',
        'tanggal_sp2d' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}