<?php

namespace App\Services;

use App\Models\Gu;
use App\Models\Spj;
use App\Models\UangPersediaan;
use App\Models\UpIsiUlang;

/**
 * Ringkasan kas Uang Persediaan (UP) untuk card dashboard & halaman SPMGU.
 *
 * Saldo Kas UP = Modal UP
 *                - total SPJ di GU yang SUDAH DIAJUKAN
 *                + total SP2D-GU yang sudah cair
 *                + total Isi Ulang Kas UP.
 *
 * - Saldo BERKURANG saat GU diajukan (draft belum mengurangi), sebesar total SPJ di dalam GU itu
 *   (angka: spjs.nominal_cair).
 * - Saldo BERTAMBAH saat admin menginput nomor SP2D + jumlah SP2D (gus.jumlah_sp2d)
 *   dan GU ditandai cair.
 * - Saldo BERTAMBAH juga saat admin memakai tombol Isi Ulang Kas UP
 *   (nomor SP2D + jumlah, tersimpan di tabel up_isi_ulangs).
 *
 * Contoh: modal 5 jt. GU 1 (SPJ 4 jt) diajukan -> saldo 1 jt.
 *         SP2D GU 1 diinput 4 jt -> saldo 5 jt. SPJ berikutnya masuk GU 2.
 *         Isi ulang kas 2 jt -> saldo 7 jt.
 *
 * Perhitungan per tahun anggaran (mengikuti gus.tahun).
 * Kalau mau memakai anggaran_diajukan, ubah HANYA di method hitungDiajukan() di bawah.
 */
class UangPersediaanService
{
    public function ringkasan(?int $tahun = null): array
    {
        $tahun = $tahun ?: (int) now()->year;

        $modal     = (float) (UangPersediaan::where('tahun', $tahun)->value('modal') ?? 0);
        $diajukan  = $this->hitungDiajukan($tahun);
        $pemulihan = $this->hitungPemulihan($tahun);
        $isiUlang  = $this->hitungIsiUlang($tahun);
        $saldo     = $modal - $diajukan + $pemulihan + $isiUlang;

        /* pemakaian = uang yang sudah keluar dan belum diganti (SP2D GU maupun isi ulang) */
        $terpakai = $diajukan - $pemulihan;
        $kasAwal  = $modal + $isiUlang;
        $persen   = $kasAwal > 0 ? round(($terpakai / $kasAwal) * 100, 1) : 0;

        $guKe = Gu::where('tahun', $tahun)
            ->whereIn('status', [Gu::STATUS_DIAJUKAN, Gu::STATUS_SP2D_CAIR])
            ->count();

        return [
            'tahun'     => $tahun,
            'modal'     => $modal,
            'terpakai'  => $terpakai,
            'pemulihan' => $pemulihan,
            'isi_ulang' => $isiUlang,
            'saldo'     => $saldo,
            'persen'    => $persen,
            'gu_ke'     => $guKe,
        ];
    }

    /** total SPJ di GU yang sudah diajukan (status diajukan atau sp2d_cair). Draft tidak dihitung. */
    protected function hitungDiajukan(int $tahun): float
    {
        $tabelGu = (new Gu)->getTable();

        return (float) Spj::query()
            ->whereIn('gu_id', function ($sub) use ($tahun, $tabelGu) {
                $sub->select('id')
                    ->from($tabelGu)
                    ->where('tahun', $tahun)
                    ->whereIn('status', [Gu::STATUS_DIAJUKAN, Gu::STATUS_SP2D_CAIR]);
            })
            ->sum('nominal_cair');
    }

    /** total jumlah SP2D-GU yang sudah diinput admin (hanya GU berstatus sp2d_cair). */
    protected function hitungPemulihan(int $tahun): float
    {
        return (float) Gu::query()
            ->where('tahun', $tahun)
            ->where('status', Gu::STATUS_SP2D_CAIR)
            ->sum('jumlah_sp2d');
    }

    /** total Isi Ulang Kas UP pada tahun ini (tabel up_isi_ulangs). */
    protected function hitungIsiUlang(int $tahun): float
    {
        return (float) UpIsiUlang::query()
            ->where('tahun', $tahun)
            ->sum('jumlah');
    }
}