<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gu extends Model
{
    public const STATUS_DRAFT     = 'draft';
    public const STATUS_DIAJUKAN  = 'diajukan';
    public const STATUS_SP2D_CAIR = 'sp2d_cair';

    protected $table = 'gus';

    protected $fillable = [
        'tahun',
        'nomor_urut',
        'status',
        'tanggal_pengajuan',
        'nomor_sp2d',
        'tanggal_sp2d',
        'dibuat_oleh',
        'diajukan_oleh',
        'dicairkan_oleh',
    ];

    protected $casts = [
        'tanggal_pengajuan' => 'date',
        'tanggal_sp2d'      => 'date',
    ];

    public function spjs()
    {
        return $this->hasMany(Spj::class, 'gu_id');
    }

    /** "GU 3" (tahun ditambahkan kalau bukan tahun berjalan: "GU 3 (2025)"). */
    public function labelPendek(): string
    {
        $label = 'GU ' . $this->nomor_urut;

        if ((int) $this->tahun !== (int) now()->year) {
            $label .= ' (' . $this->tahun . ')';
        }

        return $label;
    }

    public function labelStatus(): string
    {
        return [
            self::STATUS_DRAFT     => 'Draft',
            self::STATUS_DIAJUKAN  => 'Diajukan',
            self::STATUS_SP2D_CAIR => 'Cair',
        ][$this->status] ?? (string) $this->status;
    }
}