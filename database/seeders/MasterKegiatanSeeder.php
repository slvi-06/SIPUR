<?php

namespace Database\Seeders;

use App\Models\Bagian;
use App\Models\Kegiatan;
use App\Models\SubKegiatan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class MasterKegiatanSeeder extends Seeder
{
    /**
     * File master resmi yang dipakai untuk mengisi:
     * Bagian -> Kegiatan -> Sub Kegiatan.
     *
     * File TIDAK di-upload dari halaman web.
     * Seeder ini dijalankan oleh developer/admin server
     * saat master perlu disinkronkan.
     */
    private const MASTER_FILE = 'database/data/DATA KEGIATAN SETDA.xlsx';

    public function run(): void
    {
        $path = base_path(self::MASTER_FILE);

        if (! is_file($path)) {
            throw new RuntimeException(
                "File master kegiatan tidak ditemukan: {$path}"
            );
        }

        $spreadsheet = IOFactory::load($path);
        $worksheet = $spreadsheet->getSheet(0);

        $rows = $worksheet->toArray(
            null,
            true,
            true,
            false
        );

        if (empty($rows)) {
            throw new RuntimeException(
                'File master kegiatan tidak memiliki data.'
            );
        }

        [$headerIndex, $columns] = $this->findColumns($rows);

        $jumlahBagian = 0;
        $jumlahKegiatan = 0;
        $jumlahSubKegiatan = 0;
        $jumlahDiupdate = 0;
        $jumlahDilewati = 0;

        DB::transaction(function () use (
            $rows,
            $headerIndex,
            $columns,
            &$jumlahBagian,
            &$jumlahKegiatan,
            &$jumlahSubKegiatan,
            &$jumlahDiupdate,
            &$jumlahDilewati
        ): void {

            $currentBagian = null;
            $currentKodeKegiatan = null;
            $currentNamaKegiatan = null;

            foreach (
                array_slice($rows, $headerIndex + 1)
                as $rowIndex => $row
            ) {

                /*
                |--------------------------------------------------------------------------
                | BACA DATA EXCEL
                |--------------------------------------------------------------------------
                */

                $bagianExcel = $this->cleanValue(
                    $row[$columns['bagian']] ?? null
                );

                $kodeExcel = $this->cleanValue(
                    $row[$columns['kode']] ?? null
                );

                $namaKegiatanExcel = $this->cleanValue(
                    $row[$columns['kegiatan']] ?? null
                );

                $kodeSub = $this->cleanValue(
                    $row[$columns['kode_sub']] ?? null
                );

                $namaSub = $this->cleanValue(
                    $row[$columns['sub_kegiatan']] ?? null
                );

                /*
                |--------------------------------------------------------------------------
                | FORWARD FILL BAGIAN
                |--------------------------------------------------------------------------
                |
                | Excel menggunakan merge/blank cells.
                | Kalau Bagian kosong, gunakan Bagian sebelumnya.
                |
                */

                if ($bagianExcel !== '') {
                    $currentBagian = $bagianExcel;
                }

                /*
                |--------------------------------------------------------------------------
                | KODE KEGIATAN
                |--------------------------------------------------------------------------
                */

                if ($kodeExcel !== '') {
                    $currentKodeKegiatan = $kodeExcel;
                }

                /*
                |--------------------------------------------------------------------------
                | NAMA KEGIATAN
                |--------------------------------------------------------------------------
                */

                if ($namaKegiatanExcel !== '') {

                    $namaBerubah =
                        $currentNamaKegiatan !== $namaKegiatanExcel;

                    $currentNamaKegiatan = $namaKegiatanExcel;

                    /*
                    |--------------------------------------------------------------------------
                    | KASUS HUKUM
                    |--------------------------------------------------------------------------
                    |
                    | Ada nama kegiatan tetapi kode kegiatan kosong.
                    | Kode induk diambil dari kode Sub Kegiatan.
                    |
                    */

                    if (
                        $kodeExcel === '' &&
                        $namaBerubah
                    ) {

                        $kodeHasilInfer =
                            $this->inferActivityCodeFromSubCode(
                                $kodeSub
                            );

                        if ($kodeHasilInfer !== null) {
                            $currentKodeKegiatan =
                                $kodeHasilInfer;
                        }
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | BARIS KOSONG / SEPARATOR
                |--------------------------------------------------------------------------
                */

                if (
                    $kodeSub === '' ||
                    $namaSub === ''
                ) {
                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | VALIDASI BAGIAN
                |--------------------------------------------------------------------------
                */

                if (
                    $currentBagian === null ||
                    $currentBagian === ''
                ) {

                    $jumlahDilewati++;

                    $this->warnSkipped(
                        $rowIndex + $headerIndex + 2,
                        'Bagian kosong'
                    );

                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | VALIDASI KEGIATAN
                |--------------------------------------------------------------------------
                */

                if (
                    $currentKodeKegiatan === null ||
                    $currentKodeKegiatan === '' ||
                    $currentNamaKegiatan === null ||
                    $currentNamaKegiatan === ''
                ) {

                    $jumlahDilewati++;

                    $this->warnSkipped(
                        $rowIndex + $headerIndex + 2,
                        'Kegiatan tidak lengkap'
                    );

                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | CARI / BUAT BAGIAN
                |--------------------------------------------------------------------------
                */

                $bagian = Bagian::whereRaw(
                    'LOWER(TRIM(nama)) = ?',
                    [
                        mb_strtolower(
                            trim($currentBagian)
                        )
                    ]
                )->first();

                if (! $bagian) {

                    $bagian = Bagian::create([
                        'nama' => trim($currentBagian),
                        'slug' => Str::slug(
                            trim($currentBagian)
                        ),
                    ]);

                    $jumlahBagian++;
                }

                /*
                |--------------------------------------------------------------------------
                | CARI / BUAT KEGIATAN
                |--------------------------------------------------------------------------
                |
                | Identitas Kegiatan:
                | kode_rekening + nama_kegiatan
                |
                | BUKAN kode saja.
                |
                */

                $kegiatan = Kegiatan::where(
                    'kode_rekening',
                    $currentKodeKegiatan
                )
                ->where(
                    'nama_kegiatan',
                    $currentNamaKegiatan
                )
                ->first();

                if (! $kegiatan) {

                    $kegiatan = Kegiatan::create([
                        'kode_rekening' =>
                            $currentKodeKegiatan,

                        'nama_kegiatan' =>
                            $currentNamaKegiatan,
                    ]);

                    $jumlahKegiatan++;
                }

                /*
                |--------------------------------------------------------------------------
                | CARI SUB KEGIATAN MASTER
                |--------------------------------------------------------------------------
                |
                | Identitas:
                | Kegiatan + Bagian + Kode Sub Kegiatan
                |
                */

                $sub = SubKegiatan::where(
                    'kegiatan_id',
                    $kegiatan->id
                )
                ->where(
                    'bagian_id',
                    $bagian->id
                )
                ->where(
                    'kode',
                    $kodeSub
                )
                ->first();

                /*
                |--------------------------------------------------------------------------
                | SUB KEGIATAN BELUM ADA
                |--------------------------------------------------------------------------
                |
                | Ini adalah DATA MASTER.
                |
                | Jadi:
                |
                | diajukan = false
                |
                | Artinya belum diajukan oleh Bagian.
                |
                */

                if (! $sub) {

                    SubKegiatan::create([
                        'kegiatan_id' =>
                            $kegiatan->id,

                        'bagian_id' =>
                            $bagian->id,

                        'kode' =>
                            $kodeSub,

                        'nama' =>
                            $namaSub,

                        'pagu_anggaran' =>
                            0,

                        'diajukan' =>
                            false,
                    ]);

                    $jumlahSubKegiatan++;

                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | SUB KEGIATAN SUDAH ADA
                |--------------------------------------------------------------------------
                |
                | PENTING:
                |
                | Jangan pernah mengubah diajukan menjadi false
                | kalau ternyata user sudah pernah mengajukannya.
                |
                | Seeder hanya menyinkronkan nama master.
                |
                */

                if ($sub->nama !== $namaSub) {

                    $sub->update([
                        'nama' => $namaSub,
                    ]);

                    $jumlahDiupdate++;
                }
            }
        });

        /*
        |--------------------------------------------------------------------------
        | HASIL SEEDER
        |--------------------------------------------------------------------------
        */

        $this->command?->info(
            'Master kegiatan berhasil disinkronkan.'
        );

        $this->command?->line(
            "- Bagian baru       : {$jumlahBagian}"
        );

        $this->command?->line(
            "- Kegiatan baru     : {$jumlahKegiatan}"
        );

        $this->command?->line(
            "- Sub Kegiatan baru : {$jumlahSubKegiatan}"
        );

        $this->command?->line(
            "- Sub Kegiatan update: {$jumlahDiupdate}"
        );

        $this->command?->line(
            "- Baris dilewati    : {$jumlahDilewati}"
        );
    }

    /**
     * Cari header secara fleksibel.
     *
     * Header Excel:
     *
     * no
     * kode
     * kegiatan
     * kode sub kegaiatan
     * sub kegiatan
     * bagian
     */
    private function findColumns(array $rows): array
    {
        $headerIndex = null;
        $columns = [];

        foreach ($rows as $index => $row) {

            $normalized = array_map(
                fn ($value) =>
                    $this->normalizeHeader($value),
                $row
            );

            $map = [];

            foreach (
                $normalized as $columnIndex => $header
            ) {

                if ($header !== '') {
                    $map[$header] = $columnIndex;
                }
            }

            $kode = $this->findHeader(
                $map,
                ['kode']
            );

            $kegiatan = $this->findHeader(
                $map,
                ['kegiatan']
            );

            $bagian = $this->findHeader(
                $map,
                ['bagian']
            );

            $kodeSub = null;
            $subKegiatan = null;

            foreach (
                $map as $header => $columnIndex
            ) {

                if (
                    $kodeSub === null &&
                    str_contains(
                        $header,
                        'kode sub'
                    )
                ) {

                    $kodeSub = $columnIndex;
                }

                if (
                    $subKegiatan === null &&
                    str_contains(
                        $header,
                        'sub kegiatan'
                    ) &&
                    ! str_contains(
                        $header,
                        'kode'
                    )
                ) {

                    $subKegiatan = $columnIndex;
                }
            }

            if (
                $kode !== null &&
                $kegiatan !== null &&
                $kodeSub !== null &&
                $subKegiatan !== null &&
                $bagian !== null
            ) {

                $headerIndex = $index;

                $columns = [
                    'kode' =>
                        $kode,

                    'kegiatan' =>
                        $kegiatan,

                    'kode_sub' =>
                        $kodeSub,

                    'sub_kegiatan' =>
                        $subKegiatan,

                    'bagian' =>
                        $bagian,
                ];

                break;
            }
        }

        if ($headerIndex === null) {

            throw new RuntimeException(
                'Header master kegiatan tidak ditemukan. ' .
                'Pastikan ada kolom: kode, kegiatan, ' .
                'kode sub kegaiatan, sub kegiatan, bagian.'
            );
        }

        return [
            $headerIndex,
            $columns,
        ];
    }

    /**
     * Cari nama header.
     */
    private function findHeader(
        array $map,
        array $possibleNames
    ): ?int {

        foreach ($possibleNames as $name) {

            $normalized =
                $this->normalizeHeader($name);

            if (
                array_key_exists(
                    $normalized,
                    $map
                )
            ) {

                return $map[$normalized];
            }
        }

        return null;
    }

    /**
     * Normalisasi header Excel.
     */
    private function normalizeHeader(
        mixed $value
    ): string {

        if ($value === null) {
            return '';
        }

        $value = trim((string) $value);

        /*
        |--------------------------------------------------------------------------
        | Hapus BOM UTF-8
        |--------------------------------------------------------------------------
        */

        $value = preg_replace(
            '/^\xEF\xBB\xBF/',
            '',
            $value
        );

        /*
        |--------------------------------------------------------------------------
        | Rapikan spasi
        |--------------------------------------------------------------------------
        */

        $value = preg_replace(
            '/\s+/',
            ' ',
            $value
        );

        return mb_strtolower(
            trim($value)
        );
    }

    /**
     * Bersihkan nilai Excel.
     */
    private function cleanValue(
        mixed $value
    ): string {

        if ($value === null) {
            return '';
        }

        $value = trim((string) $value);

        $value = preg_replace(
            '/\s+/',
            ' ',
            $value
        );

        return trim($value);
    }

    /**
     * Ambil kode kegiatan dari kode Sub Kegiatan.
     *
     * Contoh:
     *
     * 4-01.02.2.03.001
     *
     * menjadi:
     *
     * 4-01.02.2.03
     */
    private function inferActivityCodeFromSubCode(
        ?string $subCode
    ): ?string {

        if (! $subCode) {
            return null;
        }

        $subCode = trim($subCode);

        $lastDot = strrpos(
            $subCode,
            '.'
        );

        $lastDash = strrpos(
            $subCode,
            '-'
        );

        $position = max(
            $lastDot !== false
                ? $lastDot
                : -1,

            $lastDash !== false
                ? $lastDash
                : -1
        );

        if ($position <= 0) {
            return null;
        }

        return trim(
            substr(
                $subCode,
                0,
                $position
            )
        );
    }

    /**
     * Tampilkan warning baris yang dilewati.
     */
    private function warnSkipped(
        int $excelRow,
        string $reason
    ): void {

        $this->command?->warn(
            "Baris Excel {$excelRow} dilewati: {$reason}."
        );
    }
}