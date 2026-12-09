<?php

namespace App\Imports;

use App\Models\Kegiatan;
use App\Models\Notification;
use App\Models\Rab;
use App\Models\RabDetail;
use App\Models\Spj;
use App\Models\SpjRealisasi;
use App\Models\SpjRiwayat;
use App\Models\SpjSubKegiatan;
use App\Models\SubKegiatan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class SpjImport implements ToCollection, WithHeadingRow
{
    protected array $results = [
        'berhasil' => [],
        'peringatan' => [],
        'gagal' => [],
    ];

    public function collection(Collection $rows)
    {
        if ($rows->isEmpty()) {
            throw new \Exception('File Excel tidak memiliki data.');
        }

        /*
        |--------------------------------------------------------------------------
        | BERSIHKAN BARIS KOSONG
        |--------------------------------------------------------------------------
        */

        $rows = $rows->filter(function ($row) {
            foreach ($row as $value) {
                if ($value !== null && trim((string) $value) !== '') {
                    return true;
                }
            }

            return false;
        })->values();

        if ($rows->isEmpty()) {
            throw new \Exception('File Excel hanya berisi baris kosong.');
        }

        /*
        |--------------------------------------------------------------------------
        | GROUP BERDASARKAN KODE SPJ
        |--------------------------------------------------------------------------
        |
        | Satu SPJ boleh mempunyai banyak:
        | - sub kegiatan
        | - RAB
        | - detail RAB
        | - realisasi
        |
        */

        $groups = $rows->groupBy(function ($row) {
            return $this->clean($row['kode_spj'] ?? '');
        });

        foreach ($groups as $kodeSpj => $spjRows) {

            if ($kodeSpj === '') {
                $this->results['gagal'][] = [
                    'kode_spj' => '-',
                    'pesan' => 'Kode SPJ kosong.',
                ];

                continue;
            }

            try {

                DB::transaction(function () use ($kodeSpj, $spjRows) {

                    $this->processSpj(
                        $kodeSpj,
                        $spjRows->values()
                    );

                });

            } catch (\Throwable $e) {

                $this->results['gagal'][] = [
                    'kode_spj' => $kodeSpj,
                    'pesan' => $e->getMessage(),
                ];
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PROSES SATU SPJ
    |--------------------------------------------------------------------------
    */

    protected function processSpj(
        string $kodeSpj,
        Collection $rows
    ): void {

        $first = $rows->first();

        /*
        |--------------------------------------------------------------------------
        | DATA UTAMA
        |--------------------------------------------------------------------------
        */

        $tanggalPengajuan = $this->parseDate(
            $first['tanggal_pengajuan'] ?? null
        );

        $userId = Auth::id();

        /*
        |--------------------------------------------------------------------------
        | CARI / BUAT SPJ
        |--------------------------------------------------------------------------
        */

        $spj = Spj::where('kode_spj', $kodeSpj)->first();

        if ($spj) {

            if (
                Auth::check() &&
                in_array(Auth::user()->role, ['user']) &&
                (int) $spj->user_id !== (int) Auth::id()
            ) {
                throw new \Exception(
                    "SPJ {$kodeSpj} bukan milik akun Anda."
                );
            }

            $statusSebelum = $spj->status;

            $spj->update([
                'tanggal_pengajuan' => $tanggalPengajuan,
                'tanggal_update' => now(),
                'status' => 'menunggu',
                'catatan_revisi' => null,
            ]);

        } else {

            $statusSebelum = null;

            $spj = Spj::create([
                'kode_spj' => $kodeSpj,
                'sub_kegiatan_id' => null,
                'user_id' => $userId,
                'tanggal_pengajuan' => $tanggalPengajuan,
                'tanggal_update' => now(),
                'status' => 'menunggu',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | RESET DATA LAMA
        |--------------------------------------------------------------------------
        |
        | Import ulang dengan kode SPJ yang sama berarti sinkronisasi.
        |
        */

        SpjRealisasi::where('spj_id', $spj->id)->delete();

        SpjSubKegiatan::where('spj_id', $spj->id)->delete();

        /*
        |--------------------------------------------------------------------------
        | MAP SUB KEGIATAN
        |--------------------------------------------------------------------------
        */

        $subKegiatanMap = [];

        foreach ($rows as $row) {

            $kodeKegiatan = $this->clean(
                $row['kode_kegiatan'] ?? ''
            );

            $namaKegiatan = $this->clean(
                $row['nama_kegiatan'] ?? ''
            );

            $kodeSub = $this->clean(
                $row['kode_sub_kegiatan'] ?? ''
            );

            $namaSub = $this->clean(
                $row['nama_sub_kegiatan'] ?? ''
            );

            if ($kodeKegiatan === '') {
                throw new \Exception(
                    "Kode kegiatan kosong pada SPJ {$kodeSpj}."
                );
            }

            if ($kodeSub === '') {
                throw new \Exception(
                    "Kode sub kegiatan kosong pada SPJ {$kodeSpj}."
                );
            }

            /*
            |--------------------------------------------------------------------------
            | CREATE / UPDATE KEGIATAN
            |--------------------------------------------------------------------------
            */

            $kegiatan = Kegiatan::firstOrNew([
                'kode_rekening' => $kodeKegiatan,
            ]);

            if ($namaKegiatan !== '') {
                $kegiatan->nama_kegiatan = $namaKegiatan;
            }

            $kegiatan->save();

            /*
            |--------------------------------------------------------------------------
            | CREATE / UPDATE SUB KEGIATAN
            |--------------------------------------------------------------------------
            */

            $sub = SubKegiatan::firstOrNew([
                'kegiatan_id' => $kegiatan->id,
                'kode' => $kodeSub,
            ]);

            if ($namaSub !== '') {
                $sub->nama = $namaSub;
            }

            $pagu = $this->parseNumber(
                $row['pagu_anggaran'] ?? null
            );

            // Pagu hanya boleh diisi/diubah oleh admin. Rute spj.import
            // bisa dipakai pengaju (role user), jadi kolom pagu_anggaran
            // di Excel diabaikan untuk mereka. Pagu diisi admin lewat
            // halaman Data Anggaran (atau import master) yang sudah
            // dijaga batas Total Anggaran SETDA.
            if (
                $pagu !== null
                && Auth::check()
                && in_array(Auth::user()->role, ['admin', 'super_admin'], true)
            ) {
                $sub->pagu_anggaran = $pagu;
            }

            /*
            |--------------------------------------------------------------------------
            | RENJA
            |--------------------------------------------------------------------------
            */

            $renjaFields = [
                'urusan_bidang',
                'indikator',
                'target_akhir_renstra',
                'capaian_renja_berjalan',
                'prakiraan_capaian_renja',
                'target_tahun_depan',
                'pagu_indikatif',
                'lokasi',
                'sumber_dana',
                'prioritas_nasional',
                'prioritas_daerah',
                'kelompok_sasaran',
                'target_tahun_n2',
                'pagu_indikatif_n2',
                'perangkat_daerah_penanggungjawab',
            ];

            foreach ($renjaFields as $field) {

                if (
                    array_key_exists($field, $row) &&
                    $this->hasValue($row[$field])
                ) {

                    if (
                        in_array(
                            $field,
                            [
                                'pagu_indikatif',
                                'pagu_indikatif_n2'
                            ]
                        )
                    ) {

                        $value = $this->parseNumber(
                            $row[$field]
                        );

                        if ($value !== null) {
                            $sub->{$field} = $value;
                        }

                    } else {

                        $sub->{$field} =
                            $this->clean($row[$field]);
                    }
                }
            }

            $sub->save();

            /*
            |--------------------------------------------------------------------------
            | SIMPAN MAP
            |--------------------------------------------------------------------------
            */

            $subKegiatanMap[$sub->id] = [
                'sub' => $sub,
                'kegiatan' => $kegiatan,
            ];
        }

        if (empty($subKegiatanMap)) {
            throw new \Exception(
                "Tidak ada sub kegiatan pada SPJ {$kodeSpj}."
            );
        }

        /*
        |--------------------------------------------------------------------------
        | SET SUB KEGIATAN UTAMA UNTUK KOMPATIBILITAS
        |--------------------------------------------------------------------------
        */

        $subPertama = reset($subKegiatanMap);

        $spj->update([
            'sub_kegiatan_id' => $subPertama['sub']->id,
            'tanggal_update' => now(),
        ]);

        /*
        |--------------------------------------------------------------------------
        | BUAT RELASI SPJ <-> SUB KEGIATAN
        |--------------------------------------------------------------------------
        */

        foreach ($subKegiatanMap as $item) {

            SpjSubKegiatan::create([
                'spj_id' => $spj->id,
                'sub_kegiatan_id' => $item['sub']->id,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | RAB
        |--------------------------------------------------------------------------
        */

        $rabMap = [];

        foreach ($rows as $row) {

            $kodeKegiatan = $this->clean(
                $row['kode_kegiatan'] ?? ''
            );

            $kodeSub = $this->clean(
                $row['kode_sub_kegiatan'] ?? ''
            );

            if ($kodeKegiatan === '' || $kodeSub === '') {
                continue;
            }

            $kegiatan = Kegiatan::where(
                'kode_rekening',
                $kodeKegiatan
            )->first();

            if (!$kegiatan) {
                continue;
            }

            $sub = SubKegiatan::where(
                'kegiatan_id',
                $kegiatan->id
            )->where(
                'kode',
                $kodeSub
            )->first();

            if (!$sub) {
                continue;
            }

            $nomorRab = $this->clean(
                $row['nomor_rab'] ?? ''
            );

            $uraianRab = $this->clean(
                $row['uraian_rab'] ?? ''
            );

            /*
            | Kalau tidak ada data RAB, jangan buat RAB kosong.
            */

            if (
                $nomorRab === '' &&
                $uraianRab === ''
            ) {
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | IDENTITAS RAB
            |--------------------------------------------------------------------------
            */

            $rabKey =
                $sub->id . '|' .
                ($nomorRab !== '' ? $nomorRab : 'DEFAULT');

            if (!isset($rabMap[$rabKey])) {

                $rab = Rab::where(
                    'sub_kegiatan_id',
                    $sub->id
                )
                ->when(
                    $nomorRab !== '',
                    fn ($q) => $q->where(
                        'nomor_rab',
                        $nomorRab
                    )
                )
                ->first();

                if (!$rab) {

                    $rab = Rab::create([
                        'sub_kegiatan_id' => $sub->id,
                        'nomor_rab' => $nomorRab ?: null,
                        'status' => $this->parseRabStatus(
                            $row['status_rab'] ?? null
                        ),
                        'tanggal_pengajuan' =>
                            $this->parseDate(
                                $row['tanggal_pengajuan_rab'] ?? null
                            ),
                        'tanggal_persetujuan' =>
                            $this->parseDate(
                                $row['tanggal_persetujuan_rab'] ?? null
                            ),
                        'total' => 0,
                    ]);

                } else {

                    $rab->update([
                        'status' => $this->parseRabStatus(
                            $row['status_rab'] ?? $rab->status
                        ),
                        'tanggal_pengajuan' =>
                            $this->parseDate(
                                $row['tanggal_pengajuan_rab']
                                    ?? $rab->tanggal_pengajuan
                            ),
                        'tanggal_persetujuan' =>
                            $this->parseDate(
                                $row['tanggal_persetujuan_rab']
                                    ?? $rab->tanggal_persetujuan
                            ),
                    ]);
                }

                $rabMap[$rabKey] = $rab;
            }

            $rab = $rabMap[$rabKey];

            /*
            |--------------------------------------------------------------------------
            | DETAIL RAB
            |--------------------------------------------------------------------------
            */

            if ($uraianRab !== '') {

                $volume = $this->parseNumber(
                    $row['volume_rab'] ?? 0
                ) ?? 0;

                $harga = $this->parseNumber(
                    $row['harga_satuan_rab'] ?? 0
                ) ?? 0;

                $jumlah =
                    $volume * $harga;

                RabDetail::updateOrCreate(
                    [
                        'rab_id' => $rab->id,
                        'uraian' => $uraianRab,
                    ],
                    [
                        'volume' => $volume,
                        'satuan' => $this->clean(
                            $row['satuan_rab'] ?? ''
                        ),
                        'harga_satuan' => $harga,
                        'jumlah' => $jumlah,
                    ]
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | HITUNG ULANG TOTAL RAB
        |--------------------------------------------------------------------------
        */

        foreach ($rabMap as $rab) {

            $rab->update([
                'total' => $rab->details()->sum('jumlah'),
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | REALISASI
        |--------------------------------------------------------------------------
        */

        $jumlahRealisasi = 0;

        foreach ($rows as $row) {

            $uraian = $this->clean(
                $row['uraian_realisasi'] ?? ''
            );

            if ($uraian === '') {
                continue;
            }

            $kodeKegiatan = $this->clean(
                $row['kode_kegiatan'] ?? ''
            );

            $kodeSub = $this->clean(
                $row['kode_sub_kegiatan'] ?? ''
            );

            $kegiatan = Kegiatan::where(
                'kode_rekening',
                $kodeKegiatan
            )->first();

            if (!$kegiatan) {
                continue;
            }

            $sub = SubKegiatan::where(
                'kegiatan_id',
                $kegiatan->id
            )->where(
                'kode',
                $kodeSub
            )->first();

            if (!$sub) {
                continue;
            }

            $pivot = SpjSubKegiatan::where(
                'spj_id',
                $spj->id
            )->where(
                'sub_kegiatan_id',
                $sub->id
            )->first();

            if (!$pivot) {
                continue;
            }

            $volume = $this->parseNumber(
                $row['volume_realisasi'] ?? 0
            ) ?? 0;

            $harga = $this->parseNumber(
                $row['harga_satuan_realisasi'] ?? 0
            ) ?? 0;

            $jumlah = $volume * $harga;

            SpjRealisasi::create([
                'spj_id' => $spj->id,
                'spj_sub_kegiatan_id' => $pivot->id,
                'uraian' => $uraian,
                'volume' => $volume,
                'satuan' => $this->clean(
                    $row['satuan_realisasi'] ?? ''
                ),
                'harga_satuan' => $harga,
                'jumlah' => $jumlah,
            ]);

            $jumlahRealisasi++;
        }

        /*
        |--------------------------------------------------------------------------
        | SPJ HARUS MEMILIKI REALISASI
        |--------------------------------------------------------------------------
        */

        if ($jumlahRealisasi === 0) {
            throw new \Exception(
                "SPJ {$kodeSpj} tidak memiliki data realisasi."
            );
        }

        /*
        |--------------------------------------------------------------------------
        | RIWAYAT
        |--------------------------------------------------------------------------
        */

        SpjRiwayat::create([
            'spj_id' => $spj->id,
            'user_id' => Auth::id(),
            'status_sebelum' => $statusSebelum,
            'status_sesudah' => 'menunggu',
            'catatan' =>
                'SPJ diimport/sinkronisasi dari Excel.',
        ]);

        /*
        |--------------------------------------------------------------------------
        | NOTIFIKASI ADMIN
        |--------------------------------------------------------------------------
        */

        $admins = \App\Models\User::whereIn(
            'role',
            ['admin', 'super_admin']
        )->get();

        foreach ($admins as $admin) {

            Notification::create([
                'recipient_id' => $admin->id,
                'type' => 'spj_submitted',
                'title' => 'SPJ Baru dari Excel',
                'message' =>
                    "SPJ {$kodeSpj} berhasil diimport dan menunggu verifikasi.",
                'related_id' => $spj->id,
                'related_type' => Spj::class,
                'read_at' => null,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | HASIL
        |--------------------------------------------------------------------------
        */

        $this->results['berhasil'][] = [
            'kode_spj' => $kodeSpj,
            'sub_kegiatan' => count($subKegiatanMap),
            'rab' => count($rabMap),
            'realisasi' => $jumlahRealisasi,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | NORMALISASI STRING
    |--------------------------------------------------------------------------
    */

    protected function clean($value): string
    {
        if ($value === null) {
            return '';
        }

        return trim(
            preg_replace(
                '/\s+/',
                ' ',
                (string) $value
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CEK NILAI
    |--------------------------------------------------------------------------
    */

    protected function hasValue($value): bool
    {
        return $value !== null &&
            trim((string) $value) !== '';
    }

    /*
    |--------------------------------------------------------------------------
    | PARSE ANGKA INDONESIA
    |--------------------------------------------------------------------------
    */

    protected function parseNumber($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        $value = trim((string) $value);

        $value = str_ireplace(
            ['Rp', 'IDR'],
            '',
            $value
        );

        $value = preg_replace(
            '/[^0-9,\.\-]/',
            '',
            $value
        );

        if ($value === '') {
            return null;
        }

        /*
        |--------------------------------------------------------------------------
        | FORMAT INDONESIA
        |--------------------------------------------------------------------------
        | 1.500.000,50
        */

        if (
            str_contains($value, '.') &&
            str_contains($value, ',')
        ) {

            $value = str_replace(
                '.',
                '',
                $value
            );

            $value = str_replace(
                ',',
                '.',
                $value
            );

        } elseif (
            substr_count($value, '.') > 1
        ) {

            $value = str_replace(
                '.',
                '',
                $value
            );

        } elseif (
            str_contains($value, ',')
        ) {

            $value = str_replace(
                ',',
                '.',
                $value
            );
        }

        return is_numeric($value)
            ? (float) $value
            : null;
    }

    /*
    |--------------------------------------------------------------------------
    | PARSE TANGGAL
    |--------------------------------------------------------------------------
    */

    protected function parseDate($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {

            if (is_numeric($value)) {
                return ExcelDate::excelToDateTimeObject(
                    $value
                )->format('Y-m-d');
            }

            return date(
                'Y-m-d',
                strtotime((string) $value)
            );

        } catch (\Throwable $e) {

            return null;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS RAB
    |--------------------------------------------------------------------------
    */

    protected function parseRabStatus($value): string
    {
        $status = strtolower(
            $this->clean($value)
        );

        return match ($status) {
            'diajukan' => 'diajukan',
            'disetujui' => 'disetujui',
            'ditolak' => 'ditolak',
            default => 'draft',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | HASIL IMPORT
    |--------------------------------------------------------------------------
    */

    public function getResults(): array
    {
        return $this->results;
    }
}