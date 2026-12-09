<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\Rab;
use App\Models\Spj;
use App\Models\SpjRealisasi;
use App\Models\SpjRiwayat;
use App\Models\SpjSubKegiatan;
use App\Traits\RiwayatSpjTrait;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class LaporanController extends Controller
{
    use RiwayatSpjTrait;

    protected function allowAccess(): void
    {
        abort_unless(
            Auth::check() && Auth::user()->role === 'user',
            403,
            'Hanya staff Bagian yang dapat mengakses Laporan ini.'
        );

        abort_unless(
            Auth::user()->bagian_id,
            422,
            'Akun Anda belum terhubung ke Bagian manapun. Hubungi admin.'
        );
    }

    /**
     * Pecah teks pencarian menjadi kata-kata (sama seperti versi admin).
     * Dipisah spasi, titik koma, dan tanda "—" / "–".
     *
     * @return string[]
     */
    protected function pecahKataPencarian(string $search): array
    {
        $kata = preg_split('/[\s;—–]+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $hasil = [];

        foreach ($kata as $k) {
            $k = trim($k, " \t\n\r,;:-—–");

            if ($k === '' || !preg_match('/[\p{L}\p{N}]/u', $k)) {
                continue;
            }

            $hasil[] = $k;
        }

        return array_slice(array_values(array_unique($hasil)), 0, 12);
    }

    public function index(Request $request)
    {
        $this->allowAccess();

        $bagianId = Auth::user()->bagian_id;

        // ==========================================================
        // Laporan Bagian = SATU BARIS PER SPJ (sama seperti admin),
        // tapi hanya SPJ milik Bagian user yang sedang login.
        //
        // - Pagu      = total spj_sub_kegiatans.anggaran_diajukan SPJ itu
        // - Realisasi = total spj_realisasis.jumlah, HANYA kalau status
        //               SPJ = 'cair' (kalau kosong, pakai nominal_cair)
        // - Status    = diturunkan dari status SPJ yang asli
        // ==========================================================

        $query = Spj::with([
            'spjSubKegiatans.subKegiatan.kegiatan',
            'realisasis',
        ])->where('bagian_id', $bagianId);

        if ($request->filled('search')) {

            $kataKunci = $this->pecahKataPencarian(trim((string) $request->search));

            foreach ($kataKunci as $kata) {

                $like = '%' . addcslashes($kata, '%_\\') . '%';

                $query->where(function ($q) use ($like) {

                    $q->where('kode_spj', 'like', $like)

                        ->orWhereHas('spjSubKegiatans.subKegiatan', function ($s) use ($like) {
                            $s->where('kode', 'like', $like)
                                ->orWhere('nama', 'like', $like);
                        })

                        ->orWhereHas('spjSubKegiatans.subKegiatan.kegiatan', function ($k) use ($like) {
                            $k->where('kode_rekening', 'like', $like)
                                ->orWhere('nama_kegiatan', 'like', $like);
                        });
                });
            }
        }

        $spjLaporan = $query
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id')
            ->get();

        $laporan = [];
        $totalPagu = 0;
        $totalRealisasi = 0;
        $totalSisa = 0;

        foreach ($spjLaporan as $spj) {

            $pagu = (float) $spj->spjSubKegiatans->sum('anggaran_diajukan');

            $statusSpj = strtolower(trim((string) $spj->status));

            $realisasi = 0;

            if ($statusSpj === 'cair') {
                $realisasi = (float) $spj->realisasis->sum('jumlah');

                if ($realisasi <= 0) {
                    $realisasi = (float) ($spj->nominal_cair ?? 0);
                }
            }

            $sisa = max($pagu - $realisasi, 0);

            $persentase = $pagu > 0
                ? ($realisasi / $pagu) * 100
                : 0;

            $kegiatansSpj = $spj->spjSubKegiatans
                ->map(function ($row) {
                    return optional($row->subKegiatan)->kegiatan;
                })
                ->filter()
                ->unique('id')
                ->values();

            $kodeRekening = $kegiatansSpj->pluck('kode_rekening')->implode(', ');
            $namaKegiatan = $kegiatansSpj->pluck('nama_kegiatan')->implode('; ');

            $kodeSpj = $spj->kode_spj ?: ('SPJ #' . $spj->id);

            // cair -> Selesai, disetujui -> Berjalan, lainnya -> Belum Berjalan
            if ($pagu <= 0) {
                $status = 'Belum Ada Anggaran';
            } elseif ($statusSpj === 'cair') {
                $status = 'Selesai';
            } elseif ($statusSpj === 'disetujui') {
                $status = 'Berjalan';
            } else {
                $status = 'Belum Berjalan';
            }

            $laporan[] = [
                // id kegiatan pertama -> dipakai untuk route Riwayat
                'id' => optional($kegiatansSpj->first())->id,
                'spj_id' => $spj->id,
                'kode_spj' => $kodeSpj,
                'status_spj' => $statusSpj,
                'kode_rekening' => $kodeRekening !== '' ? $kodeRekening : '-',
                'nama_kegiatan' => $kodeSpj . ' — ' . ($namaKegiatan !== '' ? $namaKegiatan : 'Tanpa kegiatan'),
                'pagu' => $pagu,
                'realisasi' => $realisasi,
                'sisa' => $sisa,
                'persentase' => round($persentase, 2),
                'status' => $status,
            ];

            $totalPagu += $pagu;
            $totalRealisasi += $realisasi;
            $totalSisa += $sisa;
        }

        $totalPersentase = $totalPagu > 0
            ? ($totalRealisasi / $totalPagu) * 100
            : 0;

        $tahun = now()->year;

        $namaBulan = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Ags',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $chartLabels = [];
        $chartPagu = [];
        $chartRealisasi = [];

        for ($bulan = 1; $bulan <= 12; $bulan++) {

            $paguBulan = (float) SpjSubKegiatan::whereHas(
                    'subKegiatan',
                    function ($q) use ($bagianId) {
                        $q->where('bagian_id', $bagianId);
                    }
                )
                ->whereYear('created_at', $tahun)
                ->whereMonth('created_at', $bulan)
                ->sum('anggaran_diajukan');

            $realisasiBulan = (float) SpjRealisasi::whereHas(
                    'spj',
                    function ($q) use ($tahun, $bulan, $bagianId) {
                        $q->where('status', 'cair')
                            ->where('bagian_id', $bagianId)
                            ->whereYear('updated_at', $tahun)
                            ->whereMonth('updated_at', $bulan);
                    }
                )
                ->sum('jumlah');

            $chartLabels[] = $namaBulan[$bulan];
            $chartPagu[] = $paguBulan;
            $chartRealisasi[] = $realisasiBulan;
        }

        $spjs = Spj::with(['subKegiatan.kegiatan', 'subKegiatans.kegiatan'])
            ->where('bagian_id', $bagianId)
            ->latest()
            ->get();

        $totalSpj = $spjs->count();
        $spjMenunggu = $spjs->where('status', 'menunggu')->count();
        $spjRevisi = $spjs->where('status', 'revisi')->count();
        $spjDisetujui = $spjs->where('status', 'disetujui')->count();
        $spjCair = $spjs->where('status', 'cair')->count();

        return view('user.laporan.index', compact(
            'laporan',
            'totalPagu',
            'totalRealisasi',
            'totalSisa',
            'totalPersentase',
            'chartLabels',
            'chartPagu',
            'chartRealisasi',
            'spjs',
            'totalSpj',
            'spjMenunggu',
            'spjRevisi',
            'spjDisetujui',
            'spjCair'
        ));
    }

    /**
     * Popup Progres SPJ + Riwayat Revisi, hanya untuk SPJ milik Bagian
     * user yang sedang login.
     *
     * Dengan ?spj=ID :
     *   - ?mode=progres : Progres SPJ tampilan baru (read-only,
     *     view partials.progres_spj), sama seperti di admin.
     *   - selain itu    : Riwayat Revisi (partials.riwayat_spj).
     * Tanpa ?spj=    : perilaku lama (partials.riwayat-verifikasi).
     */
    public function riwayat(Request $request, Kegiatan $kegiatan)
    {
        $this->allowAccess();

        $bagianId = (int) Auth::user()->bagian_id;

        if ($request->filled('spj')) {

            if ($request->query('mode') === 'progres') {
                return $this->tampilProgresSpj($kegiatan, $bagianId, (int) $request->spj);
            }

            return $this->tampilPopupRiwayat($kegiatan, $bagianId, (int) $request->spj);
        }

        // ---------- perilaku lama ----------

        $spjIds = SpjSubKegiatan::whereHas(
                'subKegiatan',
                function ($q) use ($kegiatan, $bagianId) {
                    $q->where('kegiatan_id', $kegiatan->id)
                        ->where('bagian_id', $bagianId);
                }
            )
            ->pluck('spj_id')
            ->unique();

        $riwayats = SpjRiwayat::whereIn('spj_id', $spjIds)
            ->whereHas('spj', function ($q) use ($bagianId) {
                $q->where('bagian_id', $bagianId);
            })
            ->with(['user', 'spj'])
            ->latest()
            ->get();

        return view('partials.riwayat-verifikasi', compact(
            'kegiatan',
            'riwayats'
        ));
    }

    /**
     * Progres SPJ (read-only) untuk popup user.
     *
     * SPJ harus milik Bagian user DAN menyentuh Kegiatan ini, jadi
     * user tidak bisa mengintip SPJ Bagian lain lewat URL.
     * Data disusun sama dengan SpjController::show().
     */
    protected function tampilProgresSpj(Kegiatan $kegiatan, int $bagianId, int $spjId)
    {
        try {

            abort_unless(
                View::exists('partials.progres_spj'),
                500,
                'File view partials/progres_spj.blade.php tidak ditemukan.'
            );

            $spj = Spj::whereKey($spjId)
                ->where('bagian_id', $bagianId)
                ->whereHas('spjSubKegiatans.subKegiatan', function ($q) use ($kegiatan, $bagianId) {
                    $q->where('kegiatan_id', $kegiatan->id)
                        ->where('bagian_id', $bagianId);
                })
                ->firstOrFail();

            $spj->load([
                'user',
                'spjSubKegiatans.subKegiatan.kegiatan',
                'realisasis',
                'riwayats.user',
            ]);

            $rabsBySubKegiatan = Rab::where('spj_id', $spj->id)
                ->with(['details' => function ($query) {
                    $query->orderBy('id')
                        ->with([
                            'correctedBy',
                            'dokumenItems' => function ($q) {
                                $q->with('masterDokumen')->orderBy('master_dokumen_id');
                            },
                        ]);
                }])
                ->orderBy('id')
                ->get()
                ->groupBy('sub_kegiatan_id');

            $totalDiajukan = (float) $spj->spjSubKegiatans->sum('anggaran_diajukan');

            $totalRealisasiSpj = (float) $spj->realisasis->sum('jumlah');

            $sisaAnggaran = max(0, $totalDiajukan - $totalRealisasiSpj);

            return response(
                view('partials.progres_spj', compact(
                    'spj',
                    'rabsBySubKegiatan',
                    'totalDiajukan',
                    'sisaAnggaran'
                ))->render()
            );

        } catch (ModelNotFoundException $e) {

            abort(404);

        } catch (HttpException $e) {

            if ($e->getStatusCode() !== 500) {
                throw $e;
            }

            return response(
                '<div class="rv-galat"><div class="small text-muted">'
                . e($e->getMessage())
                . '</div></div>',
                500
            );

        } catch (\Throwable $e) {

            Log::error('Popup Progres SPJ (user) gagal', [
                'spj_id'  => $spjId,
                'user_id' => Auth::id(),
                'error'   => $e->getMessage(),
                'file'    => $e->getFile(),
                'line'    => $e->getLine(),
            ]);

            return response(
                '<div class="rv-galat"><div class="small text-muted">'
                . 'Progres SPJ gagal dimuat. Hubungi admin bila masalah berlanjut.'
                . '</div></div>',
                500
            );
        }
    }
}