<?php

namespace App\Imports;

use App\Services\PaguSemesterService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\ToCollection;

/**
 * Import URAIAN BELANJA MASTER dari dokumen SPD yang diunggah admin.
 *
 * Mengisi tabel master_uraian_belanjas untuk tahun + semester BERJALAN
 * (PaguSemesterService), yang dibaca form Ajukan SPJ lewat tombol
 * "Ambil Data Anggaran".
 *
 * FORMAT FILE (tabel SPD):
 *   No | Kode | Nama | Anggaran | Akumulasi SPD Sebelumnya | Jumlah SPD Periode ini | Sisa
 *
 * Cara membaca baris (berdasarkan KODE, bukan posisi kolom tetap):
 *   - kode Sub Kegiatan : 6 segmen, segmen terakhir 3 atau 4 digit,
 *                         mis. 4.01.01.2.01.0001 atau 4-01.02.2.03.003
 *   - kode Rekening     : diawali "5." dan minimal 6 segmen,
 *                         mis. 5.1.01.01.001.00078 -> disimpan sebagai uraian
 *                         milik Sub Kegiatan di atasnya
 *   - baris lain (urusan, program, kegiatan, induk rekening 5.1 / 5.1.01 dst)
 *     dilewati dan memutus Sub Kegiatan yang sedang aktif.
 *
 * Tanda hubung dan titik dianggap sama, dan angka terakhir dibaca sebagai
 * angka, jadi "4-01.02.2.03.003" dan "4.01.02.2.03.0003" dicocokkan ke
 * Sub Kegiatan yang sama di database.
 *
 * DIUBAH: selain kode rekening, uraian, dan ANGGARAN, sekarang dibaca juga
 *   - Akumulasi SPD Sebelumnya -> master_uraian_belanjas.akumulasi_sebelumnya
 *   - Jumlah SPD Periode ini   -> master_uraian_belanjas.jumlah_periode_ini
 * Angka diambil berurutan dari sel ANGKA terisi setelah kolom nama:
 * Anggaran, Akumulasi, Periode ini, Sisa. Kalau jumlah angka dalam satu
 * baris kurang dari 4 (urutannya tidak bisa dipastikan), kedua nilai itu
 * tidak dibaca untuk baris tersebut dan kodenya dicatat di
 * 'angka_tidak_lengkap'. Anggaran tetap dibaca seperti biasa.
 *
 * Kalau kolom baru belum ada di database (migration belum dijalankan),
 * import tetap jalan seperti dulu dan kedua angka itu dilewati.
 *
 * Sinkronisasi per Sub Kegiatan yang ada di file: baris baru ditambah,
 * baris berubah diperbarui, baris yang sudah tidak ada di file dihapus.
 * Sub Kegiatan yang tidak ada di file tidak disentuh.
 */
class MasterUraianImport implements ToCollection
{
    protected array $results = [
        'tahun'                => null,
        'semester'             => null,
        'rekening_terbaca'     => 0,
        'sub_diproses'         => 0,
        'baru'                 => 0,
        'diperbarui'           => 0,
        'tidak_berubah'        => 0,
        'dihapus'              => 0,
        'angka_realisasi_terbaca' => 0,
        'angka_tidak_lengkap'  => [],
        'kolom_angka_belum_ada' => false,
        'sub_tidak_ditemukan'  => [],
        'duplikat'             => [],
        'dilewati_tanpa_angka' => [],
    ];

    protected bool $sheetDibaca = false;

    protected bool $kolomAngkaAda = false;

    public function collection(Collection $rows)
    {
        // Dipakai kalau importer dijalankan lewat Excel::import (sheet pertama saja).
        if ($this->sheetDibaca) {
            return;
        }

        $this->sheetDibaca = true;

        $this->proses($rows);
    }

    /**
     * Dipanggil langsung oleh AnggaranController::importMaster() dengan
     * baris dari sheet yang SUDAH terdeteksi berisi tabel SPD (mis. sheet
     * "Table 2"), jadi tidak terpaku pada sheet pertama.
     */
    public function prosesBaris(array $rows): void
    {
        $this->sheetDibaca = true;

        $this->proses(collect($rows));
    }

    protected function proses(Collection $rows): void
    {
        $paguService = app(PaguSemesterService::class);

        $paguService->pastikanPeriodeBerjalan();

        [$tahun, $semester] = $paguService->periodeBerjalan();

        $this->results['tahun'] = (int) $tahun;
        $this->results['semester'] = $semester;

        $this->kolomAngkaAda =
            Schema::hasColumn('master_uraian_belanjas', 'akumulasi_sebelumnya')
            && Schema::hasColumn('master_uraian_belanjas', 'jumlah_periode_ini');

        $this->results['kolom_angka_belum_ada'] = !$this->kolomAngkaAda;

        $perSub = $this->bacaBaris($rows);

        // Peta kode Sub Kegiatan di database (sudah dinormalkan) -> daftar id.
        $petaSub = [];

        foreach (DB::table('sub_kegiatans')->get(['id', 'kode']) as $s) {
            $petaSub[$this->kunciKode((string) $s->kode)][] = (int) $s->id;
        }

        DB::transaction(function () use ($perSub, $petaSub, $tahun, $semester) {

            foreach ($perSub as $kodeSub => $items) {

                $subIds = collect($petaSub[$this->kunciKode($kodeSub)] ?? []);

                if ($subIds->isEmpty()) {
                    $this->results['sub_tidak_ditemukan'][] = $kodeSub;
                    continue;
                }

                foreach ($subIds as $subId) {
                    $this->simpanSub((int) $subId, $items, $tahun, $semester);
                }

                $this->results['sub_diproses']++;
            }

        });
    }

    /*
    |--------------------------------------------------------------------------
    | BACA BARIS EXCEL
    | -> [ kode_sub => [ {kode_rekening, uraian, anggaran,
    |                     akumulasi_sebelumnya, jumlah_periode_ini}, ... ] ]
    |--------------------------------------------------------------------------
    */

    protected function bacaBaris(Collection $rows): array
    {
        $perSub = [];
        $subAktif = null;
        $sudahAda = [];

        foreach ($rows as $row) {

            $cells = $row instanceof Collection ? $row->toArray() : (array) $row;
            $cells = array_values($cells);

            // Cari sel kode pada 4 kolom pertama (kolom "No." tidak berisi titik).
            $kodeIdx = null;
            $kode = '';
            $nama = '';
            $namaIdx = null;

            foreach (array_slice($cells, 0, 4, true) as $i => $cell) {

                $t = $this->teks($cell);

                if ($t === '') {
                    continue;
                }

                // Kode saja. Titik dan tanda hubung sama-sama diterima.
                if (preg_match('/^\d+(?:[.\-]\d+)+$/', $t)) {
                    $kodeIdx = $i;
                    $kode = $this->normalisasiKode($t);
                    break;
                }

                // Kode dan nama dalam satu sel: "5.1.01.01.001.00078 Belanja ..."
                if (preg_match('/^(\d+(?:[.\-]\d+)+)\s+(.+)$/u', $t, $m)) {
                    $kodeIdx = $i;
                    $kode = $this->normalisasiKode($m[1]);
                    $nama = $m[2];
                    $namaIdx = $i;
                    break;
                }
            }

            if ($kodeIdx === null) {
                continue;
            }

            $jumlahSegmen = substr_count($kode, '.') + 1;

            // ---- Baris Sub Kegiatan (segmen terakhir 3 atau 4 digit) ----
            if (
                !str_starts_with($kode, '5.')
                && $jumlahSegmen === 6
                && preg_match('/^\d+\.\d+\.\d+\.\d+\.\d+\.\d{3,4}$/', $kode)
            ) {
                $subAktif = $kode;
                continue;
            }

            // ---- Baris lain yang bukan rekening: putus Sub Kegiatan aktif ----
            if (!str_starts_with($kode, '5.')) {
                $subAktif = null;
                continue;
            }

            // ---- Induk rekening (5.1, 5.1.01, ...) atau belum ada Sub Kegiatan ----
            if ($jumlahSegmen < 6 || $subAktif === null) {
                continue;
            }

            // ---- Baris rekening belanja ----

            if ($namaIdx === null) {
                foreach ($cells as $i => $cell) {
                    if ($i <= $kodeIdx) {
                        continue;
                    }
                    $t = $this->teks($cell);
                    if ($t !== '') {
                        $nama = $t;
                        $namaIdx = $i;
                        break;
                    }
                }
            }

            if ($namaIdx === null) {
                $namaIdx = $kodeIdx;
            }

            // Semua sel terisi setelah kolom nama, berurutan:
            // [0] Anggaran, [1] Akumulasi SPD Sebelumnya,
            // [2] Jumlah SPD Periode ini, [3] Sisa.
            $angka = [];

            foreach ($cells as $i => $cell) {

                if ($i <= $namaIdx) {
                    continue;
                }

                if ($this->teks($cell) === '') {
                    continue;
                }

                $angka[] = $this->parseRupiah($cell);
            }

            $anggaran = $angka[0] ?? null;

            if ($anggaran === null) {
                $this->results['dilewati_tanpa_angka'][] = $kode;
                continue;
            }

            // Akumulasi & Periode ini hanya dibaca kalau keempat angka ada.
            $akumulasi = null;
            $periodeIni = null;

            if (count($angka) >= 4) {

                $akumulasi = $angka[1];
                $periodeIni = $angka[2];

                if ($akumulasi !== null && $periodeIni !== null) {
                    $this->results['angka_realisasi_terbaca']++;
                } else {
                    $akumulasi = null;
                    $periodeIni = null;
                    $this->results['angka_tidak_lengkap'][] = $subAktif . ' / ' . $kode;
                }

            } else {

                $this->results['angka_tidak_lengkap'][] = $subAktif . ' / ' . $kode;
            }

            $this->results['rekening_terbaca']++;

            $kunci = $subAktif . '|' . mb_strtolower($kode);

            if (isset($sudahAda[$kunci])) {
                $this->results['duplikat'][] = $subAktif . ' / ' . $kode;
                continue;
            }

            $sudahAda[$kunci] = true;

            $perSub[$subAktif][] = [
                'kode_rekening'        => $kode,
                'uraian'               => $nama !== '' ? $nama : $kode,
                'anggaran'             => $anggaran,
                'akumulasi_sebelumnya' => $akumulasi,
                'jumlah_periode_ini'   => $periodeIni,
            ];
        }

        return $perSub;
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN SATU SUB KEGIATAN (SINKRON)
    |--------------------------------------------------------------------------
    */

    protected function simpanSub(int $subId, array $items, $tahun, $semester): void
    {
        $now = now();

        $existing = DB::table('master_uraian_belanjas')
            ->where('sub_kegiatan_id', $subId)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->get()
            ->keyBy(fn ($r) => mb_strtolower(trim((string) $r->kode_rekening)));

        $kodeDiFile = [];

        foreach ($items as $index => $item) {

            $urutan = $index + 1;
            $key = mb_strtolower($item['kode_rekening']);
            $kodeDiFile[$key] = true;

            $ada = $existing->get($key);

            // Kolom angka tambahan (hanya kalau kolomnya sudah ada).
            $tambahan = [];

            if ($this->kolomAngkaAda) {
                $tambahan = [
                    'akumulasi_sebelumnya' => $item['akumulasi_sebelumnya'],
                    'jumlah_periode_ini'   => $item['jumlah_periode_ini'],
                ];
            }

            if (!$ada) {

                DB::table('master_uraian_belanjas')->insert([
                    'sub_kegiatan_id' => $subId,
                    'tahun'           => $tahun,
                    'semester'        => $semester,
                    'kode_rekening'   => $item['kode_rekening'],
                    'uraian'          => $item['uraian'],
                    'anggaran'        => $item['anggaran'],
                    'urutan'          => $urutan,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ] + $tambahan);

                $this->results['baru']++;

                continue;
            }

            $sama = (string) $ada->uraian === (string) $item['uraian']
                && abs((float) $ada->anggaran - (float) $item['anggaran']) < 0.005;

            if ($sama && $this->kolomAngkaAda) {
                $sama = $this->angkaSama($ada->akumulasi_sebelumnya ?? null, $item['akumulasi_sebelumnya'])
                    && $this->angkaSama($ada->jumlah_periode_ini ?? null, $item['jumlah_periode_ini']);
            }

            if ($sama) {

                // Urutan saja yang bergeser: perbarui tanpa mengubah updated_at.
                if ((int) $ada->urutan !== $urutan) {
                    DB::table('master_uraian_belanjas')
                        ->where('id', $ada->id)
                        ->update(['urutan' => $urutan]);
                }

                $this->results['tidak_berubah']++;

                continue;
            }

            DB::table('master_uraian_belanjas')
                ->where('id', $ada->id)
                ->update([
                    'uraian'     => $item['uraian'],
                    'anggaran'   => $item['anggaran'],
                    'urutan'     => $urutan,
                    'updated_at' => $now,
                ] + $tambahan);

            $this->results['diperbarui']++;
        }

        // Baris lama yang sudah tidak ada di file.
        $hapusIds = $existing
            ->filter(fn ($r, $key) => !isset($kodeDiFile[$key]))
            ->pluck('id')
            ->all();

        if (!empty($hapusIds)) {

            DB::table('master_uraian_belanjas')
                ->whereIn('id', $hapusIds)
                ->delete();

            $this->results['dihapus'] += count($hapusIds);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER
    |--------------------------------------------------------------------------
    */

    // Bandingkan dua angka yang boleh null.
    protected function angkaSama($lama, $baru): bool
    {
        if ($lama === null || $baru === null) {
            return $lama === null && $baru === null;
        }

        return abs((float) $lama - (float) $baru) < 0.005;
    }

    // "4-01.02.2.03.003" -> "4.01.02.2.03.003"
    protected function normalisasiKode(string $kode): string
    {
        return str_replace('-', '.', trim($kode));
    }

    // Kunci pembanding: tanda hubung = titik, dan segmen terakhir dibaca
    // sebagai angka, jadi "003" dan "0003" dianggap sama.
    protected function kunciKode(string $kode): string
    {
        $seg = explode('.', $this->normalisasiKode($kode));
        $terakhir = array_pop($seg);

        $seg[] = (string) (int) $terakhir;

        return implode('.', $seg);
    }

    protected function teks($value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_float($value) || is_int($value)) {
            $value = (string) $value;
        }

        $value = str_replace("\xC2\xA0", ' ', (string) $value);

        return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    }

    /**
     * Ubah "Rp92.982.157.139,00", "Rp4,674,000.00 ", "Rp0.00", atau angka
     * biasa jadi float. Pemisah desimal ditentukan dari pola, jadi format
     * Indonesia dan format Inggris yang tercampur di satu file tetap terbaca.
     */
    protected function parseRupiah($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $v = $this->teks($value);
        $v = preg_replace('/rp\.?|idr/i', '', $v) ?? $v;
        $v = str_replace(' ', '', $v);

        $negatif = false;

        if (preg_match('/^\((.*)\)$/', $v, $m)) {
            $negatif = true;
            $v = $m[1];
        }

        if (str_starts_with($v, '-')) {
            $negatif = true;
            $v = ltrim($v, '-');
        }

        $v = preg_replace('/[^0-9.,]/', '', $v) ?? '';

        if ($v === '') {
            return null;
        }

        $posTitik = strrpos($v, '.');
        $posKoma = strrpos($v, ',');

        if ($posTitik !== false && $posKoma !== false) {

            // Yang paling kanan = pemisah desimal, yang lain = ribuan.
            if ($posKoma > $posTitik) {
                $v = str_replace('.', '', $v);
                $v = str_replace(',', '.', $v);
            } else {
                $v = str_replace(',', '', $v);
            }

        } elseif ($posTitik !== false || $posKoma !== false) {

            $pemisah = $posKoma !== false ? ',' : '.';
            $bagian = explode($pemisah, $v);
            $belakang = end($bagian);

            // Muncul lebih dari sekali, atau diikuti tepat 3 digit: ribuan.
            $ribuan = count($bagian) > 2
                || (strlen($belakang) === 3 && $bagian[0] !== '0');

            $v = $ribuan
                ? str_replace($pemisah, '', $v)
                : str_replace($pemisah, '.', $v);
        }

        if (!is_numeric($v)) {
            return null;
        }

        $hasil = (float) $v;

        return $negatif ? -$hasil : $hasil;
    }

    public function getResults(): array
    {
        return $this->results;
    }
}