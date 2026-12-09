<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpjRiwayat extends Model
{
    use HasFactory;

    protected $table = 'spj_riwayats';

    protected $fillable = [
        'spj_id',
        'user_id',
        'status_sebelum',
        'status_sesudah',
        'catatan',
    ];

    public function spj()
    {
        return $this->belongsTo(Spj::class, 'spj_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
