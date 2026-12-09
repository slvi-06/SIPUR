<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Models\Kegiatan;
use App\Models\Rab;
use App\Models\Spj;
use App\Models\SpjSubKegiatan;
use App\Models\SpjRiwayat;
use App\Traits\DashboardMetricsTrait;
use App\Traits\RiwayatSpjTrait;

class LaporanController extends Controller
{
    use DashboardMetricsTrait;
    use RiwayatSpjTrait;

    /**
     * Bagian yang harus dibatasi untuk user yang sedang login.
     *
     * - role 'user'  -> hanya data bagiannya sendiri (bagian_id)
     * - admin / super_admin -> null (semua bagian)
     */
    protected function bagianFilter(): ?int
    {
        $user = Auth::user();

        if ($user && $user->role === 'user') {
            abort_unless(
                $user->bagian_id,
                422,
                'Akun Anda belum terhubung ke Bagian manapun. Hubungi admin.'
            );

            return (int) $user->bagian_id;
        }

        return null;
    }

    /**
     * Pecah teks pencarian menjadi kata-kata.
     *
     * Dipisah oleh spasi, titik koma, dan tanda "—" / "–" (format nama di
     * tabel Laporan: "SPJ87 — Nama Kegiatan"). Kata yang tidak punya huruf
     * atau angka dibuang. Kode rekening seperti 4.01.01.2.05 tetap utuh
     * karena titik tidak dipakai sebagai pemisah.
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

        // Batasi supaya query tidak terlalu berat.
        return array_slice(array_values(array_unique($hasil)), 0, 12);
    }

    public function index(Request $request)
    {
        $bagianId = $this->bagianFilter();

        // ==========================================================
        // Laporan = SATU BARIS PER SPJ (tidak digabung per Kegiatan).
        //
        // - Pagu      = total spj_sub_kegiatans.anggaran_diajukan
        //               milik SPJ itu (sama dengan sumber grafik).
        // - Realisasi = total spj_realisasis.jumlah, HANYA kalau
        //               status SPJ = 'cair'. Kalau tabel realisasi
        //               kosong tapi SPJ sudah cair, dipakai
        //               kolom spjs.nominal_cair.
        // - Status    = diturunkan dari status SPJ yang asli.
        //
        // Format array $laporan sama dengan versi lama, ditambah
        // 'spj_id' supaya tombol Status / Riwayat membuka data
        // SPJ di baris itu.
        // ==========================================================

        $query = Spj::with([
            'spjSubKegiatans.subKegiatan.kegiatan',
            'realisasis',
        ]);

        // Role 'user' hanya melihat SPJ yang menyentuh bagiannya.
        if ($bagianId) {
            $query->whereHas('spjSubKegiatans.subKegiatan', function ($q) use ($bagianId) {
                $q->where('bagian_id', $bagianId);
            });
        }

        // ----------------------------------------------------------
        // PENCARIAN
        //
        // Teks pencarian dipecah per kata, dan SETIAP kata harus
        // ketemu di salah satu kolom berikut:
        //   - kode SPJ
        //   - kode / nama Sub Kegiatan
        //   - kode rekening / nama Kegiatan
        // ----------------------------------------------------------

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

        $spjs = $query
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id')
            ->get();

        $laporan = [];
        $totalPagu = 0;
        $totalRealisasi = 0;
        $totalSisa = 0;

        foreach ($spjs as $spj) {

            // ---------- PAGU: total nominal yang diajukan ----------
            $pagu = (float) $spj->spjSubKegiatans->sum('anggaran_diajukan');

            // ---------- REALISASI: hanya kalau SPJ sudah cair ----------
            $statusSpj = strtolower(trim((string) $spj->status));

            $realisasi = 0;

            if ($statusSpj === 'cair') {
                $realisasi = (float) $spj->realisasis->sum('jumlah');

                if ($realisasi <= 0) {
                    $realisasi = (float) ($spj->nominal_cair ?? 0);
                }
            }

            $sisa = $pagu - $realisasi;
            if ($sisa < 0) {
                $sisa = 0;
            }

            $persentase = $pagu > 0
                ? ($realisasi / $pagu) * 100
                : 0;

            // ---------- KEGIATAN YANG TERSENTUH SPJ INI ----------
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

            // ---------- STATUS ----------
            // cair      -> Selesai         (hijau)
            // disetujui -> Berjalan        (biru, tinggal dicairkan)
            // lainnya   -> Belum Berjalan  (kuning: menunggu / revisi)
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

        $chartData = $this->getChartPaguRealisasiPerBulan();

        $chartLabels = $chartData['chartLabels'];
        $chartPagu = $chartData['chartPagu'];
        $chartRealisasi = $chartData['chartRealisasi'];

        return view('backend.laporan.index', compact(
            'laporan',
            'totalPagu',
            'totalRealisasi',
            'totalSisa',
            'totalPersentase',
            'chartLabels',
            'chartPagu',
            'chartRealisasi'
        ));
    }

    /**
     * =========================================================
     * POPUP PROGRES SPJ + RIWAYAT REVISI
     * =========================================================
     * Dengan parameter ?spj=ID (dikirim halaman Laporan):
     *
     *   - ?mode=progres : tampilan Progres SPJ yang baru
     *     (read-only, view partials.progres_spj), SPJ itu saja.
     *
     *   - ?mode=riwayat : Riwayat Revisi, semua SPJ di Kegiatan
     *     ini, SPJ itu diberi tag "SPJ ini"
     *     (RiwayatSpjTrait::tampilPopupRiwayat).
     *
     * SPJ harus menyentuh Kegiatan ini (dan bagian user), jadi
     * tidak bisa dipakai untuk mengintip SPJ orang lain.
     *
     * Tanpa parameter ?spj= : perilaku lama, riwayat verifikasi semua
     * SPJ di Kegiatan ini lewat partials.riwayat-verifikasi
     * (tetap dipakai halaman lain, tidak diubah).
     */
    public function riwayat(Request $request, Kegiatan $kegiatan)
    {
        $bagianId = $this->bagianFilter();

        if ($bagianId) {
            // User tidak boleh membuka riwayat kegiatan yang bukan miliknya.
            abort_unless(
                $kegiatan->subKegiatans()->where('bagian_id', $bagianId)->exists(),
                403
            );
        }

        if ($request->filled('spj')) {

            // Klik Status -> Progres SPJ (tampilan baru, read-only).
            if ($request->query('mode') === 'progres') {
                return $this->tampilProgresSpj($kegiatan, $bagianId, (int) $request->spj);
            }

            // Tombol Riwayat (kolom Aksi) -> tetap seperti sebelumnya.
            return $this->tampilPopupRiwayat($kegiatan, $bagianId, (int) $request->spj);
        }

        // ---------- perilaku lama ----------

        $spjIds = SpjSubKegiatan::whereHas(
                'subKegiatan',
                function ($q) use ($kegiatan, $bagianId) {
                    $q->where('kegiatan_id', $kegiatan->id);

                    if ($bagianId) {
                        $q->where('bagian_id', $bagianId);
                    }
                }
            )
            ->pluck('spj_id')
            ->unique();

        $riwayats = SpjRiwayat::whereIn('spj_id', $spjIds)
            ->with(['user', 'spj'])
            ->latest()
            ->get();

        return view('partials.riwayat-verifikasi', compact(
            'kegiatan',
            'riwayats'
        ));
    }

    /**
     * =========================================================
     * PROGRES SPJ (READ ONLY) UNTUK POPUP
     * =========================================================
     * Data disusun sama dengan SpjController::show():
     *   $spj, $rabsBySubKegiatan, $totalDiajukan, $sisaAnggaran.
     *
     * Kalau terjadi error, pesan aslinya ditulis ke log dan
     * ditampilkan di dalam popup (hanya untuk admin / super admin;
     * user biasa melihat pesan umum). Blok dengan class "rv-galat"
     * dibaca oleh JavaScript halaman Laporan.
     */
    protected function tampilProgresSpj(Kegiatan $kegiatan, ?int $bagianId, int $spjId)
    {
        try {

            abort_unless(
                View::exists('partials.progres_spj'),
                500,
                'File view partials/progres_spj.blade.php tidak ditemukan. Simpan di resources/views/partials/.'
            );

            // SPJ harus menyentuh kegiatan ini (dan bagian user),
            // supaya tidak bisa dipakai mengintip SPJ orang lain.
            $spj = Spj::whereKey($spjId)
                ->whereHas('spjSubKegiatans.subKegiatan', function ($q) use ($kegiatan, $bagianId) {
                    $q->where('kegiatan_id', $kegiatan->id);

                    if ($bagianId) {
                        $q->where('bagian_id', $bagianId);
                    }
                })
                ->firstOrFail();

            $spj->load([
                'user',
                'spjSubKegiatans.subKegiatan.kegiatan',
                'realisasis',
                'riwayats.user',
            ]);

            // Sama dengan SpjController::show().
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

            // render() sekarang supaya error di dalam Blade ikut tertangkap.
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

            // Pesan abort (403 / 422 / ...) dibiarkan seperti biasa,
            // kecuali 500 buatan di atas yang ikut ditampilkan di popup.
            if ($e->getStatusCode() !== 500) {
                throw $e;
            }

            return $this->galatPopupProgres($e);

        } catch (\Throwable $e) {

            Log::error('Popup Progres SPJ gagal', [
                'spj_id'   => $spjId,
                'user_id'  => Auth::id(),
                'error'    => $e->getMessage(),
                'file'     => $e->getFile(),
                'line'     => $e->getLine(),
            ]);

            return $this->galatPopupProgres($e);
        }
    }

    /**
     * Isi popup saat Progres SPJ gagal dimuat.
     * Detail teknis hanya untuk admin / super admin.
     */
    protected function galatPopupProgres(\Throwable $e)
    {
        $user = Auth::user();

        $admin = $user && in_array($user->role, ['admin', 'super_admin'], true);

        $detail = $admin
            ? '<div class="alert alert-danger small mb-0" style="word-break:break-word;">'
                . '<strong>Penyebab (hanya terlihat admin):</strong><br>'
                . e($e->getMessage())
                . '<br><span class="text-muted">'
                . e(basename($e->getFile())) . ' baris ' . (int) $e->getLine()
                . '</span></div>'
            : '<div class="small text-muted">Hubungi admin bila masalah berlanjut.</div>';

        return response(
            '<div class="rv-galat">' . $detail . '</div>',
            500
        );
    }
}