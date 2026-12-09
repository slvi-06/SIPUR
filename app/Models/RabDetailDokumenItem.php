<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RabDetailDokumenItem extends Model
{
    protected $table = 'rab_detail_dokumen_items';

    protected $fillable = [
        'rab_detail_id',
        'master_dokumen_id',
        'ada',
        'jumlah',
        'catatan',
        'diverifikasi_at',
        'diverifikasi_oleh',

        // BARU: dikonfirmasi_pengaju_at
        // Diisi saat pengaju SPJ mencentang "Sudah saya perbaiki" pada
        // dokumen yang belum diverifikasi admin, saat status SPJ = revisi.
        // Dipakai untuk menampilkan status "Menunggu Diterima" (kuning)
        // di Section D, dan divalidasi di SpjController::uploadRevisi()
        // sebelum SPJ boleh dikirim ulang.
        'dikonfirmasi_pengaju_at',
    ];

    protected $casts = [
        'ada'                     => 'boolean',
        'jumlah'                  => 'integer',
        'diverifikasi_at'         => 'datetime',
        'dikonfirmasi_pengaju_at' => 'datetime',
    ];

    /**
     * Baris uraian belanja (rab_details) pemilik item dokumen ini.
     */
    public function rabDetail(): BelongsTo
    {
        return $this->belongsTo(RabDetail::class, 'rab_detail_id');
    }

    /**
     * Jenis dokumen master (nama dokumen: Nota, Kwitansi, dst).
     */
    public function masterDokumen(): BelongsTo
    {
        return $this->belongsTo(SpjDokumenType::class, 'master_dokumen_id');
    }

    /**
     * Admin yang memverifikasi.
     */
    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    /**
     * Dipakai view: $di->diverifikasi (true jika sudah diverifikasi admin).
     */
    public function getDiverifikasiAttribute(): bool
    {
        return !is_null($this->diverifikasi_at);
    }

    /**
     * BARU. Dipakai view & controller: $di->dikonfirmasiPengaju
     * (true jika pengaju sudah menandai "Sudah saya perbaiki").
     * Tidak dipakai kalau item sudah diverifikasi admin (dianggap final).
     */
    public function getDikonfirmasiPengajuAttribute(): bool
    {
        return !is_null($this->dikonfirmasi_pengaju_at);
    }
}