<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpjDokumenType extends Model
{
    use HasFactory;

    protected $table = 'spj_dokumen_types';

    protected $fillable = [
        'nama',
        'kode',
        'kategori',
        'wajib',
        'aktif',
        'urutan',
        'jenis_transaksi',
    ];

    protected $casts = [
        'wajib' => 'boolean',
        'aktif' => 'boolean',
        'jenis_transaksi' => 'array',
    ];

    public function dokumens()
    {
        return $this->hasMany(SpjDokumen::class, 'dokumen_type_id');
    }
}