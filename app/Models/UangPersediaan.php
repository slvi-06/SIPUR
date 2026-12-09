<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UangPersediaan extends Model
{
    protected $table = 'uang_persediaans';

    protected $fillable = ['tahun', 'modal'];

    protected $casts = ['modal' => 'float'];
}