<?php

namespace App\Services;

use App\Models\PaguPlafon;
use App\Models\PaguSemester;
use App\Models\SpjSubKegiatan;
use App\Models\SubKegiatan;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| PAGU PER SEMESTER (SEMESTER DIBUKA MANUAL OLEH ADMIN)
|--------------------------------------------------------------------------
|
| Aturan:
|  - Semester TIDAK ditentukan tanggal. Semester berjalan = periode
|    terbaru di tabel pagu_semesters.
|  - Semester berganti hanya saat admin menekan "Buka Semester Baru"
|    (bukaSemesterBaru). Urutannya: Smt 1 -> Smt 2 (tahun sama)
|    -> Smt 1 (tahun berikutnya) -> dst.
|  - Saat dibuka, pagu dasar disalin dari semester sebelumnya sebagai
|    nilai awal, lalu admin tinggal mengedit yang berubah.
|  - Sisa terbawa (konsep B): sisa Semester 1 menambah Semester 2 dalam
|    tahun yang sama. Saat pindah ke tahun baru, sisa hangus.
|  - Pagu efektif = pagu dasar + sisa terbawa.
|
| Sinkron ke sub_kegiatans.pagu_anggaran
| --------------------------------------
| Bagian lain aplikasi (SPJ, laporan, dashboard) masih membaca kolom
| sub_kegiatans.pagu_anggaran dan menghitung sisa = pagu - total SPJ
| yang pernah diajukan (kumulatif). Supaya kode itu tetap benar tanpa
| diubah, kolom ini diisi JUMLAH pagu dasar Semester 1 s/d semester
| berjalan pada tahun yang sama. Dengan hitungan kumulatif itu, sisa
| semester lalu otomatis ikut terbawa:
|
|   Smt 2: (dasar1 + dasar2) - (terpakai1 + terpakai2)
|        =  dasar2 + (dasar1 - terpakai1) - terpakai2   <-- konsep B
|
*/

class PaguSemesterService
{
    /* ------------------------------------------------------------------
     | PERIODE
     ------------------------------------------------------------------ */

    /**
     * Semester berjalan = periode terbaru yang pernah dibuka.
     * Kalau belum ada data sama sekali, dipakai periode awal dari
     * config/pagu.php (default: tahun ini, Semester 1).
     *
     * @return array{0:int,1:int} [tahun, semester]
     */
    public function periodeBerjalan(): array
    {
        $terbaru = PaguSemester::query()
            ->orderByDesc('tahun')
            ->orderByDesc('semester')
            ->first(['tahun', 'semester']);

        if ($terbaru) {
            return [(int) $terbaru->tahun, (int) $terbaru->semester];
        }

        $tahunAwal = (int) (config('pagu.tahun_awal') ?: now()->year);
        $semesterAwal = (int) config('pagu.semester_awal', 1);

        return [$tahunAwal, in_array($semesterAwal, [1, 2], true) ? $semesterAwal : 1];
    }

    /** @return array{0:int,1:int} */
    public function periodeBerikutnya(int $tahun, int $semester): array
    {
        return $semester === 1 ? [$tahun, 2] : [$tahun + 1, 1];
    }

    public function label(int $tahun, int $semester): string
    {
        return 'Semester ' . $semester . ' - ' . $tahun;
    }

    public function labelBerjalan(): string
    {
        [$tahun, $semester] = $this->periodeBerjalan();

        return $this->label($tahun, $semester);
    }

    public function labelBerikutnya(): string
    {
        [$tahun, $semester] = $this->periodeBerjalan();

        [$tahunBaru, $semesterBaru] = $this->periodeBerikutnya($tahun, $semester);

        return $this->label($tahunBaru, $semesterBaru);
    }

    /* ------------------------------------------------------------------
     | DATA AWAL (SEKALI SAJA)
     ------------------------------------------------------------------ */

    /**
     * Kalau belum ada data pagu semester sama sekali, pagu_anggaran yang
     * sudah ada sekarang dijadikan pagu dasar periode awal. Setelah itu
     * TIDAK ada perubahan semester otomatis.
     */
    public function pastikanPeriodeBerjalan(): void
    {
        if (PaguSemester::query()->exists()) {
            return;
        }

        DB::transaction(function () {

            [$tahun, $semester] = $this->periodeBerjalan();

            $sekarang = now();

            $baris = [];

            foreach (SubKegiatan::query()->get(['id', 'pagu_anggaran']) as $sub) {
                $baris[] = [
                    'sub_kegiatan_id' => $sub->id,
                    'tahun' => $tahun,
                    'semester' => $semester,
                    'pagu_dasar' => (float) ($sub->pagu_anggaran ?? 0),
                    'sisa_terbawa' => 0,
                    'dibuka_pada' => null, // periode awal: tanpa batas bawah
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ];
            }

            foreach (array_chunk($baris, 500) as $potongan) {
                PaguSemester::insert($potongan);
            }

            $this->sinkronSemua($tahun, $semester);
        });
    }

    /* ------------------------------------------------------------------
     | BUKA SEMESTER BARU (DIPICU ADMIN)
     ------------------------------------------------------------------ */

    /**
     * Tutup semester berjalan, buka semester berikutnya:
     *  - pagu dasar disalin dari semester yang ditutup;
     *  - sisa terbawa dihitung kalau pindah Smt 1 -> Smt 2 (tahun sama),
     *    hangus kalau pindah ke tahun baru.
     *
     * @return array{0:int,1:int} periode baru [tahun, semester]
     */
    public function bukaSemesterBaru(): array
    {
        return DB::transaction(function () {

            $this->pastikanPeriodeBerjalan();

            [$tahunLalu, $semesterLalu] = $this->periodeBerjalan();

            [$tahunBaru, $semesterBaru] = $this->periodeBerikutnya($tahunLalu, $semesterLalu);

            $sekarang = now();

            $lalu = PaguSemester::where('tahun', $tahunLalu)
                ->where('semester', $semesterLalu)
                ->get();

            $bawaSisa = $semesterBaru === 2;

            $terpakai = $bawaSisa
                ? $this->terpakaiPerSub(optional($lalu->first())->dibuka_pada, $sekarang)
                : collect();

            $baris = [];

            foreach ($lalu as $row) {

                $efektifLalu = (float) $row->pagu_dasar + (float) $row->sisa_terbawa;

                $terbawa = $bawaSisa
                    ? max(0, $efektifLalu - (float) ($terpakai[$row->sub_kegiatan_id] ?? 0))
                    : 0;

                $baris[] = [
                    'sub_kegiatan_id' => $row->sub_kegiatan_id,
                    'tahun' => $tahunBaru,
                    'semester' => $semesterBaru,
                    'pagu_dasar' => (float) $row->pagu_dasar, // nilai awal, boleh diedit admin
                    'sisa_terbawa' => $terbawa,
                    'dibuka_pada' => $sekarang,
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ];
            }

            foreach (array_chunk($baris, 500) as $potongan) {
                PaguSemester::insert($potongan);
            }

            // Semester lama dianggap ditutup.
            PaguSemester::where('tahun', $tahunLalu)
                ->where('semester', $semesterLalu)
                ->whereNull('ditutup_pada')
                ->update(['ditutup_pada' => $sekarang]);

            $this->sinkronSemua($tahunBaru, $semesterBaru);

            return [$tahunBaru, $semesterBaru];
        });
    }

    /* ------------------------------------------------------------------
     | BACA DATA
     ------------------------------------------------------------------ */

    /** Pagu semester tertentu, di-key berdasarkan sub_kegiatan_id. */
    public function dataPeriode(int $tahun, int $semester): Collection
    {
        return PaguSemester::where('tahun', $tahun)
            ->where('semester', $semester)
            ->get()
            ->keyBy('sub_kegiatan_id');
    }

    /** Total pagu efektif (dasar + sisa terbawa) semester berjalan. */
    public function totalEfektifBerjalan(?int $kecualiSubKegiatanId = null): float
    {
        [$tahun, $semester] = $this->periodeBerjalan();

        return (float) PaguSemester::where('tahun', $tahun)
            ->where('semester', $semester)
            ->when(
                $kecualiSubKegiatanId !== null,
                fn ($q) => $q->where('sub_kegiatan_id', '!=', $kecualiSubKegiatanId)
            )
            ->sum(DB::raw('pagu_dasar + sisa_terbawa'));
    }

    /** Total sisa terbawa semester berjalan (semua Sub Kegiatan). */
    public function totalTerbawaBerjalan(?int $kecualiSubKegiatanId = null): float
    {
        [$tahun, $semester] = $this->periodeBerjalan();

        return (float) PaguSemester::where('tahun', $tahun)
            ->where('semester', $semester)
            ->when(
                $kecualiSubKegiatanId !== null,
                fn ($q) => $q->where('sub_kegiatan_id', '!=', $kecualiSubKegiatanId)
            )
            ->sum('sisa_terbawa');
    }

    /* ------------------------------------------------------------------
     | PLAFON PAGU PER SEMESTER
     ------------------------------------------------------------------
     |
     | Plafon = batas total pagu DASAR yang boleh dibagikan ke semua Sub
     | Kegiatan pada satu semester. Sisa terbawa dari Semester 1 menambah
     | yang bisa dipakai di Semester 2 (di luar plafon Semester 2).
     |
     | Plafon semester yang belum dibuka TERKUNCI: tersimpan, tetapi belum
     | menjadi batas alokasi. Dana Semester 2 tidak bisa dipakai di
     | Semester 1.
     |
     | Plafon kosong / 0 = belum diisi. Selama belum diisi, batas alokasi
     | memakai aturan lama (Total Anggaran SETDA).
     |
     */

    /** Plafon semester tertentu. null = belum diisi. */
    public function plafon(int $tahun, int $semester): ?float
    {
        $nilai = PaguPlafon::where('tahun', $tahun)
            ->where('semester', $semester)
            ->value('plafon');

        return $nilai !== null && (float) $nilai > 0
            ? (float) $nilai
            : null;
    }

    /** Plafon semester berjalan. null = belum diisi. */
    public function plafonBerjalan(): ?float
    {
        [$tahun, $semester] = $this->periodeBerjalan();

        return $this->plafon($tahun, $semester);
    }

    /**
     * Plafon Semester 2 yang masih terkunci (hanya ada selama Semester 1
     * berjalan). 0 kalau tidak ada.
     */
    public function plafonTerkunci(): float
    {
        [$tahun, $semester] = $this->periodeBerjalan();

        if ($semester !== 1) {
            return 0.0;
        }

        return (float) ($this->plafon($tahun, 2) ?? 0);
    }

    public function simpanPlafon(int $tahun, int $semester, float $nilai): void
    {
        PaguPlafon::updateOrCreate(
            ['tahun' => $tahun, 'semester' => $semester],
            ['plafon' => $nilai]
        );
    }

    /** Sisa terbawa Sub Kegiatan pada semester berjalan. */
    public function sisaTerbawaBerjalan(int $subKegiatanId): float
    {
        [$tahun, $semester] = $this->periodeBerjalan();

        return (float) PaguSemester::where('sub_kegiatan_id', $subKegiatanId)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->value('sisa_terbawa');
    }

    /**
     * Total anggaran yang sudah diajukan lewat SPJ untuk Sub Kegiatan ini
     * PADA TAHUN BERJALAN SAJA.
     *
     * Pembanding di kumulatifJikaDasar() adalah pagu satu tahun (Smt 1 s/d
     * semester berjalan), jadi SPJ tahun-tahun sebelumnya tidak boleh ikut
     * dihitung. Kalau ikut, pagu tahun baru dibandingkan dengan SPJ semua
     * tahun dan validasi menolak padahal pagunya tidak kosong.
     *
     * Tahun dibaca dari kolom created_at (sama seperti terpakaiPerSub).
     */
    public function terpakaiTotal(int $subKegiatanId): float
    {
        [$tahun] = $this->periodeBerjalan();

        return (float) SpjSubKegiatan::where('sub_kegiatan_id', $subKegiatanId)
            ->whereHas('spj') // abaikan baris yatim (SPJ induknya sudah tidak ada)
            ->whereYear('created_at', $tahun)
            ->sum('anggaran_diajukan');
    }

    /**
     * Sama seperti terpakaiTotal(), tapi untuk banyak Sub Kegiatan sekaligus
     * (dipakai form Ajukan SPJ). Hasil: [sub_kegiatan_id => total].
     */
    public function terpakaiPerSubTahunBerjalan(array $subKegiatanIds): Collection
    {
        [$tahun] = $this->periodeBerjalan();

        return SpjSubKegiatan::query()
            ->whereIn('sub_kegiatan_id', $subKegiatanIds)
            ->whereHas('spj')
            ->whereYear('created_at', $tahun)
            ->groupBy('sub_kegiatan_id')
            ->selectRaw('sub_kegiatan_id, SUM(anggaran_diajukan) as total')
            ->pluck('total', 'sub_kegiatan_id');
    }

    /**
     * Nilai sub_kegiatans.pagu_anggaran (kumulatif tahun ini) kalau pagu
     * dasar semester berjalan diubah menjadi $dasarBaru. Dipakai untuk
     * memastikan pagu tidak turun di bawah yang sudah diajukan lewat SPJ.
     */
    public function kumulatifJikaDasar(int $subKegiatanId, float $dasarBaru): float
    {
        [$tahun, $semester] = $this->periodeBerjalan();

        $semesterSebelumnya = (float) PaguSemester::where('sub_kegiatan_id', $subKegiatanId)
            ->where('tahun', $tahun)
            ->where('semester', '<', $semester)
            ->sum('pagu_dasar');

        return $semesterSebelumnya + $dasarBaru;
    }

    /* ------------------------------------------------------------------
     | TULIS DATA
     ------------------------------------------------------------------ */

    /** Simpan pagu dasar semester berjalan lalu sinkronkan ke sub_kegiatans. */
    public function setPaguDasar(SubKegiatan $sub, float $pagu): void
    {
        [$tahun, $semester] = $this->periodeBerjalan();

        PaguSemester::updateOrCreate(
            [
                'sub_kegiatan_id' => $sub->id,
                'tahun' => $tahun,
                'semester' => $semester,
            ],
            ['pagu_dasar' => $pagu]
        );

        $this->sinkronSub($sub->id);
    }

    /**
     * Dipakai saat pengajuan dibatalkan: pagu Sub Kegiatan ini pada tahun
     * berjalan dikosongkan, sehingga alokasi Total Anggaran SETDA bebas lagi.
     */
    public function kosongkan(SubKegiatan $sub): void
    {
        [$tahun] = $this->periodeBerjalan();

        PaguSemester::where('sub_kegiatan_id', $sub->id)
            ->where('tahun', $tahun)
            ->update(['pagu_dasar' => 0, 'sisa_terbawa' => 0]);

        $this->sinkronSub($sub->id);
    }

    /* ------------------------------------------------------------------
     | SINKRON KE sub_kegiatans.pagu_anggaran
     ------------------------------------------------------------------ */

    public function sinkronSub(int $subKegiatanId): void
    {
        [$tahun, $semester] = $this->periodeBerjalan();

        $kumulatif = (float) PaguSemester::where('sub_kegiatan_id', $subKegiatanId)
            ->where('tahun', $tahun)
            ->where('semester', '<=', $semester)
            ->sum('pagu_dasar');

        SubKegiatan::whereKey($subKegiatanId)->update(['pagu_anggaran' => $kumulatif]);
    }

    private function sinkronSemua(int $tahun, int $semester): void
    {
        $kumulatif = PaguSemester::where('tahun', $tahun)
            ->where('semester', '<=', $semester)
            ->groupBy('sub_kegiatan_id')
            ->selectRaw('sub_kegiatan_id, SUM(pagu_dasar) as total')
            ->pluck('total', 'sub_kegiatan_id');

        foreach ($kumulatif as $subId => $total) {
            SubKegiatan::whereKey($subId)->update(['pagu_anggaran' => (float) $total]);
        }
    }

    /* ------------------------------------------------------------------
     | TOTAL SPJ YANG DIAJUKAN PER SUB KEGIATAN DALAM SATU RENTANG
     ------------------------------------------------------------------
     |
     | Dipakai untuk menghitung sisa semester yang ditutup. Rentangnya:
     | dari saat semester itu dibuka sampai sekarang (saat semester baru
     | dibuka). Kalau semester itu adalah periode awal (dibuka_pada null),
     | tidak ada batas bawah.
     |
     | Kolom tanggal yang dipakai: created_at tabel spj_sub_kegiatans.
     | Kalau SPJ Anda punya kolom tanggal sendiri, ganti 'created_at'.
     |
     */

    private function terpakaiPerSub(?Carbon $dari, Carbon $sampai): Collection
    {
        return SpjSubKegiatan::query()
            ->whereHas('spj') // abaikan baris yatim (SPJ induknya sudah tidak ada)
            ->when($dari, fn ($q) => $q->where('created_at', '>=', $dari))
            ->where('created_at', '<=', $sampai)
            ->groupBy('sub_kegiatan_id')
            ->selectRaw('sub_kegiatan_id, SUM(anggaran_diajukan) as total')
            ->pluck('total', 'sub_kegiatan_id');
    }
}