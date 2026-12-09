<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/*
|--------------------------------------------------------------------------
| PLAFON PAGU PER SEMESTER
|--------------------------------------------------------------------------
|
| Satu baris = batas total pagu dasar yang boleh dibagikan ke semua
| Sub Kegiatan pada (tahun, semester) tertentu. Diisi admin lewat ikon
| pensil di kartu "Total Anggaran SETDA".
|
| Semester yang belum dibuka (Semester 2 saat Semester 1 berjalan)
| plafonnya tersimpan tapi TERKUNCI: belum menjadi batas alokasi.
|
*/

class PaguPlafon extends Model
{
    protected $table = 'pagu_plafons';

    protected $fillable = [
        'tahun',
        'semester',
        'plafon',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'semester' => 'integer',
        'plafon' => 'float',
    ];
}