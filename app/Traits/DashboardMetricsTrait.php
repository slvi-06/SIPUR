<?php

namespace App\Traits;

use App\Models\AnggaranMaster;
use App\Models\Kegiatan;
use App\Models\Spj;
use App\Models\SpjRealisasi;
use App\Models\SpjSubKegiatan;

/**
 * =========================================================
 * DASHBOARD METRICS TRAIT
 * =========================================================
 *
 * Satu-satunya "sumber kebenaran" untuk rumus:
 * - Total Anggaran & Sisa Anggaran
 * - Grafik Pagu vs Realisasi per Kegiatan
 * - Grafik Pagu vs Realisasi per Bulan
 * - Aktivitas Terbaru (dari SPJ)
 *
 * Dipakai bareng oleh AdminController & SuperAdminController
 * supaya Dashboard Admin dan Dashboard Super Admin TIDAK PERNAH
 * beda angka lagi — karena keduanya memanggil method yang sama,
 * bukan menulis ulang query masing-masing.
 *
 * Setiap kali method ini dipanggil, query dijalankan langsung
 * ke database saat itu juga (tidak ada cache), sehingga hasilnya
 * selalu data terbaru saat halaman/endpoint dipanggil.
 */
trait DashboardMetricsTrait
{
    /**
     * Total Anggaran, Total Realisasi Cair, dan Sisa Anggaran.
     *
     * - Total Anggaran      = SUM(jumlah) dari anggaran_masters
     *                         (master budget, diinput manual admin).
     * - Total Realisasi Cair = SUM(jumlah) dari spj_realisasis,
     *                         HANYA untuk SPJ berstatus 'cair'.
     * - Sisa Anggaran       = Total Anggaran - Total Realisasi Cair
     *                         (tidak boleh negatif).
     */
    protected function getRingkasanAnggaran(): array
    {
        $totalAnggaran = (float) AnggaranMaster::sum('jumlah');

        $totalRealisasiCair = (float) SpjRealisasi::whereHas('spj', function ($q) {
            $q->where('status', 'cair');
        })->sum('jumlah');

        $sisaAnggaran = max($totalAnggaran - $totalRealisasiCair, 0);

        return [
            'totalAnggaran' => $totalAnggaran,
            'totalRealisasiCair' => $totalRealisasiCair,
            'sisaAnggaran' => $sisaAnggaran,
        ];
    }

    /**
     * Data grafik "Pagu vs Realisasi" per Kegiatan.
     * Rumusnya sama persis dengan LaporanController::index(),
     * supaya Dashboard Admin, Dashboard Super Admin, dan halaman
     * Laporan selalu menampilkan angka yang identik.
     *
     * Catatan: grafik ini sengaja tetap memakai pagu MASTER
     * (sub_kegiatans.pagu_anggaran), bukan nilai yang diajukan
     * per-SPJ, karena tujuannya membandingkan pagu induk vs
     * realisasi cair per Kegiatan — bukan per bulan pengajuan.
     */
    protected function getChartPaguRealisasiPerKegiatan(): array
    {
        $kegiatans = Kegiatan::with([
            'subKegiatans.realisasis' => function ($q) {
                $q->whereHas('spj', function ($q2) {
                    $q2->where('status', 'cair');
                });
            },
        ])
            ->orderBy('kode_rekening')
            ->get();

        $chartLabels = [];
        $chartPagu = [];
        $chartRealisasi = [];

        foreach ($kegiatans as $kegiatan) {

            $paguKegiatan = 0;
            $realisasiKegiatan = 0;

            foreach ($kegiatan->subKegiatans as $sub) {

                $paguKegiatan += (float) ($sub->pagu_anggaran ?? 0);

                $realisasiKegiatan += (float) $sub->realisasis->sum('jumlah');
            }

            $chartLabels[] = $kegiatan->nama_kegiatan;
            $chartPagu[] = $paguKegiatan;
            $chartRealisasi[] = $realisasiKegiatan;
        }

        return [
            'chartLabels' => $chartLabels,
            'chartPagu' => $chartPagu,
            'chartRealisasi' => $chartRealisasi,
        ];
    }

    /**
     * Data grafik "Pagu vs Realisasi" per BULAN (tahun berjalan).
     *
     * - Pagu per bulan      = SUM(anggaran_diajukan) dari
     *                         spj_sub_kegiatans yang dibuat
     *                         (created_at) pada bulan itu.
     *                         Ini adalah nilai yang benar-benar
     *                         diisi user di form "Ajukan SPJ",
     *                         BUKAN pagu master sub kegiatan —
     *                         supaya tiap pengajuan SPJ langsung
     *                         tercermin di grafik bulan itu juga,
     *                         dan tidak dihitung dobel kalau ada
     *                         beberapa SPJ untuk sub kegiatan yang
     *                         sama di bulan yang sama.
     * - Realisasi per bulan = SUM(jumlah) dari SpjRealisasi yang
     *                         SPJ-nya berstatus 'cair' dan CAIR
     *                         (updated_at) pada bulan itu.
     */
    protected function getChartPaguRealisasiPerBulan(?int $tahun = null): array
    {
        $tahun = $tahun ?? now()->year;

        $namaBulan = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Ags',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $chartLabels = [];
        $chartPagu = [];
        $chartRealisasi = [];

        for ($bulan = 1; $bulan <= 12; $bulan++) {

            // PAGU: dari nilai yang diajukan (anggaran_diajukan) di
            // spj_sub_kegiatans, berdasarkan kapan baris itu dibuat
            // (created_at), yaitu saat SPJ diajukan.
            $paguBulan = (float) SpjSubKegiatan::whereYear('created_at', $tahun)
                ->whereMonth('created_at', $bulan)
                ->sum('anggaran_diajukan');

            // REALISASI: dari SpjRealisasi yang SPJ-nya cair (updated_at) bulan ini
            $realisasiBulan = (float) SpjRealisasi::whereHas('spj', function ($q) use ($tahun, $bulan) {
                $q->where('status', 'cair')
                    ->whereYear('updated_at', $tahun)
                    ->whereMonth('updated_at', $bulan);
            })->sum('jumlah');

            $chartLabels[] = $namaBulan[$bulan];
            $chartPagu[] = $paguBulan;
            $chartRealisasi[] = $realisasiBulan;
        }

        return [
            'chartLabels' => $chartLabels,
            'chartPagu' => $chartPagu,
            'chartRealisasi' => $chartRealisasi,
        ];
    }

    /**
     * Aktivitas terbaru dari SPJ (dipakai di kedua dashboard).
     * 'waktu_manusiawi' disertakan supaya bisa langsung dipakai
     * oleh endpoint JSON (polling) tanpa perlu Carbon di sisi JS.
     */
    protected function getAktivitasTerbaru(int $limit = 5)
    {
        return Spj::with(['subKegiatan', 'user'])
            ->latest('updated_at')
            ->take($limit)
            ->get()
            ->map(function ($spj) {

                $namaKegiatan = $spj->subKegiatan->nama ?? $spj->kode_spj;
                $namaUser     = $spj->user->name ?? 'User';
                $bagian       = $spj->user->bagian ?? '-';

                $keterangan = match ($spj->status) {
                    'menunggu' => "{$namaUser} (Bagian {$bagian}) mengajukan SPJ Kegiatan {$namaKegiatan}",
                    'revisi' => "{$namaUser} (Bagian {$bagian}) - SPJ Kegiatan {$namaKegiatan} dikembalikan untuk revisi",
                    'disetujui' => "{$namaUser} (Bagian {$bagian}) - SPJ Kegiatan {$namaKegiatan} disetujui",
                    'cair' => "{$namaUser} (Bagian {$bagian}) - SP2D Kegiatan {$namaKegiatan} diterbitkan",
                    default => "{$namaUser} (Bagian {$bagian}) memperbarui SPJ Kegiatan {$namaKegiatan}",
                };

                return [
                    'keterangan' => $keterangan,
                    'nama' => $namaUser,
                    'bagian' => $bagian,
                    'status' => $spj->status,
                    'waktu' => $spj->updated_at,
                    'waktu_manusiawi' => optional($spj->updated_at)->diffForHumans(),
                ];

            });
    }
}