<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kegiatan extends Model
{
    use HasFactory;

    protected $table = 'kegiatans';

    protected $fillable = [
        'kode_rekening',
        'nama_kegiatan',
    ];


    /*
    |--------------------------------------------------------------------------
    | SUB KEGIATAN
    |--------------------------------------------------------------------------
    */

    public function subKegiatans()
    {
        return $this->hasMany(
            SubKegiatan::class,
            'kegiatan_id',
            'id'
        );
    }
}