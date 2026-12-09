<?php

namespace App\Services;

use App\Models\AnggaranMaster;
use App\Models\Spj;
use App\Models\SpjRealisasi;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class DashboardAnggaranService
{
    /**
     * Data untuk kartu Total/Sisa Anggaran dan panel "Detail Pagu Anggaran".
     * Grafik dan aktivitas terbaru tetap dari DashboardMetricsTrait.
     */
    public function getDetailPagu(): array
    {
        $totalAnggaran  = $this->totalAnggaran();
        $totalRealisasi = $this->totalRealisasi();
        $sisaAnggaran   = $totalAnggaran - $totalRealisasi;

        $ambangPersen = (float) config('sipur.ambang_peringatan', 10);
        $persenSisa   = $totalAnggaran > 0
            ? round($sisaAnggaran / $totalAnggaran * 100, 1)
            : 0;

        if ($sisaAnggaran < 0) {
            $statusPagu = 'terlampaui';
        } elseif ($totalAnggaran > 0 && $persenSisa <= $ambangPersen) {
            $statusPagu = 'menipis';
        } else {
            $statusPagu = 'aman';
        }

        $paguInfo = $this->paguInfo();

        return [
            'totalAnggaran'    => $totalAnggaran,
            'totalRealisasi'   => $totalRealisasi,
            'sisaAnggaran'     => $sisaAnggaran,
            'persenSisa'       => $persenSisa,
            'ambangPersen'     => $ambangPersen,
            'statusPagu'       => $statusPagu,
            'tahunAnggaran'    => $paguInfo['tahun'] ?? now()->year,
            'paguInfo'         => $paguInfo,
            'riwayatRealisasi' => $this->riwayatRealisasi(),
            'jumlahSpjCair'    => $this->spjCair()->count(),
        ];
    }


    /* =========================================================
       TOTAL ANGGARAN
       Jumlah seluruh baris anggaran_masters. Pagu tambahan
       (misal APBD-P) cukup di-insert sebagai baris baru.
    ========================================================= */

    public function totalAnggaran(): float
    {
        return (float) AnggaranMaster::sum('jumlah');
    }


    /* =========================================================
       SPJ YANG SUDAH CAIR
       Sama dengan halaman Data Anggaran: spjs.status = 'cair'.
    ========================================================= */

    protected function statusCair(): string
    {
        return (string) config('sipur.status_cair', 'cair');
    }

    protected function spjCair()
    {
        return Spj::query()->where('status', $this->statusCair());
    }


    /* =========================================================
       TOTAL REALISASI
       Jumlah spj_realisasis.jumlah dari SPJ yang sudah cair
       (definisi yang sama dengan halaman Data Anggaran).
    ========================================================= */

    public function totalRealisasi(): float
    {
        return (float) SpjRealisasi::query()
            ->whereHas('spj', function ($q) {
                $q->where('status', $this->statusCair());
            })
            ->sum('jumlah');
    }


    /* =========================================================
       INFO PAGU ("Pagu dimasukkan / Terakhir diperbarui /
       Diperbarui oleh"). Tabel anggaran_masters hanya punya
       created_by, jadi "diperbarui oleh" = pembuat baris pagu
       paling baru.
    ========================================================= */

    protected function paguInfo(): ?array
    {
        $pertama = AnggaranMaster::oldest('id')->first();

        if (! $pertama) {
            return null;
        }

        $terbaru = AnggaranMaster::with('creator')
            ->latest('updated_at')
            ->latest('id')
            ->first();

        return [
            'dimasukkan' => $this->formatTanggal($pertama->created_at),
            'diperbarui' => $this->formatTanggal($terbaru->updated_at),
            'oleh'       => optional($terbaru->creator)->name,
            'tahun'      => optional($terbaru->tanggal)->year ?? $terbaru->created_at->year,
        ];
    }


    /* =========================================================
       RIWAYAT REALISASI (SPJ yang sudah cair, terbaru dulu)
       Nominal per SPJ = jumlah item realisasinya, jadi total
       semua baris sama dengan Total Realisasi.
    ========================================================= */

    protected function riwayatRealisasi(int $batas = 10): Collection
    {
        return $this->spjCair()
            ->with(['user', 'subKegiatans'])
            ->withSum('realisasis', 'jumlah')
            ->orderByDesc('updated_at')
            ->take($batas)
            ->get()
            ->map(function ($spj) {
                return [
                    'judul'   => $this->judulSpj($spj),
                    'user'    => optional($spj->user)->name,
                    'bagian'  => $spj->bagian,
                    'tanggal' => $this->formatTanggal($spj->updated_at),
                    'nominal' => (float) $spj->realisasis_sum_jumlah,
                ];
            });
    }

    /**
     * Judul item riwayat = nama sub kegiatan pertama dari SPJ.
     * Kalau SPJ punya lebih dari satu sub kegiatan, ditambah "+N lain".
     */
    protected function judulSpj(Spj $spj): string
    {
        $nama = $spj->subKegiatans->pluck('nama')->filter()->values();

        if ($nama->isEmpty()) {
            return $spj->kode_spj ?: 'SPJ #' . $spj->id;
        }

        $judul = Str::limit($nama->first(), 80);

        return $nama->count() > 1
            ? $judul . ' +' . ($nama->count() - 1) . ' sub kegiatan lain'
            : $judul;
    }


    /* =========================================================
       FORMAT WAKTU (bahasa Indonesia)
    ========================================================= */

    protected function formatWaktu($waktu): string
    {
        return Carbon::parse($waktu)->locale('id')->translatedFormat('d M Y · H:i');
    }

    protected function formatTanggal($waktu): string
    {
        return Carbon::parse($waktu)->locale('id')->translatedFormat('d M Y');
    }
}