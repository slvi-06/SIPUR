<?php

namespace App\Http\Controllers;

use App\Imports\MasterUraianImport;
use App\Models\AnggaranDokumen;
use App\Models\AnggaranMaster;
use App\Models\Bagian;
use App\Models\Kegiatan;
use App\Models\SpjRealisasi;
use App\Models\SpjSubKegiatan;
use App\Models\SubKegiatan;
use App\Services\PaguSemesterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

class AnggaranController extends Controller
{
    private function paguService(): PaguSemesterService
    {
        return app(PaguSemesterService::class);
    }

    private function allowAccess(): void
    {
        abort_unless(
            Auth::check()
            && in_array(Auth::user()->role, ['admin', 'super_admin', 'user'], true),
            403
        );
    }

    private function allowAdmin(): void
    {
        abort_unless(
            Auth::check()
            && in_array(Auth::user()->role, ['admin', 'super_admin'], true),
            403
        );
    }

    /*
    | Catat tanggal & nilai sebelumnya saat pagu diubah. Aman kalau kolom
    | pagu_sebelumnya / pagu_diperbarui_at belum dibuat.
    */
    private function catatPerubahanPagu(SubKegiatan $sub, float $lama): void
    {
        static $ada = null;

        if ($ada === null) {
            $tabel = $sub->getTable();

            $ada = [
                'sebelumnya' => Schema::hasColumn($tabel, 'pagu_sebelumnya'),
                'waktu' => Schema::hasColumn($tabel, 'pagu_diperbarui_at'),
            ];
        }

        $data = [];

        if ($ada['sebelumnya']) {
            $data['pagu_sebelumnya'] = $lama;
        }

        if ($ada['waktu']) {
            $data['pagu_diperbarui_at'] = now();
        }

        if (!empty($data)) {
            DB::table($sub->getTable())
                ->where('id', $sub->id)
                ->update($data);
        }
    }

    /*
    | Total Anggaran SETDA & sisa yang bisa dialokasikan (pagu efektif
    | semester berjalan, plafon semester, dst).
    */
    private function hitungAlokasiSetda(?int $excludeSubKegiatanId = null): array
    {
        $paguService = $this->paguService();

        $totalSetda = (float) AnggaranMaster::sum('jumlah');

        $totalTeralokasi = $paguService
            ->totalEfektifBerjalan($excludeSubKegiatanId);

        $sisaSetda = max(0, $totalSetda - $totalTeralokasi);

        $plafon = $paguService->plafonBerjalan();

        if ($plafon === null) {
            $batas = $totalSetda;
            $sisaBisaDialokasikan = $sisaSetda;
        } else {
            $batasPlafon = $plafon
                + $paguService->totalTerbawaBerjalan($excludeSubKegiatanId);

            $batas = min($totalSetda, $batasPlafon);

            $sisaBisaDialokasikan = min(
                $sisaSetda,
                max(0, $batasPlafon - $totalTeralokasi)
            );
        }

        return [
            'totalSetda' => $totalSetda,
            'totalTeralokasi' => $totalTeralokasi,
            'sisaBisaDialokasikan' => $sisaBisaDialokasikan,
            'batas' => $batas,
            'plafon' => $plafon,
        ];
    }

    private function paramFilter(): array
    {
        return array_filter(
            request()->only(['bagian_id', 'search', 'status_pagu', 'page']),
            fn ($nilai) => $nilai !== null && $nilai !== ''
        );
    }

    /*
    |--------------------------------------------------------------------------
    | INDEX DATA ANGGARAN
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $this->allowAccess();

        $user = Auth::user();

        $isAdmin = $user->role !== 'user';

        $paguService = $this->paguService();

        $paguService->pastikanPeriodeBerjalan();

        [$tahunPagu, $semesterPagu] = $paguService->periodeBerjalan();

        $paguPeriode = $paguService->dataPeriode($tahunPagu, $semesterPagu);

        $idPaguTerisi = $paguPeriode
            ->filter(fn ($row) => (float) $row->pagu_dasar > 0)
            ->keys()
            ->all();

        $statusPagu = $isAdmin
            ? $request->string('status_pagu')->trim()->toString()
            : '';

        if (!in_array($statusPagu, ['kosong', 'terisi'], true)) {
            $statusPagu = '';
        }

        $bagians = Bagian::orderBy('nama')->get();

        $search = $request->string('search')
            ->trim()
            ->toString();

        if ($user->role === 'user') {
            abort_unless($user->bagian_id, 403, 'User belum memiliki Bagian.');

            $bagianId = (int) $user->bagian_id;
        } else {
            $bagianId = $request->filled('bagian_id')
                ? (int) $request->bagian_id
                : null;

            if ($bagianId !== null) {
                abort_unless(
                    Bagian::whereKey($bagianId)->exists(),
                    404,
                    'Bagian tidak ditemukan.'
                );
            }
        }

        $subKegiatanQuery = SubKegiatan::query()
            ->with([
                'bagian:id,nama',
                'kegiatan:id,kode_rekening,nama_kegiatan',
                'realisasis' => function ($query) {
                    $query->whereHas('spj', function ($q) {
                        $q->where('status', 'cair');
                    });
                },
            ])
            ->when(!$isAdmin, function ($query) {
                $query->where('diajukan', true);
            })
            ->when($bagianId !== null, function ($query) use ($bagianId) {
                $query->where('bagian_id', $bagianId);
            })
            ->when($statusPagu === 'kosong', function ($query) use ($idPaguTerisi) {
                $query->whereNotIn('id', $idPaguTerisi);
            })
            ->when($statusPagu === 'terisi', function ($query) use ($idPaguTerisi) {
                $query->whereIn('id', $idPaguTerisi);
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('kode', 'like', "%{$search}%")
                        ->orWhere('nama', 'like', "%{$search}%")
                        ->orWhereHas('kegiatan', function ($k) use ($search) {
                            $k->where('kode_rekening', 'like', "%{$search}%")
                                ->orWhere('nama_kegiatan', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('kode');

        $subKegiatans = $subKegiatanQuery->get();

        $subKegiatans->each(function ($sub) use ($paguPeriode) {
            $row = $paguPeriode->get($sub->id);

            $sub->setAttribute('pagu_dasar', $row ? (float) $row->pagu_dasar : 0.0);
            $sub->setAttribute('sisa_terbawa', $row ? (float) $row->sisa_terbawa : 0.0);
        });

        $subKegiatanTabel = $subKegiatans;

        $subKegiatanPagu = $isAdmin ? $subKegiatans : null;

        $kegiatanIds = $subKegiatans
            ->pluck('kegiatan_id')
            ->filter()
            ->unique()
            ->values();

        $anggarans = Kegiatan::query()
            ->whereIn('id', $kegiatanIds)
            ->with([
                'subKegiatans' => function ($query) use ($bagianId, $isAdmin) {

                    if (!$isAdmin) {
                        $query->where('diajukan', true);
                    }

                    if ($bagianId !== null) {
                        $query->where('bagian_id', $bagianId);
                    }

                    $query
                        ->with([
                            'bagian:id,nama',
                            'realisasis' => function ($q) {
                                $q->whereHas('spj', function ($qq) {
                                    $qq->where('status', 'cair');
                                });
                            },
                        ])
                        ->orderBy('kode');
                },
            ])
            ->orderBy('kode_rekening')
            ->orderBy('nama_kegiatan')
            ->get();

        $totalPagu = $subKegiatans->sum(
            fn ($sub) => (float) ($sub->pagu_anggaran ?? 0)
        );

        $totalRealisasi = $subKegiatans->sum(
            function ($sub) {
                return $sub->realisasis->sum(
                    fn ($realisasi) => (float) ($realisasi->jumlah ?? 0)
                );
            }
        );

        $totalSisa = max(0, $totalPagu - $totalRealisasi);

        $totalPersentase = $totalPagu > 0
            ? ($totalRealisasi / $totalPagu) * 100
            : 0;

        $totalPersentase = max(0, min(100, $totalPersentase));

        $alokasiSetda = $this->hitungAlokasiSetda();

        $totalAnggaranSetda = $alokasiSetda['totalSetda'];
        $totalPaguTeralokasi = $alokasiSetda['totalTeralokasi'];
        $sisaAnggaranBisaDialokasikan = $alokasiSetda['sisaBisaDialokasikan'];

        $kegiatanOptions = Kegiatan::query()
            ->orderBy('kode_rekening')
            ->orderBy('nama_kegiatan')
            ->get(['id', 'kode_rekening', 'nama_kegiatan']);

        $dokumens = AnggaranDokumen::with('user:id,name')
            ->latest()
            ->get();

        return view(
            'backend.anggaran.index',
            [
                'bagians' => $bagians,
                'bagianId' => $bagianId,

                'kegiatans' => $anggarans,
                'anggarans' => $anggarans,

                'kegiatanOptions' => $kegiatanOptions,

                'subKegiatans' => $subKegiatans,
                'subKegiatanTabel' => $subKegiatanTabel,
                'subKegiatanPagu' => $subKegiatanPagu,
                'statusPagu' => $statusPagu,

                'dokumens' => $dokumens,

                'totalPagu' => $totalPagu,
                'totalRealisasi' => $totalRealisasi,
                'totalSisa' => $totalSisa,
                'totalPersentase' => $totalPersentase,

                'totalAnggaranSetda' => $totalAnggaranSetda,
                'totalPaguTeralokasi' => $totalPaguTeralokasi,
                'sisaAnggaranBisaDialokasikan' => $sisaAnggaranBisaDialokasikan,

                'paguSemester1' => (float) ($paguService->plafon($tahunPagu, 1) ?? 0),
                'paguSemester2' => (float) ($paguService->plafon($tahunPagu, 2) ?? 0),
                'semesterBerjalan' => $semesterPagu,
                'batasAlokasi' => $alokasiSetda['batas'],
                'plafonAktif' => $alokasiSetda['plafon'] !== null,
                'paguTerkunci' => $paguService->plafonTerkunci(),

                'semesterLabel' => $paguService->label($tahunPagu, $semesterPagu),
                'semesterBerikutLabel' => $paguService->labelBerikutnya(),

                'importTerakhir' => Cache::get('import_master_terakhir'),
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | IMPORT MASTER EXCEL (STRUKTUR KEGIATAN / SUB KEGIATAN)
    |--------------------------------------------------------------------------
    */

    public function import(Request $request)
    {
        $this->allowAdmin();

        $validated = $request->validate(
            [
                'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
            ],
            [
                'file.required' => 'File Excel wajib dipilih.',
                'file.file' => 'File yang dikirim tidak valid.',
                'file.mimes' => 'File harus berformat XLS atau XLSX.',
                'file.max' => 'Ukuran file maksimal 10 MB.',
            ]
        );

        try {
            $this->paguService()->pastikanPeriodeBerjalan();

            $spreadsheet = IOFactory::load($validated['file']->getRealPath());

            $worksheet = $spreadsheet->getSheet(0);

            $rows = $worksheet->toArray(null, true, true, false);

            if (empty($rows)) {
                return back()->with('error', 'File Excel tidak memiliki data.');
            }

            $headerIndex = null;

            foreach ($rows as $index => $row) {
                $normalized = array_map(
                    fn ($value) => $this->normalizeExcelValue($value),
                    $row
                );

                $hasKode = false;
                $hasKegiatan = false;

                foreach ($normalized as $header) {
                    if ($header === 'kode') {
                        $hasKode = true;
                    }

                    if ($header === 'kegiatan') {
                        $hasKegiatan = true;
                    }
                }

                if ($hasKode && $hasKegiatan) {
                    $headerIndex = $index;
                    break;
                }
            }

            if ($headerIndex === null) {
                return back()->with(
                    'error',
                    'Header Excel tidak ditemukan. Pastikan terdapat kolom: kode, kegiatan, kode sub kegaiatan, sub kegiatan, bagian.'
                );
            }

            $headers = [];

            foreach ($rows[$headerIndex] as $columnIndex => $header) {
                $normalizedHeader = $this->normalizeExcelValue($header);

                if ($normalizedHeader !== '') {
                    $headers[$normalizedHeader] = $columnIndex;
                }
            }

            $kodeColumn = $this->findHeaderColumn($headers, ['kode']);

            $kegiatanColumn = $this->findHeaderColumn($headers, ['kegiatan']);

            $kodeSubColumn = null;

            foreach ($headers as $header => $column) {
                if (str_contains($header, 'kode sub')) {
                    $kodeSubColumn = $column;
                    break;
                }
            }

            $subKegiatanColumn = null;

            foreach ($headers as $header => $column) {
                if (
                    str_contains($header, 'sub kegiatan')
                    && !str_contains($header, 'kode')
                ) {
                    $subKegiatanColumn = $column;
                    break;
                }
            }

            $bagianColumn = $this->findHeaderColumn($headers, ['bagian']);

            $paguColumn = $this->findHeaderColumn(
                $headers,
                ['pagu anggaran', 'pagu', 'anggaran']
            );

            if (
                $kodeColumn === null
                || $kegiatanColumn === null
                || $kodeSubColumn === null
                || $subKegiatanColumn === null
                || $bagianColumn === null
            ) {
                return back()->with(
                    'error',
                    'Kolom Excel tidak lengkap. Kolom yang wajib adalah: kode, kegiatan, kode sub kegaiatan, sub kegiatan, bagian.'
                );
            }

            $jumlahBagian = 0;
            $jumlahKegiatan = 0;
            $jumlahSubKegiatan = 0;
            $jumlahDiupdate = 0;
            $jumlahPaguDiisi = 0;

            $currentKodeKegiatan = null;
            $currentNamaKegiatan = null;
            $currentBagian = null;

            DB::transaction(function () use (
                $rows,
                $headerIndex,
                $kodeColumn,
                $kegiatanColumn,
                $kodeSubColumn,
                $subKegiatanColumn,
                $bagianColumn,
                $paguColumn,
                &$currentKodeKegiatan,
                &$currentNamaKegiatan,
                &$currentBagian,
                &$jumlahBagian,
                &$jumlahKegiatan,
                &$jumlahSubKegiatan,
                &$jumlahDiupdate,
                &$jumlahPaguDiisi
            ) {
                $paguService = $this->paguService();

                [$tahunPagu, $semesterPagu] = $paguService->periodeBerjalan();

                $paguSaatIni = $paguService->dataPeriode($tahunPagu, $semesterPagu);

                foreach (array_slice($rows, $headerIndex + 1) as $rowIndex => $row) {
                    $kodeExcel = $this->cleanExcelValue($row[$kodeColumn] ?? null);

                    $namaKegiatanExcel = $this->cleanExcelValue($row[$kegiatanColumn] ?? null);

                    $kodeSub = $this->cleanExcelValue($row[$kodeSubColumn] ?? null);

                    $namaSub = $this->cleanExcelValue($row[$subKegiatanColumn] ?? null);

                    $bagianExcel = $this->cleanExcelValue($row[$bagianColumn] ?? null);

                    $paguExcel = $paguColumn !== null
                        ? $this->parsePaguExcel($row[$paguColumn] ?? null)
                        : null;

                    if ($bagianExcel !== '') {
                        $currentBagian = $bagianExcel;
                    }

                    if ($kodeExcel !== '') {
                        $currentKodeKegiatan = $kodeExcel;
                    }

                    if ($namaKegiatanExcel !== '') {
                        $namaBerubah = $currentNamaKegiatan !== $namaKegiatanExcel;

                        $currentNamaKegiatan = $namaKegiatanExcel;

                        if ($kodeExcel === '' && $namaBerubah) {
                            $kodeHasilInfer = $this->inferActivityCodeFromSubCode($kodeSub);

                            if ($kodeHasilInfer !== null) {
                                $currentKodeKegiatan = $kodeHasilInfer;
                            }
                        }
                    }

                    if ($kodeSub === '' || $namaSub === '') {
                        continue;
                    }

                    if ($currentBagian === null || $currentBagian === '') {
                        Log::warning(
                            'Baris Excel dilewati karena Bagian kosong.',
                            ['excel_row' => $rowIndex + $headerIndex + 2]
                        );

                        continue;
                    }

                    if (
                        $currentKodeKegiatan === null
                        || $currentKodeKegiatan === ''
                        || $currentNamaKegiatan === null
                        || $currentNamaKegiatan === ''
                    ) {
                        Log::warning(
                            'Baris Excel dilewati karena Kegiatan tidak lengkap.',
                            [
                                'excel_row' => $rowIndex + $headerIndex + 2,
                                'kode_sub' => $kodeSub,
                                'nama_sub' => $namaSub,
                            ]
                        );

                        continue;
                    }

                    $bagian = Bagian::whereRaw(
                        'LOWER(TRIM(nama)) = ?',
                        [strtolower(trim($currentBagian))]
                    )->first();

                    if (!$bagian) {
                        $namaBagianBaru = trim($currentBagian);

                        $bagian = Bagian::create([
                            'nama' => $namaBagianBaru,
                            'slug' => Str::slug($namaBagianBaru),
                        ]);

                        $jumlahBagian++;
                    }

                    $kegiatan = Kegiatan::where('kode_rekening', $currentKodeKegiatan)
                        ->where('nama_kegiatan', $currentNamaKegiatan)
                        ->first();

                    if (!$kegiatan) {
                        $kegiatan = Kegiatan::create([
                            'kode_rekening' => $currentKodeKegiatan,
                            'nama_kegiatan' => $currentNamaKegiatan,
                        ]);

                        $jumlahKegiatan++;
                    }

                    $sub = SubKegiatan::where('kegiatan_id', $kegiatan->id)
                        ->where('bagian_id', $bagian->id)
                        ->where('kode', $kodeSub)
                        ->first();

                    if (!$sub) {
                        $subBaru = SubKegiatan::create([
                            'kegiatan_id' => $kegiatan->id,
                            'bagian_id' => $bagian->id,
                            'kode' => $kodeSub,
                            'nama' => $namaSub,
                            'pagu_anggaran' => 0,
                            'diajukan' => false,
                        ]);

                        $jumlahSubKegiatan++;

                        if ($paguExcel !== null) {
                            $paguService->setPaguDasar($subBaru, $paguExcel);
                            $this->catatPerubahanPagu($subBaru, 0.0);
                            $jumlahPaguDiisi++;
                        }
                    } else {
                        $perluUpdate = false;

                        if ($sub->nama !== $namaSub) {
                            $sub->nama = $namaSub;
                            $perluUpdate = true;
                        }

                        if ($paguExcel !== null) {
                            $dasarSaatIni = (float) optional(
                                $paguSaatIni->get($sub->id)
                            )->pagu_dasar;

                            if ($dasarSaatIni !== $paguExcel) {
                                $paguService->setPaguDasar($sub, $paguExcel);
                                $this->catatPerubahanPagu($sub, $dasarSaatIni);
                                $perluUpdate = true;
                                $jumlahPaguDiisi++;
                            }
                        }

                        if ($perluUpdate) {
                            if ($sub->isDirty('nama')) {
                                $sub->save();
                            }

                            $jumlahDiupdate++;
                        }
                    }
                }

                if ($paguColumn !== null) {
                    $alokasi = $this->hitungAlokasiSetda();

                    if (
                        $alokasi['totalSetda'] > 0
                        && $alokasi['totalTeralokasi'] > $alokasi['batas']
                    ) {
                        throw new \RuntimeException(
                            'Import dibatalkan: total Pagu Anggaran semester ini setelah import ' .
                            '(Rp ' . number_format($alokasi['totalTeralokasi'], 0, ',', '.') . ') ' .
                            'melebihi batas alokasi semester ini ' .
                            '(Rp ' . number_format($alokasi['batas'], 0, ',', '.') . '). ' .
                            'Periksa kembali nominal di kolom Pagu Anggaran pada file Excel, atau tambah dulu ' .
                            'Total Anggaran SETDA lewat halaman Kegiatan & Dokumen.'
                        );
                    }
                }
            });

            $pesanPagu = $paguColumn !== null
                ? " Pagu Anggaran terisi/diperbarui otomatis dari Excel: {$jumlahPaguDiisi} Sub Kegiatan."
                : '';

            return back()->with(
                'success',
                'Import Excel berhasil. '
                . "Bagian baru: {$jumlahBagian}, "
                . "Kegiatan baru: {$jumlahKegiatan}, "
                . "Sub Kegiatan baru: {$jumlahSubKegiatan}, "
                . "data master diperbarui: {$jumlahDiupdate}."
                . $pesanPagu
            );
        } catch (Throwable $e) {
            Log::error(
                'Gagal import DATA KEGIATAN SETDA.xlsx',
                [
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]
            );

            return back()->with('error', 'Import Excel gagal: ' . $e->getMessage());
        }
    }

    /*
    |--------------------------------------------------------------------------
    | IMPORT MASTER ANGGARAN - FILE SPD
    |--------------------------------------------------------------------------
    |
    | Satu file SPD mengisi DUA hal:
    |  A. Pagu dasar semester berjalan per Sub Kegiatan.
    |  B. Uraian belanja (rekening "5.") per Sub Kegiatan -> master_uraian_belanjas
    |     lewat MasterUraianImport (dibaca tombol "Ambil Data Anggaran").
    |
    | PERBAIKAN: kode Sub Kegiatan dicocokkan lewat kunciKodeSpd(), jadi
    | "4-01.02.2.03.003" dan "4.01.02.2.03.0003" dianggap sama.
    |
    */

    public function importMaster(Request $request)
    {
        $this->allowAdmin();

        $validated = $request->validate(
            [
                'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
            ],
            [
                'file.required' => 'Pilih file Excel SPD terlebih dahulu.',
                'file.file' => 'File yang dikirim tidak valid.',
                'file.mimes' => 'File harus berformat XLSX, XLS, atau CSV.',
                'file.max' => 'Ukuran file maksimal 10 MB.',
            ]
        );

        $berkas = $validated['file'];

        try {
            $paguService = $this->paguService();

            $paguService->pastikanPeriodeBerjalan();

            $spreadsheet = IOFactory::load($berkas->getRealPath());

            $deteksi = null;
            $rows = [];
            $namaSheet = '';
            $sheetDicek = [];
            $contohBaris = '';

            foreach ($spreadsheet->getAllSheets() as $sheet) {

                $barisSheet = $sheet->toArray(null, true, true, false);

                $sheetDicek[] = $sheet->getTitle();

                if (empty($barisSheet)) {
                    continue;
                }

                if ($contohBaris === '') {
                    $contohBaris = 'Sheet "' . $sheet->getTitle() . '" -> ' .
                        $this->ringkasanBarisAwal($barisSheet);
                }

                $hasil = $this->deteksiKolomSpd($barisSheet);

                if ($hasil !== null) {
                    $deteksi = $hasil;
                    $rows = $barisSheet;
                    $namaSheet = $sheet->getTitle();
                    break;
                }
            }

            if ($deteksi === null) {

                Log::warning('Import Master Anggaran: header tidak ditemukan.', [
                    'sheet' => $sheetDicek,
                    'contoh_baris' => $contohBaris,
                ]);

                return back()->with(
                    'error',
                    'Kolom kode dan kolom nominal (Pagu / SPD / Jumlah / Anggaran) tidak ditemukan ' .
                    'di 30 baris pertama. Sheet yang dicek: ' . implode(', ', $sheetDicek) . '. ' .
                    ($contohBaris !== '' ? 'Isi baris awal: ' . $contohBaris : 'File tidak berisi data.')
                );
            }

            if ($deteksi['kode_dari_data']) {
                return back()->with(
                    'error',
                    'Import dibatalkan, tidak ada yang disimpan: header kolom kode tidak ditemukan ' .
                    '(sheet ' . $namaSheet . ', nominal terbaca dari "' . $deteksi['nominal_teks'] . '"). ' .
                    'Isi baris awal: ' . $this->ringkasanBarisAwal($rows)
                );
            }

            $headerIndex = $deteksi['header_akhir'];
            $kodeColumn = $deteksi['kode'];
            $nominalColumn = $deteksi['nominal'];

            // PERBAIKAN: kunci kode dinormalkan (tanda hubung = titik, segmen
            // terakhir dibaca sebagai angka).
            $subByKode = SubKegiatan::all()->groupBy(
                fn ($s) => $this->kunciKodeSpd($s->kode)
            );

            $perKode = [];
            $kodeGanda = 0;
            $terlaluKecil = [];

            foreach (array_slice($rows, $headerIndex + 1) as $row) {

                $nominal = $this->parsePaguExcel($row[$nominalColumn] ?? null);

                if ($nominal === null || $nominal <= 0) {
                    continue;
                }

                $kandidat = $this->kandidatKodeSpd($row[$kodeColumn] ?? null);

                if (empty($kandidat)) {
                    continue;
                }

                $kode = $kandidat[0];

                foreach ($kandidat as $k) {
                    if ($subByKode->has($this->kunciKodeSpd($k))) {
                        $kode = $k;
                        break;
                    }
                }

                $kode = $this->kunciKodeSpd($kode);

                if ($nominal < 1000) {
                    if ($subByKode->has($kode)) {
                        $terlaluKecil[] = $kode . ' = ' . $nominal;
                    }

                    continue;
                }

                if (isset($perKode[$kode])) {
                    $kodeGanda++;
                }

                $perKode[$kode] = ($perKode[$kode] ?? 0.0) + $nominal;
            }

            if (empty($perKode)) {
                return back()->with(
                    'error',
                    'Tidak ada baris berisi kode dan nominal yang bisa dibaca dari file. ' .
                    'Kolom terbaca: kode = "' . $deteksi['kode_teks'] . '", nominal = "' .
                    $deteksi['nominal_teks'] . '" (sheet ' . $namaSheet . ').'
                );
            }

            $naik = 0;
            $turun = 0;
            $tetap = 0;
            $tidakDitemukan = [];
            $ambigu = [];

            DB::transaction(function () use (
                $perKode,
                $subByKode,
                $paguService,
                &$naik,
                &$turun,
                &$tetap,
                &$tidakDitemukan,
                &$ambigu
            ) {
                [$tahun, $semester] = $paguService->periodeBerjalan();

                $paguSaatIni = $paguService->dataPeriode($tahun, $semester);

                foreach ($perKode as $kode => $nominal) {

                    $kode = (string) $kode;

                    $cocok = $subByKode->get($kode, collect());

                    if ($cocok->isEmpty()) {
                        $tidakDitemukan[] = $kode;
                        continue;
                    }

                    if ($cocok->count() > 1) {
                        $ambigu[] = $kode;
                        continue;
                    }

                    $sub = $cocok->first();

                    $lama = (float) optional($paguSaatIni->get($sub->id))->pagu_dasar;

                    $nominal = (float) round($nominal);

                    if (abs($lama - $nominal) < 0.5) {
                        $tetap++;
                        continue;
                    }

                    $nominal > $lama ? $naik++ : $turun++;

                    $paguService->setPaguDasar($sub, $nominal);

                    $this->catatPerubahanPagu($sub, $lama);
                }

                $alokasi = $this->hitungAlokasiSetda();

                if (
                    $alokasi['totalSetda'] > 0
                    && $alokasi['totalTeralokasi'] > $alokasi['batas']
                ) {
                    throw new \RuntimeException(
                        'Import dibatalkan: total pagu semester ini setelah import (Rp ' .
                        number_format($alokasi['totalTeralokasi'], 0, ',', '.') .
                        ') melebihi ' .
                        ($alokasi['plafon'] !== null
                            ? 'batas alokasi semester ini (Pagu Semester + sisa terbawa)'
                            : 'Total Anggaran SETDA') .
                        ' (Rp ' . number_format($alokasi['batas'], 0, ',', '.') . '). ' .
                        'Periksa nominal di file, atau naikkan dulu Total Anggaran / Pagu Semester ' .
                        'lewat ikon pensil di kartu Total Anggaran.'
                    );
                }
            });

            if (($naik + $turun + $tetap) === 0) {

                Log::info('Import Master Anggaran: tidak ada kode yang cocok.', [
                    'contoh_kode_file' => array_slice(array_keys($perKode), 0, 20),
                ]);

                return back()->with(
                    'error',
                    'Tidak ada kode di file yang cocok dengan Sub Kegiatan di master. ' .
                    'Contoh kode di file: ' . implode(', ', array_slice(array_keys($perKode), 0, 3)) . '. ' .
                    'Contoh kode di master: ' . implode(', ', $subByKode->keys()->take(3)->all()) . '. ' .
                    'Pastikan format kodenya sama.'
                );
            }

            /*
            | IMPORT URAIAN BELANJA DARI FILE YANG SAMA
            */

            $hasilUraian = null;
            $errorUraian = null;

            try {
                $importUraian = new MasterUraianImport();

                // Baris dari sheet yang terdeteksi berisi tabel SPD (bukan harus sheet pertama).
                $importUraian->prosesBaris($rows);

                $hasilUraian = $importUraian->getResults();

                // DIAGNOSA: hasil hitungan importer uraian dicatat ke log.
                Log::info('HASIL IMPORT URAIAN', $hasilUraian);
            } catch (Throwable $e) {
                $errorUraian = $e->getMessage();

                Log::error(
                    'Gagal import uraian belanja master (dari Import Master Anggaran)',
                    [
                        'message' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ]
                );
            }

            Cache::forever('import_master_terakhir', [
                'waktu' => now()->toDateTimeString(),
                'oleh' => Auth::user()->name ?? '-',
                'file' => $berkas->getClientOriginalName(),
                'naik' => $naik,
                'turun' => $turun,
                'baru' => (int) ($hasilUraian['baru'] ?? 0),
                'tetap' => $tetap,
                'uraian_diperbarui' => (int) ($hasilUraian['diperbarui'] ?? 0),
                'uraian_dihapus' => (int) ($hasilUraian['dihapus'] ?? 0),
            ]);

            $cocok = $naik + $turun + $tetap;

            $pesan = "Import Master Anggaran selesai: {$cocok} Sub Kegiatan cocok " .
                "({$naik} pagu naik, {$turun} pagu turun, {$tetap} tidak berubah).";

            if ($errorUraian !== null) {
                return back()->with(
                    'error',
                    $pesan . ' NAMUN uraian belanja GAGAL diimpor: ' . $errorUraian .
                    ' Pagu sudah tersimpan. Perbaiki masalahnya lalu import ulang file yang sama.'
                );
            }

            if (!empty($tidakDitemukan)) {
                $pesan .= ' ' . count($tidakDitemukan) .
                    ' baris lain dilewati karena kodenya bukan Sub Kegiatan di master ' .
                    '(Program, Kegiatan, atau uraian belanja ikut terhitung di sini).';

                Log::info('Import Master Anggaran: kode tidak cocok (20 pertama).', [
                    'kode' => array_slice($tidakDitemukan, 0, 20),
                ]);
            }

            if (!empty($ambigu)) {
                $pesan .= ' ' . count($ambigu) . ' kode dilewati karena dipakai lebih dari satu Sub Kegiatan (contoh: ' .
                    implode(', ', array_slice($ambigu, 0, 5)) . ').';
            }

            if ($kodeGanda > 0) {
                $pesan .= " {$kodeGanda} baris memakai kode yang sama dan nominalnya dijumlahkan.";
            }

            $tidakAdaDiFile = $subByKode->keys()
                ->map(fn ($k) => (string) $k)
                ->reject(fn ($k) => array_key_exists($k, $perKode))
                ->values();

            if ($tidakAdaDiFile->isNotEmpty()) {
                $pesan .= ' ' . $tidakAdaDiFile->count() .
                    ' Sub Kegiatan di master TIDAK ditemukan di file (pagu tidak diubah), contoh: ' .
                    $tidakAdaDiFile->take(8)->implode(', ') . '.';
            }

            if (!empty($terlaluKecil)) {
                $pesan .= ' ' . count($terlaluKecil) .
                    ' baris dilewati karena nominalnya di bawah Rp 1.000 (kemungkinan salah baca): ' .
                    implode('; ', array_slice($terlaluKecil, 0, 8)) . '.';
            }

            $pesan .= $this->ringkasanUraianImport($hasilUraian ?? []);

            $pesan .= ' Kolom pagu terbaca: kode = "' . $deteksi['kode_teks'] .
                '", nominal = "' . $deteksi['nominal_teks'] .
                '" (sheet ' . $namaSheet . ').';

            return back()->with('success', $pesan);
        } catch (Throwable $e) {
            Log::error(
                'Gagal Import Master Anggaran (SPD)',
                [
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]
            );

            return back()->with(
                'error',
                'Import Master Anggaran gagal: ' . $e->getMessage()
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | TAMBAH KEGIATAN / SUB KEGIATAN (MASTER BARU)
    |--------------------------------------------------------------------------
    */

    public function storeKegiatan(Request $request)
    {
        $this->allowAdmin();

        $validated = $request->validate(
            [
                'kode_rekening' => ['required', 'string', 'max:100'],
                'nama_kegiatan' => ['required', 'string', 'max:255'],
            ],
            [
                'kode_rekening.required' => 'Kode Rekening wajib diisi.',
                'nama_kegiatan.required' => 'Nama Kegiatan wajib diisi.',
            ]
        );

        $sudahAda = Kegiatan::where('kode_rekening', $validated['kode_rekening'])
            ->where('nama_kegiatan', $validated['nama_kegiatan'])
            ->exists();

        if ($sudahAda) {
            return back()->with(
                'error',
                'Kegiatan dengan Kode Rekening dan Nama tersebut sudah ada di master.'
            );
        }

        Kegiatan::create($validated);

        return back()->with(
            'success',
            'Kegiatan "' . $validated['nama_kegiatan'] . '" berhasil ditambahkan.'
        );
    }

    public function storeSubKegiatan(Request $request)
    {
        $this->allowAdmin();

        $validated = $request->validate(
            [
                'kegiatan_id' => ['required', 'integer', 'exists:kegiatans,id'],
                'bagian_id' => ['required', 'integer', 'exists:bagians,id'],
                'kode' => ['required', 'string', 'max:100'],
                'nama' => ['required', 'string', 'max:255'],
            ],
            [
                'kegiatan_id.required' => 'Kegiatan wajib dipilih.',
                'bagian_id.required' => 'Bagian wajib dipilih.',
                'kode.required' => 'Kode Sub Kegiatan wajib diisi.',
                'nama.required' => 'Nama Sub Kegiatan wajib diisi.',
            ]
        );

        $subKegiatan = SubKegiatan::where('kegiatan_id', $validated['kegiatan_id'])
            ->where('bagian_id', $validated['bagian_id'])
            ->where('kode', $validated['kode'])
            ->first();

        if ($subKegiatan) {
            $subKegiatan->update([
                'nama' => $validated['nama'],
                'diajukan' => true,
            ]);
        } else {
            SubKegiatan::create([
                'kegiatan_id' => $validated['kegiatan_id'],
                'bagian_id' => $validated['bagian_id'],
                'kode' => $validated['kode'],
                'nama' => $validated['nama'],
                'pagu_anggaran' => 0,
                'diajukan' => true,
            ]);
        }

        return back()->with(
            'success',
            'Sub Kegiatan "' . $validated['nama'] . '" berhasil diajukan.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE PAGU SATU SUB KEGIATAN
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, SubKegiatan $subKegiatan)
    {
        $this->allowAccess();

        $user = Auth::user();

        if ($user->role === 'user') {
            abort_unless(
                (int) $subKegiatan->bagian_id === (int) $user->bagian_id,
                403,
                'Anda tidak memiliki akses ke Sub Kegiatan ini.'
            );
        }

        if ($user->role === 'user') {
            abort_unless(
                (bool) $subKegiatan->diajukan,
                404,
                'Sub Kegiatan belum diajukan.'
            );
        }

        $validated = $request->validate(
            [
                'pagu_anggaran' => ['required', 'numeric', 'min:0'],
            ],
            [
                'pagu_anggaran.required' => 'Pagu Anggaran wajib diisi.',
                'pagu_anggaran.numeric' => 'Pagu Anggaran harus berupa angka.',
                'pagu_anggaran.min' => 'Pagu Anggaran tidak boleh kurang dari 0.',
            ]
        );

        $paguDiminta = (float) $validated['pagu_anggaran'];

        $paguService = $this->paguService();

        $paguService->pastikanPeriodeBerjalan();

        $peringatan = '';

        $terpakai = $paguService->terpakaiTotal($subKegiatan->id);

        if ($paguService->kumulatifJikaDasar($subKegiatan->id, $paguDiminta) < $terpakai) {
            $peringatan =
                ' Peringatan: pagu ini lebih kecil dari total yang sudah diajukan lewat SPJ tahun ini (Rp ' .
                number_format($terpakai, 0, ',', '.') . ').';
        }

        $alokasi = $this->hitungAlokasiSetda($subKegiatan->id);

        $terbawa = $paguService->sisaTerbawaBerjalan($subKegiatan->id);

        if (($paguDiminta + $terbawa) > $alokasi['sisaBisaDialokasikan']) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    'Pagu Anggaran untuk Sub Kegiatan "' . $subKegiatan->nama .
                    '" (Rp ' . number_format($paguDiminta + $terbawa, 0, ',', '.') .
                    ' termasuk sisa terbawa) melebihi sisa Total Anggaran SETDA yang bisa dialokasikan ' .
                    '(Rp ' . number_format($alokasi['sisaBisaDialokasikan'], 0, ',', '.') .
                    ' dari Total Anggaran SETDA Rp ' . number_format($alokasi['totalSetda'], 0, ',', '.') . '). ' .
                    'Kurangi nominal ini, atau tambah dulu Total Anggaran SETDA.'
                );
        }

        [$tahunBerjalan, $semesterBerjalan] = $paguService->periodeBerjalan();

        $lamaDasar = (float) optional(
            $paguService->dataPeriode($tahunBerjalan, $semesterBerjalan)->get($subKegiatan->id)
        )->pagu_dasar;

        $paguService->setPaguDasar($subKegiatan, $paguDiminta);

        if ($lamaDasar !== $paguDiminta) {
            $this->catatPerubahanPagu($subKegiatan, $lamaDasar);
        }

        if ($user->role === 'user') {
            return redirect()
                ->route('user.anggaran.index')
                ->with('success', 'Pagu Anggaran berhasil disimpan.' . $peringatan);
        }

        return redirect()
            ->route('admin.anggaran.index', $this->paramFilter())
            ->with('success', 'Pagu Anggaran berhasil disimpan.' . $peringatan);
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN SEMUA PAGU
    |--------------------------------------------------------------------------
    */

    public function updatePaguSemua(Request $request)
    {
        $this->allowAdmin();

        $validated = $request->validate(
            [
                'pagu' => ['required', 'array', 'min:1'],
                'pagu.*' => ['required', 'numeric', 'min:0'],
            ],
            [
                'pagu.required' => 'Tidak ada perubahan pagu yang dikirim.',
                'pagu.*.numeric' => 'Pagu Anggaran harus berupa angka.',
                'pagu.*.min' => 'Pagu Anggaran tidak boleh kurang dari 0.',
            ]
        );

        $paguService = $this->paguService();

        $paguService->pastikanPeriodeBerjalan();

        [$tahun, $semester] = $paguService->periodeBerjalan();

        $paguPeriode = $paguService->dataPeriode($tahun, $semester);

        $subs = SubKegiatan::whereIn('id', array_keys($validated['pagu']))
            ->get()
            ->keyBy('id');

        $perubahan = [];
        $selisih = 0.0;
        $peringatan = [];

        foreach ($validated['pagu'] as $id => $nilai) {

            $sub = $subs->get((int) $id);

            if (!$sub) {
                continue;
            }

            $baru = (float) $nilai;

            $lama = (float) optional($paguPeriode->get($sub->id))->pagu_dasar;

            if ($baru === $lama) {
                continue;
            }

            $terpakai = $paguService->terpakaiTotal($sub->id);

            if ($paguService->kumulatifJikaDasar($sub->id, $baru) < $terpakai) {
                $peringatan[] =
                    '"' . $sub->nama . '" lebih kecil dari yang sudah diajukan lewat SPJ tahun ini (Rp ' .
                    number_format($terpakai, 0, ',', '.') . ').';
            }

            $perubahan[] = [$sub, $baru, $lama];
            $selisih += ($baru - $lama);
        }

        if (empty($perubahan)) {
            return redirect()
                ->route('admin.anggaran.index', $this->paramFilter())
                ->with('success', 'Tidak ada perubahan pagu.');
        }

        $alokasi = $this->hitungAlokasiSetda();

        if (
            $selisih > 0
            && ($alokasi['totalTeralokasi'] + $selisih) > $alokasi['batas']
        ) {
            return redirect()
                ->route('admin.anggaran.index', $this->paramFilter())
                ->with(
                    'error',
                    'Tidak ada pagu yang disimpan. Total pagu setelah perubahan (Rp ' .
                    number_format($alokasi['totalTeralokasi'] + $selisih, 0, ',', '.') .
                    ') melebihi ' .
                    ($alokasi['plafon'] !== null
                        ? 'batas alokasi semester ini (Pagu Semester + sisa terbawa)'
                        : 'Total Anggaran SETDA') .
                    ' (Rp ' .
                    number_format($alokasi['batas'], 0, ',', '.') . ').'
                );
        }

        DB::transaction(function () use ($perubahan, $paguService) {
            foreach ($perubahan as [$sub, $baru, $lama]) {
                $paguService->setPaguDasar($sub, $baru);
                $this->catatPerubahanPagu($sub, $lama);
            }
        });

        return redirect()
            ->route('admin.anggaran.index', $this->paramFilter())
            ->with(
                'success',
                count($perubahan) . ' pagu Sub Kegiatan berhasil disimpan.' .
                (empty($peringatan)
                    ? ''
                    : ' Peringatan: ' . implode(' ', $peringatan))
            );
    }

    /*
    |--------------------------------------------------------------------------
    | EDIT TOTAL ANGGARAN SETDA + PAGU SEMESTER 1 & 2
    |--------------------------------------------------------------------------
    */

    public function updateTotal(Request $request)
    {
        $this->allowAdmin();

        $validated = $request->validate(
            [
                'total_anggaran' => ['required', 'numeric', 'min:0'],
                'pagu_semester_1' => ['nullable', 'numeric', 'min:0'],
                'pagu_semester_2' => ['nullable', 'numeric', 'min:0'],
            ],
            [
                'total_anggaran.required' => 'Total Anggaran wajib diisi.',
                'total_anggaran.numeric' => 'Total Anggaran harus berupa angka.',
                'total_anggaran.min' => 'Total Anggaran tidak boleh kurang dari 0.',
                'pagu_semester_1.numeric' => 'Pagu Semester 1 harus berupa angka.',
                'pagu_semester_1.min' => 'Pagu Semester 1 tidak boleh kurang dari 0.',
                'pagu_semester_2.numeric' => 'Pagu Semester 2 harus berupa angka.',
                'pagu_semester_2.min' => 'Pagu Semester 2 tidak boleh kurang dari 0.',
            ]
        );

        $total = round((float) $validated['total_anggaran'], 2);
        $sem1 = round((float) ($validated['pagu_semester_1'] ?? 0), 2);
        $sem2 = round((float) ($validated['pagu_semester_2'] ?? 0), 2);

        $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');

        if (($sem1 + $sem2) > $total) {
            return back()
                ->withInput()
                ->withErrors([
                    'pagu_semester_2' =>
                        'Pagu Semester 1 + Semester 2 (' . $rp($sem1 + $sem2) .
                        ') melebihi Total Anggaran (' . $rp($total) . ').',
                ]);
        }

        $paguService = $this->paguService();

        $paguService->pastikanPeriodeBerjalan();

        [$tahun, $semester] = $paguService->periodeBerjalan();

        $teralokasi = $paguService->totalEfektifBerjalan();

        if ($total < $teralokasi) {
            return back()
                ->withInput()
                ->withErrors([
                    'total_anggaran' =>
                        'Total Anggaran tidak boleh lebih kecil dari pagu yang sudah dibagikan ke Sub Kegiatan (' .
                        $rp($teralokasi) . ').',
                ]);
        }

        $plafonBerjalanBaru = $semester === 1 ? $sem1 : $sem2;

        if ($plafonBerjalanBaru > 0) {
            $batasBaru = $plafonBerjalanBaru + $paguService->totalTerbawaBerjalan();

            if ($batasBaru < $teralokasi) {
                return back()
                    ->withInput()
                    ->withErrors([
                        ($semester === 1 ? 'pagu_semester_1' : 'pagu_semester_2') =>
                            'Pagu Semester ' . $semester . ' tidak boleh lebih kecil dari pagu yang sudah dibagikan ke Sub Kegiatan (' .
                            $rp($teralokasi) . ', termasuk sisa terbawa).',
                    ]);
            }
        }

        DB::transaction(function () use ($total, $sem1, $sem2, $tahun, $paguService) {

            $totalSaatIni = round((float) AnggaranMaster::sum('jumlah'), 2);

            $selisih = round($total - $totalSaatIni, 2);

            if (abs($selisih) >= 0.01) {

                $baris = new AnggaranMaster();

                $baris->forceFill([
                    'jumlah' => $selisih,
                    'keterangan' => 'Penyesuaian total anggaran (edit oleh ' .
                        (Auth::user()->name ?? 'admin') . ')',
                ]);

                if (Schema::hasColumn($baris->getTable(), 'user_id')) {
                    $baris->user_id = Auth::id();
                }

                $baris->save();
            }

            $paguService->simpanPlafon($tahun, 1, $sem1);
            $paguService->simpanPlafon($tahun, 2, $sem2);
        });

        return redirect()
            ->route('admin.anggaran.index', $this->paramFilter())
            ->with(
                'success',
                'Total Anggaran SETDA menjadi ' . $rp($total) .
                '. Pagu Semester 1: ' . $rp($sem1) .
                ', Semester 2: ' . $rp($sem2) . '.'
            );
    }

    public function bukaSemesterBaru(Request $request)
    {
        $this->allowAdmin();

        $paguService = $this->paguService();

        [$tahun, $semester] = $paguService->bukaSemesterBaru();

        return redirect()
            ->route('admin.anggaran.index')
            ->with(
                'success',
                $paguService->label($tahun, $semester) .
                ' berhasil dibuka. Pagu disalin dari semester sebelumnya dan sisa terbawa sudah dihitung. ' .
                'Silakan edit pagu yang berubah, lalu klik Simpan semua.'
            );
    }

    public function destroy($id)
    {
        $this->allowAdmin();

        DB::transaction(function () use ($id) {

            $subKegiatan = SubKegiatan::findOrFail($id);

            $spjSubKegiatans = SpjSubKegiatan::where('sub_kegiatan_id', $subKegiatan->id)->get();

            foreach ($spjSubKegiatans as $spjSubKegiatan) {
                SpjRealisasi::where('spj_sub_kegiatan_id', $spjSubKegiatan->id)->delete();

                $spjSubKegiatan->delete();
            }

            $subKegiatan->update([
                'diajukan' => false,
                'pagu_anggaran' => 0,
            ]);

            $this->paguService()->kosongkan($subKegiatan);
        });

        return redirect()
            ->back()
            ->with('success', 'Pengajuan Sub Kegiatan berhasil dibatalkan. Master tetap tersedia.');
    }

    public function destroyKegiatan(Request $request, $kegiatanId)
    {
        $this->allowAdmin();

        DB::transaction(function () use ($request, $kegiatanId) {
            $kegiatan = Kegiatan::findOrFail($kegiatanId);

            $bagianId = $request->filled('bagian_id')
                ? (int) $request->bagian_id
                : null;

            $subKegiatans = SubKegiatan::query()
                ->where('kegiatan_id', $kegiatan->id)
                ->where('diajukan', true)
                ->when($bagianId !== null, function ($query) use ($bagianId) {
                    $query->where('bagian_id', $bagianId);
                })
                ->get();

            foreach ($subKegiatans as $subKegiatan) {

                $spjSubKegiatans = SpjSubKegiatan::where('sub_kegiatan_id', $subKegiatan->id)->get();

                foreach ($spjSubKegiatans as $spjSubKegiatan) {

                    SpjRealisasi::where('spj_sub_kegiatan_id', $spjSubKegiatan->id)->delete();

                    $spjSubKegiatan->delete();
                }

                $subKegiatan->update([
                    'diajukan' => false,
                    'pagu_anggaran' => 0,
                ]);

                $this->paguService()->kosongkan($subKegiatan);
            }
        });

        return redirect()
            ->back()
            ->with('success', 'Pengajuan Kegiatan berhasil dibatalkan. Data master tetap tersedia.');
    }

    public function subKegiatanByKegiatan(Request $request, Kegiatan $kegiatan)
    {
        $this->allowAccess();

        $user = Auth::user();

        if ($user->role === 'user') {

            abort_unless($user->bagian_id, 403, 'User belum memiliki Bagian.');

            $bagianId = (int) $user->bagian_id;
        } else {

            $bagianId = $request->filled('bagian_id')
                ? (int) $request->bagian_id
                : null;

            if ($bagianId !== null) {
                abort_unless(
                    Bagian::whereKey($bagianId)->exists(),
                    404,
                    'Bagian tidak ditemukan.'
                );
            }
        }

        $query = SubKegiatan::query()
            ->where('kegiatan_id', $kegiatan->id)
            ->with('bagian:id,nama')
            ->orderBy('kode');

        if ($bagianId !== null) {
            $query->where('bagian_id', $bagianId);
        }

        return response()->json(
            $query->get([
                'id',
                'kegiatan_id',
                'bagian_id',
                'kode',
                'nama',
                'pagu_anggaran',
                'diajukan',
            ])
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RINGKASAN HASIL IMPORT URAIAN BELANJA
    |--------------------------------------------------------------------------
    */

    private function ringkasanUraianImport(array $hasil): string
    {
        if (empty($hasil)) {
            return '';
        }

        if ((int) ($hasil['rekening_terbaca'] ?? 0) === 0) {
            return ' Uraian belanja: tidak ada baris rekening belanja (kode diawali "5.", ' .
                'mis. 5.1.01.01.001.00078) yang terbaca di sheet pertama, jadi uraian belanja tidak diimpor. ' .
                'Pastikan baris rekening berada tepat di bawah baris Sub Kegiatannya.';
        }

        $teks = sprintf(
            ' Uraian belanja Tahun %d Semester %s: %d baru, %d diperbarui, %d tidak berubah, %d dihapus (%d Sub Kegiatan).',
            (int) ($hasil['tahun'] ?? 0),
            (string) ($hasil['semester'] ?? '-'),
            (int) ($hasil['baru'] ?? 0),
            (int) ($hasil['diperbarui'] ?? 0),
            (int) ($hasil['tidak_berubah'] ?? 0),
            (int) ($hasil['dihapus'] ?? 0),
            (int) ($hasil['sub_diproses'] ?? 0)
        );

        if (!empty($hasil['sub_tidak_ditemukan'])) {
            $teks .= ' ' . count($hasil['sub_tidak_ditemukan']) .
                ' Sub Kegiatan di file tidak ditemukan di master sehingga uraiannya dilewati (contoh: ' .
                implode(', ', array_slice($hasil['sub_tidak_ditemukan'], 0, 5)) . ').';
        }

        if (!empty($hasil['duplikat'])) {
            $teks .= ' ' . count($hasil['duplikat']) . ' baris rekening dobel dilewati.';
        }

        if (!empty($hasil['dilewati_tanpa_angka'])) {
            $teks .= ' ' . count($hasil['dilewati_tanpa_angka']) .
                ' baris rekening dilewati karena tidak ada angka anggaran.';
        }

        return $teks;
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER IMPORT MASTER (SPD)
    |--------------------------------------------------------------------------
    */

    private function kunciHeaderSpd($value): string
    {
        if ($value === null) {
            return '';
        }

        $teks = (string) $value;

        $teks = preg_replace(
            '/[\x{00A0}\x{2007}\x{200B}\x{202F}\x{FEFF}]/u',
            ' ',
            $teks
        ) ?? $teks;

        $teks = mb_strtolower($teks, 'UTF-8');

        $teks = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $teks) ?? $teks;

        return trim($teks);
    }

    private function bersihkanKodeSpd($value): string
    {
        if ($value === null) {
            return '';
        }

        $teks = preg_replace(
            '/[\x{00A0}\x{2007}\x{200B}\x{202F}\x{FEFF}]/u',
            ' ',
            (string) $value
        ) ?? (string) $value;

        $teks = preg_replace('/\s+/u', ' ', $teks) ?? $teks;

        return trim($teks);
    }

    // BARU: "4-01.02.2.03.003" dan "4.01.02.2.03.0003" jadi kunci yang sama.
    private function kunciKodeSpd($value): string
    {
        $t = $this->bersihkanKodeSpd($value);

        if (!preg_match('/^\d+(?:[.\-]\d+)+$/', $t)) {
            return $t;
        }

        $seg = explode('.', str_replace('-', '.', $t));
        $seg[count($seg) - 1] = (string) (int) end($seg);

        return implode('.', $seg);
    }

    private function kandidatKodeSpd($value): array
    {
        $bersih = $this->bersihkanKodeSpd($value);

        if ($bersih === '') {
            return [];
        }

        $kandidat = [$bersih];

        if (
            preg_match('/^(\d+(?:[.\-]\d+)+)/u', $bersih, $m)
            && $m[1] !== $bersih
        ) {
            $kandidat[] = $m[1];
        }

        return $kandidat;
    }

    private function ringkasanBarisAwal(array $rows, int $maks = 6): string
    {
        $hasil = [];

        foreach ($rows as $i => $row) {

            $sel = [];

            foreach ($row as $value) {
                $teks = $this->bersihkanKodeSpd($value);

                if ($teks !== '') {
                    $sel[] = mb_substr($teks, 0, 30);
                }
            }

            if (empty($sel)) {
                continue;
            }

            $hasil[] = 'Baris ' . ($i + 1) . ': ' . implode(' | ', array_slice($sel, 0, 8));

            if (count($hasil) >= $maks) {
                break;
            }
        }

        return implode(' || ', $hasil);
    }

    private function deteksiKolomSpd(array $rows): ?array
    {
        $rows = array_values($rows);

        $namaNominal = [
            'jumlah spd periode',
            'spd periode',
            'jumlah spd',
            'periode ini',
            'pagu anggaran',
            'pagu',
            'jumlah',
            'anggaran',
            'nilai',
            'nominal',
        ];

        $jumlahBaris = count($rows);
        $batas = min($jumlahBaris, 30);

        for ($mulai = 0; $mulai < $batas; $mulai++) {

            $maksSpan = 0;

            while (
                $maksSpan < 3
                && ($mulai + $maksSpan) < $jumlahBaris
                && $this->barisSepertiHeaderSpd($rows[$mulai + $maksSpan])
            ) {
                $maksSpan++;
            }

            for ($span = $maksSpan; $span >= 1; $span--) {

                $akhir = $mulai + $span - 1;

                $header = [];

                for ($r = $mulai; $r <= $akhir; $r++) {

                    $terisi = 0;

                    foreach ($rows[$r] as $value) {
                        if ($this->kunciHeaderSpd($value) !== '') {
                            $terisi++;
                        }
                    }

                    if ($terisi < 2 && $span > 1) {
                        continue;
                    }

                    foreach ($rows[$r] as $col => $value) {
                        $teks = $this->kunciHeaderSpd($value);

                        if ($teks !== '' && mb_strlen($teks) <= 200) {
                            $header[$col] = trim(($header[$col] ?? '') . ' ' . $teks);
                        }
                    }
                }

                if (empty($header)) {
                    continue;
                }

                $kolomKode = null;
                $kolomKodeSub = null;

                foreach ($header as $col => $teks) {
                    if (!str_contains($teks, 'kode')) {
                        continue;
                    }

                    $kolomKode ??= $col;

                    if (str_contains($teks, 'sub')) {
                        $kolomKodeSub ??= $col;
                    }
                }

                $kolomKode = $kolomKodeSub ?? $kolomKode;

                $kolomNominal = null;

                foreach ($namaNominal as $nama) {
                    foreach ($header as $col => $teks) {
                        if (
                            !str_contains($teks, 'akumulasi')
                            && !str_contains($teks, 'sebelum')
                            && !str_contains($teks, 'sisa')
                            && str_contains($teks, $nama)
                        ) {
                            $kolomNominal = $col;
                            break 2;
                        }
                    }
                }

                if ($kolomNominal === null) {
                    continue;
                }

                $kodeDariData = false;

                if ($kolomKode === null || $kolomKode === $kolomNominal) {
                    $kodeDariData = true;
                    $kolomKode = $this->tebakKolomKodeDariData(
                        $rows,
                        $akhir + 1,
                        $kolomNominal
                    );
                }

                if ($kolomKode === null || $kolomKode === $kolomNominal) {
                    continue;
                }

                return [
                    'header_akhir' => $akhir,
                    'kode' => $kolomKode,
                    'nominal' => $kolomNominal,
                    'kode_dari_data' => $kodeDariData,
                    'kode_teks' => $header[$kolomKode] ?? ('kolom ' . ($kolomKode + 1)),
                    'nominal_teks' => $header[$kolomNominal],
                ];
            }
        }

        return null;
    }

    private function barisSepertiHeaderSpd(array $row): bool
    {
        $adaIsi = false;

        foreach ($row as $value) {
            if ($value === null || trim((string) $value) === '') {
                continue;
            }

            if (is_numeric($value)) {
                return false;
            }

            if (preg_match('/^\d+(?:[.\-]\d+){2,}/u', $this->bersihkanKodeSpd($value))) {
                return false;
            }

            $adaIsi = true;
        }

        return $adaIsi;
    }

    private function tebakKolomKodeDariData(array $rows, int $mulai, $kolomNominal)
    {
        $hitung = [];

        foreach (array_slice($rows, $mulai, 200) as $row) {
            foreach ($row as $col => $value) {
                if ($col === $kolomNominal) {
                    continue;
                }

                $teks = $this->bersihkanKodeSpd($value);

                if (preg_match('/^\d+(?:[.\-]\d+){2,}/u', $teks)) {
                    $hitung[$col] = ($hitung[$col] ?? 0) + 1;
                }
            }
        }

        if (empty($hitung)) {
            return null;
        }

        arsort($hitung);

        $kolom = array_key_first($hitung);

        return $hitung[$kolom] >= 3 ? $kolom : null;
    }

    private function normalizeExcelValue($value): string
    {
        if ($value === null) {
            return '';
        }

        $value = trim((string) $value);

        $value = preg_replace('/^\xEF\xBB\xBF/', '', $value);

        $value = preg_replace('/\s+/', ' ', $value);

        return strtolower(trim($value));
    }

    private function cleanExcelValue($value): string
    {
        if ($value === null) {
            return '';
        }

        $value = trim((string) $value);

        $value = preg_replace('/\s+/', ' ', $value);

        return trim($value);
    }

    private function parsePaguExcel($value): ?float
    {
        if ($value === null) {
            return null;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $value = preg_replace('/\s+/u', '', $value) ?? $value;
        $value = preg_replace('/rp\.?/i', '', $value) ?? $value;

        if ($value === '') {
            return null;
        }

        $normalized = str_replace('.', '', $value);
        $normalized = str_replace(',', '.', $normalized);

        return is_numeric($normalized) ? (float) $normalized : null;
    }

    private function findHeaderColumn(array $headers, array $possibleNames): ?int
    {
        foreach ($possibleNames as $name) {

            $name = $this->normalizeExcelValue($name);

            if (array_key_exists($name, $headers)) {
                return $headers[$name];
            }
        }

        return null;
    }

    private function inferActivityCodeFromSubCode(?string $subCode): ?string
    {
        if (!$subCode) {
            return null;
        }

        $subCode = trim($subCode);

        $parts = preg_split('/[.\-]/', $subCode);

        if (!$parts || count($parts) < 2) {
            return null;
        }

        $lastDot = strrpos($subCode, '.');

        $lastDash = strrpos($subCode, '-');

        $position = max(
            $lastDot !== false ? $lastDot : -1,
            $lastDash !== false ? $lastDash : -1
        );

        if ($position <= 0) {
            return null;
        }

        return trim(substr($subCode, 0, $position));
    }
}