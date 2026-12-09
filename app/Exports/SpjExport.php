<?php

namespace App\Exports;

use App\Models\Rab;
use App\Models\Spj;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class SpjExport implements
    FromArray,
    WithColumnWidths,
    WithColumnFormatting,
    WithEvents
{
    protected array $ids = [];

    /** Baris header tabel */
    protected int $headerRow = 7;

    /** Seluruh baris Excel (index 0 = baris 1) */
    protected ?array $rows = null;

    /** Jenis tiap baris: [nomorBaris => 'kegiatan'|'sub'|'uraian'] */
    protected array $meta = [];

    public function __construct(array $ids = [])
    {
        $this->ids = $ids;
    }

    /*
    |--------------------------------------------------------------------------
    | DATA
    |--------------------------------------------------------------------------
    */

    public function array(): array
    {
        $this->build();

        return $this->rows;
    }

    protected function getSpjs(): Collection
    {
        $query = Spj::with([
            'subKegiatan.kegiatan',
            'spjSubKegiatans.subKegiatan.kegiatan',
            'spjSubKegiatans.realisasis',
            'realisasis',
            'user',
        ]);

        // User biasa dibatasi per bagian (sama seperti SpjController@export).
        if (Auth::check() && Auth::user()->role === 'user') {
            $query->where('bagian_id', Auth::user()->bagian_id);
        }

        // Export berdasarkan checkbox / id yang dikirim controller.
        if (!empty($this->ids)) {
            $query->whereIn('id', $this->ids);
        }

        return $query
            ->orderBy('tanggal_pengajuan')
            ->orderBy('id')
            ->get();
    }

    /**
     * Susun daftar Sub Kegiatan milik satu SPJ beserta uraian belanjanya.
     *
     * Sumber uraian (berurutan):
     * 1) Rincian RAB (rab_details) = uraian belanja asli yang diajukan,
     *    lengkap dengan kode rekening belanjanya;
     * 2) kalau tidak ada rincian, realisasi (spj_realisasis), termasuk
     *    baris otomatis "Pencairan SPMGU" saat SPJ dicairkan (tanpa kode).
     *
     * Hasil: [ ['sub' => SubKegiatan|null, 'anggaran' => float,
     *            'uraian' => [ ['kode'=>, 'nama'=>, 'jumlah'=>], ... ]], ... ]
     */
    protected function entriSpj(Spj $spj, Collection $rabsSpj): array
    {
        $entri = [];

        $pivots = $spj->spjSubKegiatans;

        if ($pivots->isNotEmpty()) {

            foreach ($pivots as $pivot) {

                $sub = $pivot->subKegiatan;

                $uraian = $sub
                    ? $this->uraianDariRab($rabsSpj, (int) $sub->id)
                    : [];

                if (empty($uraian)) {
                    $uraian = $this->uraianDariRealisasi($pivot->realisasis);
                }

                $entri[] = [
                    'sub'      => $sub,
                    'anggaran' => (float) ($pivot->anggaran_diajukan ?? 0),
                    'uraian'   => $uraian,
                ];
            }

            return $entri;
        }

        // Cadangan: data lama yang belum punya baris pivot.
        $sub = $spj->subKegiatan;

        $uraian = $sub
            ? $this->uraianDariRab($rabsSpj, (int) $sub->id)
            : [];

        if (empty($uraian)) {
            $uraian = $this->uraianDariRealisasi($spj->realisasis);
        }

        $entri[] = [
            'sub'      => $sub,
            'anggaran' => 0.0,
            'uraian'   => $uraian,
        ];

        return $entri;
    }

    protected function jumlahRealisasi($r): float
    {
        $jumlah = (float) ($r->jumlah ?? 0);

        if ($jumlah > 0) {
            return $jumlah;
        }

        return (float) ($r->volume ?? 0) * (float) ($r->harga_satuan ?? 0);
    }

    protected function uraianDariRealisasi(Collection $realisasis): array
    {
        $uraian = [];

        foreach ($realisasis as $r) {
            $uraian[] = [
                'kode'   => '',
                'nama'   => (string) ($r->uraian ?? ''),
                'jumlah' => $this->jumlahRealisasi($r),
            ];
        }

        return $uraian;
    }

    protected function uraianDariRab(Collection $rabsSpj, int $subKegiatanId): array
    {
        $uraian = [];

        foreach ($rabsSpj->where('sub_kegiatan_id', $subKegiatanId) as $rab) {
            foreach ($rab->details as $detail) {

                // Jumlah SPJ periode ini; kalau kosong pakai anggaran baris.
                $jumlah = (float) ($detail->jumlah_spj_periode_ini ?? 0);

                if ($jumlah <= 0) {
                    $jumlah = (float) ($detail->anggaran ?? 0);
                }

                $uraian[] = [
                    'kode'   => trim((string) ($detail->kode_rekening ?? '')),
                    'nama'   => (string) ($detail->uraian ?? ''),
                    'jumlah' => $jumlah,
                ];
            }
        }

        return $uraian;
    }

    protected function build(): void
    {
        if ($this->rows !== null) {
            return;
        }

        $spjs = $this->getSpjs();

        $rabsPerSpj = $spjs->isEmpty()
            ? collect()
            : Rab::query()
                ->whereIn('spj_id', $spjs->pluck('id'))
                ->with(['details' => fn ($q) => $q->orderBy('id')])
                ->orderBy('id')
                ->get()
                ->groupBy('spj_id');

        /*
        |--------------------------------------------------------------------------
        | KELOMPOKKAN: KEGIATAN > SUB KEGIATAN > URAIAN
        |--------------------------------------------------------------------------
        */

        $tree = [];

        foreach ($spjs as $spj) {

            $rabsSpj = $rabsPerSpj->get($spj->id, collect());

            foreach ($this->entriSpj($spj, $rabsSpj) as $entri) {

                $sub      = $entri['sub'];
                $kegiatan = $sub?->kegiatan;

                $kegKey = $kegiatan?->id ?? 0;
                $subKey = $sub?->id ?? 0;

                if (!isset($tree[$kegKey])) {
                    $tree[$kegKey] = [
                        'kode' => $kegiatan->kode_rekening ?? '',
                        'nama' => $kegiatan->nama_kegiatan ?? '',
                        'subs' => [],
                    ];
                }

                if (!isset($tree[$kegKey]['subs'][$subKey])) {
                    $tree[$kegKey]['subs'][$subKey] = [
                        'kode'     => $sub->kode ?? '',
                        'nama'     => $sub->nama ?? '',
                        'anggaran' => 0.0,
                        'uraian'   => [],
                    ];
                }

                $tree[$kegKey]['subs'][$subKey]['anggaran'] += $entri['anggaran'];

                foreach ($entri['uraian'] as $u) {
                    $tree[$kegKey]['subs'][$subKey]['uraian'][] = $u;
                }
            }
        }

        uasort($tree, fn ($a, $b) => strcmp($a['kode'], $b['kode']));

        /*
        |--------------------------------------------------------------------------
        | JUDUL (BARIS 1-5), BARIS 6 KOSONG, HEADER TABEL (BARIS 7)
        |--------------------------------------------------------------------------
        */

        $rows = [
            ['PEMERINTAH KAB. TEGAL', '', ''],
            ['SURAT PERTANGGUNGJAWABAN (SPJ) BELANJA DAERAH', '', ''],
            [$this->barisBagian($spjs), '', ''],
            [$this->barisKodePeriode($spjs), '', ''],
            ['TAHUN ANGGARAN ' . $this->tahunAnggaran($spjs), '', ''],
            ['', '', ''],
            ['Kode', 'Kegiatan / sub kegiatan / uraian belanja', 'Jumlah (Rp)'],
        ];

        /*
        |--------------------------------------------------------------------------
        | ISI TABEL
        |--------------------------------------------------------------------------
        */

        foreach ($tree as $keg) {

            // Baris kegiatan (jumlah diisi setelah sub kegiatan selesai)
            $rows[] = [$keg['kode'], $keg['nama'], 0];
            $kegiatanIndex = count($rows) - 1;
            $this->meta[$kegiatanIndex + 1] = 'kegiatan';

            $barisSubKegiatan = [];

            uasort($keg['subs'], fn ($a, $b) => strcmp($a['kode'], $b['kode']));

            foreach ($keg['subs'] as $sub) {

                // Baris sub kegiatan (jumlah diisi setelah uraian selesai)
                $rows[] = [$sub['kode'], $sub['nama'], 0];
                $subIndex = count($rows) - 1;
                $subRow   = $subIndex + 1;
                $this->meta[$subRow] = 'sub';
                $barisSubKegiatan[]  = $subRow;

                $barisUraianPertama  = null;
                $barisUraianTerakhir = null;

                foreach ($sub['uraian'] as $u) {

                    // Kolom A: kode rekening belanja (kosong kalau tidak ada)
                    $rows[] = [$u['kode'] ?? '', $u['nama'], $u['jumlah']];

                    $rowNumber = count($rows);
                    $this->meta[$rowNumber] = 'uraian';

                    $barisUraianPertama ??= $rowNumber;
                    $barisUraianTerakhir = $rowNumber;
                }

                if ($barisUraianPertama) {
                    // Jumlah sub kegiatan = total uraian belanja di bawahnya
                    $rows[$subIndex][2] = "=SUM(C{$barisUraianPertama}:C{$barisUraianTerakhir})";
                } else {
                    // Belum ada rincian: pakai anggaran yang diajukan
                    $rows[$subIndex][2] = $sub['anggaran'];
                }
            }

            // Jumlah kegiatan = total semua sub kegiatan di bawahnya
            $rows[$kegiatanIndex][2] = !empty($barisSubKegiatan)
                ? '=' . implode('+', array_map(fn ($r) => "C{$r}", $barisSubKegiatan))
                : 0;
        }

        $this->rows = $rows;
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER JUDUL
    |--------------------------------------------------------------------------
    */

    protected function barisBagian(Collection $spjs): string
    {
        $bagian = $spjs
            ->map(function ($spj) {
                $nama = trim((string) ($spj->bagian ?: optional($spj->user)->bagian));

                // Buang awalan "Bagian " supaya tidak jadi "BAGIAN BAGIAN ...".
                return trim(preg_replace('/^bagian\s+/i', '', $nama) ?? $nama);
            })
            ->filter()
            ->unique()
            ->values();

        if ($bagian->isEmpty()) {
            return 'BAGIAN';
        }

        return 'BAGIAN ' . mb_strtoupper($bagian->implode(', '));
    }

    protected function barisKodePeriode(Collection $spjs): string
    {
        $kode = $spjs->pluck('kode_spj')->filter()->unique()->values();

        if ($kode->isEmpty()) {
            $teksKode = '-';
        } elseif ($kode->count() <= 3) {
            $teksKode = $kode->implode(', ');
        } else {
            $teksKode = $kode->count() . ' SPJ';
        }

        return "KODE SPJ: {$teksKode}  |  PERIODE: " . $this->periode($spjs);
    }

    protected function tanggalPengajuan(Collection $spjs): Collection
    {
        return $spjs
            ->pluck('tanggal_pengajuan')
            ->filter()
            ->map(fn ($t) => Carbon::parse($t)->timestamp);
    }

    protected function periode(Collection $spjs): string
    {
        $tanggal = $this->tanggalPengajuan($spjs);

        if ($tanggal->isEmpty()) {
            return Carbon::now()->locale('id')->translatedFormat('F Y');
        }

        $awal  = Carbon::createFromTimestamp($tanggal->min())->locale('id');
        $akhir = Carbon::createFromTimestamp($tanggal->max())->locale('id');

        if ($awal->format('Y-m') === $akhir->format('Y-m')) {
            return $awal->translatedFormat('F Y');
        }

        return $awal->translatedFormat('F Y') . ' - ' . $akhir->translatedFormat('F Y');
    }

    protected function tahunAnggaran(Collection $spjs): string
    {
        $tanggal = $this->tanggalPengajuan($spjs);

        return $tanggal->isEmpty()
            ? Carbon::now()->format('Y')
            : Carbon::createFromTimestamp($tanggal->min())->format('Y');
    }

    /*
    |--------------------------------------------------------------------------
    | WIDTH & FORMAT
    |--------------------------------------------------------------------------
    */

    public function columnWidths(): array
    {
        return [
            'A' => 24,
            'B' => 75,
            'C' => 22,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'A' => NumberFormat::FORMAT_TEXT,
            'C' => '#,##0',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | STYLE
    |--------------------------------------------------------------------------
    */

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {

                $this->build();

                $sheet   = $event->sheet->getDelegate();
                $lastRow = count($this->rows);

                // Judul baris 1-5: merge A:C, rata tengah, bold
                for ($r = 1; $r <= 5; $r++) {
                    $sheet->mergeCells("A{$r}:C{$r}");
                    $sheet->getStyle("A{$r}")->applyFromArray([
                        'font' => ['bold' => true],
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical'   => Alignment::VERTICAL_CENTER,
                        ],
                    ]);
                }

                // Header tabel baris 7
                $sheet->getStyle("A{$this->headerRow}:C{$this->headerRow}")
                    ->applyFromArray([
                        'font' => [
                            'bold'  => true,
                            'color' => ['rgb' => '1F4E79'],
                        ],
                        'fill' => [
                            'fillType'   => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'CCE0F5'],
                        ],
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical'   => Alignment::VERTICAL_CENTER,
                        ],
                    ]);

                // Border seluruh tabel
                $sheet->getStyle("A{$this->headerRow}:C{$lastRow}")
                    ->applyFromArray([
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color'       => ['rgb' => '999999'],
                            ],
                        ],
                    ]);

                $firstData = $this->headerRow + 1;

                if ($lastRow >= $firstData) {
                    $sheet->getStyle("B{$firstData}:B{$lastRow}")
                        ->getAlignment()
                        ->setWrapText(true)
                        ->setVertical(Alignment::VERTICAL_CENTER);

                    $sheet->getStyle("A{$firstData}:A{$lastRow}")
                        ->getAlignment()
                        ->setVertical(Alignment::VERTICAL_CENTER);

                    $sheet->getStyle("C{$firstData}:C{$lastRow}")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_RIGHT)
                        ->setVertical(Alignment::VERTICAL_CENTER);
                }

                // Style per jenis baris
                foreach ($this->meta as $row => $jenis) {

                    if ($jenis === 'kegiatan') {
                        $sheet->getStyle("A{$row}:C{$row}")->applyFromArray([
                            'font' => ['bold' => true],
                            'fill' => [
                                'fillType'   => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => 'D9D9D9'],
                            ],
                        ]);
                    }

                    if ($jenis === 'sub') {
                        $sheet->getStyle("A{$row}:C{$row}")
                            ->getFont()->setBold(true);

                        $sheet->getStyle("B{$row}")
                            ->getAlignment()->setIndent(1);
                    }

                    if ($jenis === 'uraian') {
                        $sheet->getStyle("B{$row}")
                            ->getAlignment()->setIndent(3);
                    }
                }

                // Freeze di bawah header tabel
                $sheet->freezePane('A' . $firstData);
            },
        ];
    }
}