<?php

namespace App\Http\Controllers;

use App\Exports\SpjExport;
use App\Exports\SpjTemplateExport;
use App\Imports\SpjImport;
use App\Models\Bagian;
use App\Models\Kegiatan;
use App\Models\Notification;
use App\Models\Rab;
use App\Models\RabDetail;
use App\Models\RabDetailDokumenItem;
use App\Models\Spj;
use App\Models\SpjDokumen;
use App\Models\SpjDokumenItem;
use App\Models\SpjDokumenType;
use App\Models\SpjRealisasi;
use App\Models\SpjRiwayat;
use App\Models\SpjSubKegiatan;
use App\Models\SubKegiatan;
use App\Models\User;
use App\Models\Gu;
use App\Services\UangPersediaanService;
use App\Services\PaguSemesterService;
use App\Support\SpjPush;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class SpjController extends Controller
{
    protected function allowSpjInput(): void
    {
        abort_unless(
            Auth::check() &&
            in_array(Auth::user()->role, [
                'user',
                'admin',
                'super_admin',
            ]),
            403
        );
    }

    protected function allowSpjSubmit(): void
    {
        abort_unless(
            Auth::check() && Auth::user()->role === 'user',
            403,
            'Hanya staff Bagian yang dapat mengajukan SPJ.'
        );

        abort_unless(
            Auth::user()->bagian_id,
            422,
            'Akun Anda belum terhubung ke Bagian manapun. Hubungi admin.'
        );
    }

    protected function kodeSpjLabel(Spj $spj): string
    {
        return $spj->kode_spj
            ?: ('SPJ #' . $spj->id . ' (kode SPJ belum diisi admin)');
    }

    /**
     * Susun ringkasan "apa yang perlu direvisi" untuk ditulis ke riwayat SPJ.
     *
     * Sumbernya:
     * 1) Catatan Verifikator per uraian belanja (rab_details.correction_note).
     * 2) Dokumen per uraian yang ada tetapi BELUM diverifikasi admin
     *    (rab_detail_dokumen_items: ada = true, diverifikasi_at = null).
     *    DIUBAH: catatan pengaju pada dokumen itu (kolom catatan) ikut
     *    ditampilkan di samping nama dokumen.
     * 3) Sub Kegiatan yang ditandai "tidak lengkap" oleh admin beserta
     *    alasannya (spj_dokumens.status = tidak_lengkap, kolom alasan).
     *
     * DIUBAH: kalau ringkasan terlalu panjang, dipotong PER POIN (bukan di
     * tengah kalimat) dan ditutup dengan "dan N poin lainnya".
     *
     * Kosong ('') kalau tidak ada yang bisa dirangkum.
     */
    protected function ringkasanYangDirevisi(Spj $spj): string
    {
        $details = RabDetail::query()
            ->whereHas('rab', function ($query) use ($spj) {
                $query->where('spj_id', $spj->id);
            })
            ->with(['dokumenItems.masterDokumen'])
            ->orderBy('id')
            ->get();

        $baris = [];

        // (3) Sub Kegiatan yang ditandai tidak lengkap oleh admin.
        $spjDokumenTidakLengkap = SpjDokumen::query()
            ->where('spj_id', $spj->id)
            ->whereNotNull('sub_kegiatan_id')
            ->where('status', 'tidak_lengkap')
            ->get();

        if ($spjDokumenTidakLengkap->isNotEmpty()) {

            $namaSubKegiatan = SubKegiatan::query()
                ->whereIn('id', $spjDokumenTidakLengkap->pluck('sub_kegiatan_id'))
                ->get()
                ->keyBy('id');

            foreach ($spjDokumenTidakLengkap as $spjDokumen) {

                $sub = $namaSubKegiatan->get($spjDokumen->sub_kegiatan_id);

                $labelSub = $sub
                    ? trim(($sub->kode ? $sub->kode . ' ' : '') . ($sub->nama ?? ''))
                    : ('Sub Kegiatan #' . $spjDokumen->sub_kegiatan_id);

                $alasan = trim((string) ($spjDokumen->alasan ?? ''));

                $baris[] = '- ' . Str::limit($labelSub, 80)
                    . ' - dokumen ditandai tidak lengkap'
                    . ($alasan !== '' ? (': ' . Str::limit($alasan, 200)) : '');
            }
        }

        foreach ($details as $detail) {

            $namaUraian = trim((string) ($detail->uraian ?? ''));
            $namaUraian = $namaUraian !== ''
                ? Str::limit($namaUraian, 80)
                : ('Uraian #' . $detail->id);

            $catatan = trim((string) ($detail->correction_note ?? ''));

            if ($catatan !== '') {
                $baris[] = '- ' . $namaUraian . ': ' . Str::limit($catatan, 200);
            }

            $dokumenBelumOk = $detail->dokumenItems
                ->filter(function ($item) {
                    return (bool) $item->ada && !$item->diverifikasi_at;
                })
                ->map(function ($item) {
                    $nama = optional($item->masterDokumen)->nama;

                    if (!$nama) {
                        return null;
                    }

                    $catatanPengaju = trim((string) ($item->catatan ?? ''));

                    return $catatanPengaju !== ''
                        ? ($nama . ' (catatan pengaju: ' . Str::limit($catatanPengaju, 80) . ')')
                        : $nama;
                })
                ->filter()
                ->values();

            if ($dokumenBelumOk->isNotEmpty()) {
                $baris[] = '- ' . $namaUraian
                    . ' - dokumen belum terverifikasi: '
                    . Str::limit($dokumenBelumOk->implode(', '), 300);
            }
        }

        if (empty($baris)) {
            return '';
        }

        $batas = 1800;
        $cadangan = 60; // ruang untuk baris "dan N poin lainnya"

        $gabung = implode("\n", $baris);

        if (mb_strlen($gabung) <= $batas) {
            return $gabung;
        }

        $hasil = [];
        $panjang = 0;

        foreach ($baris as $satuBaris) {
            $tambah = mb_strlen($satuBaris) + 1;

            if ($panjang + $tambah > $batas - $cadangan) {
                break;
            }

            $hasil[] = $satuBaris;
            $panjang += $tambah;
        }

        $sisa = count($baris) - count($hasil);

        if ($sisa > 0) {
            $hasil[] = '- dan ' . $sisa . ' poin lainnya (lihat halaman detail SPJ).';
        }

        return implode("\n", $hasil);
    }

    /**
     * Susun daftar dokumen yang sudah diperbaiki pengaju pada putaran revisi
     * ini, untuk ditulis ke riwayat saat SPJ dikirim ulang.
     *
     * Yang dihitung: dokumen yang dikonfirmasi pengaju (atau ditambahkan
     * pengaju) SETELAH admin terakhir kali memverifikasi/merevisi SPJ, dan
     * belum diverifikasi admin.
     *
     * Kosong ('') kalau tidak ada.
     */
    protected function ringkasanYangDiperbaiki(Spj $spj): string
    {
        $query = RabDetailDokumenItem::query()
            ->whereHas('rabDetail.rab', function ($q) use ($spj) {
                $q->where('spj_id', $spj->id);
            })
            ->whereNotNull('dikonfirmasi_pengaju_at')
            ->whereNull('diverifikasi_at')
            ->with(['rabDetail', 'masterDokumen']);

        // Batasi ke putaran revisi yang sekarang (sejak admin merevisi).
        if ($spj->diverifikasi_at) {
            $query->where('dikonfirmasi_pengaju_at', '>=', $spj->diverifikasi_at);
        }

        $items = $query->orderBy('rab_detail_id')->get();

        if ($items->isEmpty()) {
            return '';
        }

        $baris = [];

        foreach ($items->groupBy('rab_detail_id') as $itemsPerUraian) {

            $detail = $itemsPerUraian->first()->rabDetail;

            $namaUraian = trim((string) optional($detail)->uraian);
            $namaUraian = $namaUraian !== ''
                ? Str::limit($namaUraian, 80)
                : ('Uraian #' . $itemsPerUraian->first()->rab_detail_id);

            $namaDokumen = $itemsPerUraian
                ->map(function ($item) {
                    return optional($item->masterDokumen)->nama;
                })
                ->filter()
                ->unique()
                ->values();

            if ($namaDokumen->isNotEmpty()) {
                $baris[] = '- ' . $namaUraian . ': '
                    . Str::limit($namaDokumen->implode(', '), 300);
            }
        }

        if (empty($baris)) {
            return '';
        }

        $batas = 1200;
        $cadangan = 60;

        $gabung = implode("\n", $baris);

        if (mb_strlen($gabung) <= $batas) {
            return $gabung;
        }

        $hasil = [];
        $panjang = 0;

        foreach ($baris as $satuBaris) {
            $tambah = mb_strlen($satuBaris) + 1;

            if ($panjang + $tambah > $batas - $cadangan) {
                break;
            }

            $hasil[] = $satuBaris;
            $panjang += $tambah;
        }

        $sisa = count($baris) - count($hasil);

        if ($sisa > 0) {
            $hasil[] = '- dan ' . $sisa . ' uraian lainnya.';
        }

        return implode("\n", $hasil);
    }

    protected function masterDokumenAktif()
    {
        return SpjDokumenType::where('aktif', true)
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();
    }

    protected function daftarDokumenUraianUntukForm(): array
    {
        return $this->masterDokumenAktif()
            ->groupBy(function ($dokumen) {
                $kategori = trim((string) ($dokumen->kategori ?? ''));

                return $kategori !== '' ? $kategori : 'LAINNYA';
            })
            ->map(function ($items, $kategori) {
                return [
                    'kategori' => $kategori,
                    'items' => $items->map(function ($dokumen) {
                        return [
                            'key'            => (string) $dokumen->id,
                            'nama'           => $dokumen->nama,
                            'deskripsi'      => $dokumen->deskripsi ?? null,
                            'wajib'          => (bool) $dokumen->wajib,
                            'default_jumlah' => 1,
                        ];
                    })->values()->toArray(),
                ];
            })
            ->values()
            ->toArray();
    }

    /**
     * Tambah jenis dokumen baru ke master langsung dari jendela
     * "Kelengkapan Dokumen" di halaman Ajukan SPJ (dipanggil lewat fetch/AJAX).
     *
     * - Kalau nama dokumen sudah ada (tanpa membedakan huruf besar/kecil) dan
     *   aktif, dokumen yang sudah ada itu dipakai (tidak dibuat dobel).
     * - Kalau sudah ada tetapi dinonaktifkan admin, ditolak dengan pesan jelas.
     * - Dokumen baru masuk kategori "LAINNYA", tidak wajib, aktif, sehingga
     *   langsung muncul di semua baris dan di halaman detail/verifikasi.
     */
    public function storeDokumenMaster(Request $request)
    {
        $this->allowSpjSubmit();

        $validated = $request->validate(
            [
                'nama' => ['required', 'string', 'max:150'],
            ],
            [
                'nama.required' => 'Nama dokumen wajib diisi.',
                'nama.max'      => 'Nama dokumen maksimal 150 karakter.',
            ]
        );

        $nama = trim(preg_replace('/\s+/u', ' ', (string) $validated['nama']) ?? '');

        if ($nama === '') {
            return response()->json([
                'success' => false,
                'message' => 'Nama dokumen wajib diisi.',
            ], 422);
        }

        $dokumen = SpjDokumenType::whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])->first();
        $sudahAda = false;

        if ($dokumen) {
            if (!$dokumen->aktif) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dokumen "' . $dokumen->nama . '" sudah ada tetapi sedang dinonaktifkan admin. Hubungi admin untuk mengaktifkannya.',
                ], 422);
            }

            $sudahAda = true;
        } else {
            try {
                $kolom = [
                    'nama'      => $nama,
                    'kategori'  => 'LAINNYA',
                    'deskripsi' => null,
                    'wajib'     => false,
                    'aktif'     => true,
                ];

                if (Schema::hasColumn('spj_dokumen_types', 'urutan')) {
                    $kolom['urutan'] = ((int) SpjDokumenType::max('urutan')) + 1;
                }

                // Hanya kolom yang benar-benar ada di tabel yang diisi.
                $kolom = array_filter(
                    $kolom,
                    fn ($nilai, $namaKolom) => Schema::hasColumn('spj_dokumen_types', $namaKolom),
                    ARRAY_FILTER_USE_BOTH
                );

                $dokumen = new SpjDokumenType();
                $dokumen->forceFill($kolom);
                $dokumen->save();
            } catch (\Throwable $e) {
                Log::error('Tambah dokumen master dari form SPJ gagal', [
                    'user_id' => Auth::id(),
                    'nama'    => $nama,
                    'error'   => $e->getMessage(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Dokumen gagal ditambahkan. Silakan coba lagi atau hubungi admin.',
                ], 422);
            }
        }

        $kategori = trim((string) ($dokumen->kategori ?? ''));

        return response()->json([
            'success'   => true,
            'sudah_ada' => $sudahAda,
            'item'      => [
                'key'            => (string) $dokumen->id,
                'nama'           => $dokumen->nama,
                'deskripsi'      => $dokumen->deskripsi ?? null,
                'wajib'          => (bool) ($dokumen->wajib ?? false),
                'default_jumlah' => 1,
                'kategori'       => $kategori !== '' ? $kategori : 'LAINNYA',
            ],
        ]);
    }

    /**
     * Uraian belanja per Sub Kegiatan untuk form Ajukan SPJ.
     *
     * Sumbernya MASTER ADMIN, yaitu tabel master_uraian_belanjas (diisi lewat
     * "Import Excel Master" di halaman Kegiatan & Dokumen), untuk tahun +
     * semester berjalan.
     *
     * DIUBAH: dua angka dari Excel ikut dipakai.
     * - akumulasi_sebelumnya: dipakai sebagai dasar Realisasi SPJ Sebelumnya
     *   (diambil yang lebih besar antara Excel dan hitungan SPJ di aplikasi).
     * - jumlah_periode_ini: dikirim sebagai jumlah_periode_ini_excel (nilai
     *   awal untuk Realisasi SPJ Periode Ini, tampil di form lewat Blade).
     * Kalau kolom belum ada di database / belum diimpor ulang, nilainya null
     * dan perilaku kembali seperti semula.
     *
     * Sub Kegiatan yang uraiannya belum diimpor admin tidak punya entri,
     * sehingga tombol "Ambil Data Anggaran" menampilkan "Data belum
     * tersedia".
     *
     * Hasil: [ sub_kegiatan_id => [ {kode_rekening, uraian, anggaran,
     *          akumulasi_spj_sebelumnya, jumlah_periode_ini_excel,
     *          tanggal_input}, ... ] ]
     */
    protected function uraianMasterPerSub(array $subIds): array
    {
        if (empty($subIds) || !Schema::hasTable('master_uraian_belanjas')) {
            return [];
        }

        $paguService = app(PaguSemesterService::class);

        $paguService->pastikanPeriodeBerjalan();

        [$tahun, $semester] = $paguService->periodeBerjalan();

        $master = DB::table('master_uraian_belanjas')
            ->whereIn('sub_kegiatan_id', $subIds)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->orderBy('sub_kegiatan_id')
            ->orderBy('urutan')
            ->get();

        if ($master->isEmpty()) {
            return [];
        }

        $realisasi = $this->realisasiSebelumnyaPerUraian($subIds, (int) $tahun);

        $hasil = [];

        foreach ($master as $m) {

            $subId = (int) $m->sub_kegiatan_id;
            $kode  = trim((string) $m->kode_rekening);

            // Hitungan dari SPJ yang sudah diajukan di aplikasi.
            $dariSpj = (float) ($realisasi[$subId][mb_strtolower($kode)] ?? 0);

            // Nilai dari Excel master (kosong kalau belum diimpor ulang).
            $dariExcel = isset($m->akumulasi_sebelumnya) && $m->akumulasi_sebelumnya !== null
                ? (float) $m->akumulasi_sebelumnya
                : null;

            // Dipakai yang lebih besar: Excel menjadi dasar untuk SPJ lama yang
            // belum ada di aplikasi, dan hitungan SPJ mengambil alih setelah
            // melampauinya.
            $akumulasi = $dariExcel !== null
                ? max($dariExcel, $dariSpj)
                : $dariSpj;

            $hasil[$subId][] = [
                'kode_rekening'            => $kode,
                'uraian'                   => (string) $m->uraian,
                'anggaran'                 => (float) $m->anggaran,
                'akumulasi_spj_sebelumnya' => $akumulasi,
                'jumlah_periode_ini_excel' => isset($m->jumlah_periode_ini) && $m->jumlah_periode_ini !== null
                    ? (float) $m->jumlah_periode_ini
                    : null,
                'tanggal_input'            => $m->updated_at
                    ? \Carbon\Carbon::parse($m->updated_at)->translatedFormat('d M Y, H:i')
                    : '',
            ];
        }

        return $hasil;
    }

    /**
     * Realisasi kumulatif per Sub Kegiatan + kode rekening dari SPJ yang
     * sudah diajukan pada TAHUN BERJALAN (tanggal_pengajuan di tahun itu).
     *
     * Per baris dipakai SPJ TERBARU: akumulasi_spj_sebelumnya +
     * jumlah_spj_periode_ini di SPJ itu, jadi realisasi menyambung dari SPJ
     * ke SPJ. SPJ tahun lalu tidak ikut dihitung.
     *
     * Hasil: [ sub_kegiatan_id => [ kode_rekening_lowercase => float ] ]
     */
    protected function realisasiSebelumnyaPerUraian(array $subIds, int $tahun): array
    {
        $details = RabDetail::query()
            ->join('rabs', 'rabs.id', '=', 'rab_details.rab_id')
            ->join('spjs', 'spjs.id', '=', 'rabs.spj_id')
            ->whereIn('rabs.sub_kegiatan_id', $subIds)
            ->whereYear('spjs.tanggal_pengajuan', $tahun)
            ->whereNotNull('rab_details.kode_rekening')
            ->orderByDesc('rabs.spj_id')
            ->orderByDesc('rab_details.id')
            ->get([
                'rab_details.kode_rekening',
                'rab_details.akumulasi_spj_sebelumnya',
                'rab_details.jumlah_spj_periode_ini',
                'rabs.sub_kegiatan_id as rab_sub_kegiatan_id',
            ]);

        $hasil = [];

        foreach ($details as $d) {

            $subId = (int) $d->rab_sub_kegiatan_id;
            $kode  = mb_strtolower(trim((string) $d->kode_rekening));

            if ($kode === '') {
                continue;
            }

            // Diurutkan dari SPJ terbaru, jadi yang pertama muncul dipakai.
            if (isset($hasil[$subId][$kode])) {
                continue;
            }

            $hasil[$subId][$kode] = (float) $d->akumulasi_spj_sebelumnya
                + (float) $d->jumlah_spj_periode_ini;
        }

        return $hasil;
    }

    public function create()
    {
        $this->allowSpjSubmit();

        $bagianId = (int) Auth::user()->bagian_id;

        $subKegiatans = SubKegiatan::query()
            ->with('kegiatan')
            ->where('bagian_id', $bagianId)
            ->orderBy('kegiatan_id')
            ->orderBy('kode')
            ->get()
            ->filter(fn ($sub) => $sub->kegiatan !== null)
            ->values();

        // Total SPJ yang sudah diajukan HANYA TAHUN BERJALAN. Basisnya sama
        // dengan sub_kegiatans.pagu_anggaran (pagu kumulatif tahun ini), jadi
        // di tahun baru sisa pagu tidak terpotong SPJ tahun lalu.
        $terpakaiMap = app(PaguSemesterService::class)
            ->terpakaiPerSubTahunBerjalan($subKegiatans->pluck('id')->all());

        // Uraian belanja per Sub Kegiatan (dari master admin).
        $uraianMasterMap = $this->uraianMasterPerSub(
            $subKegiatans->pluck('id')->all()
        );

        $masterKegiatan = $subKegiatans
            ->groupBy('kegiatan_id')
            ->map(function ($subsForKegiatan) use ($terpakaiMap, $uraianMasterMap) {
                $kegiatan = $subsForKegiatan->first()->kegiatan;

                return [
                    'id'   => $kegiatan->id,
                    'kode' => $kegiatan->kode_rekening,
                    'nama' => $kegiatan->nama_kegiatan,
                    'sub'  => $subsForKegiatan->map(function ($sub) use ($terpakaiMap, $uraianMasterMap) {
                        $pagu = (float) ($sub->pagu_anggaran ?? 0);
                        $terpakai = (float) ($terpakaiMap[$sub->id] ?? 0);
                        $sisa = $pagu > 0 ? max($pagu - $terpakai, 0) : null;

                        return [
                            'id'            => $sub->id,
                            'kode'          => $sub->kode,
                            'nama'          => $sub->nama,
                            'pagu_anggaran' => $pagu,
                            'sisa_pagu'     => $sisa,
                            'diajukan'      => (bool) $sub->diajukan,
                            'uraian_master' => $uraianMasterMap[$sub->id] ?? [],
                        ];
                    })->values()->toArray(),
                ];
            })
            ->values()
            ->toArray();

        $daftarDokumenUraian = $this->daftarDokumenUraianUntukForm();

        return view('backend.spj.create', compact('masterKegiatan', 'daftarDokumenUraian'));
    }

    /**
     * Ubah teks angka jadi float. Dipakai untuk nilai kolom yang dikirim form
     * saat SPJ disimpan.
     *
     * Aturan pemisah disamakan dengan parseNumber() di JavaScript blade:
     * - titik & koma sekaligus: yang terakhir adalah pemisah desimal;
     * - satu jenis pemisah, muncul lebih dari sekali, atau diikuti tepat 3 digit
     *   (kecuali angka di depannya 0): pemisah ribuan;
     * - selain itu: pemisah desimal.
     * Tanda "-" saja dibaca nol; (1.500) dan -1.500 dibaca negatif.
     */
    protected function parseAngkaIndonesia($value): float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $value = trim((string) $value);

        if ($value === '') {
            return 0;
        }

        $value = preg_replace('/\s+/u', '', $value) ?? $value;
        $value = preg_replace('/rp\.?/i', '', $value) ?? $value;

        if ($value === '' || preg_match('/^-+$/', $value)) {
            return 0;
        }

        $negatif = false;

        if (preg_match('/^\((.*)\)$/', $value, $m)) {
            $negatif = true;
            $value = $m[1];
        }

        if (str_starts_with($value, '-')) {
            $negatif = true;
            $value = ltrim($value, '-');
        }

        $value = preg_replace('/[^0-9.,]/', '', $value) ?? '';

        if ($value === '') {
            return 0;
        }

        $adaTitik = str_contains($value, '.');
        $adaKoma = str_contains($value, ',');

        if ($adaTitik && $adaKoma) {
            if (strrpos($value, ',') > strrpos($value, '.')) {
                $normalized = str_replace('.', '', $value);
                $normalized = str_replace(',', '.', $normalized);
            } else {
                $normalized = str_replace(',', '', $value);
            }
        } elseif ($adaKoma || $adaTitik) {
            $pemisah = $adaKoma ? ',' : '.';
            $parts = explode($pemisah, $value);
            $belakang = end($parts);

            $ribuan = count($parts) > 2
                || (strlen($belakang) === 3 && $parts[0] !== '0');

            $normalized = $ribuan
                ? str_replace($pemisah, '', $value)
                : str_replace($pemisah, '.', $value);
        } else {
            $normalized = $value;
        }

        if (!is_numeric($normalized)) {
            return 0;
        }

        $hasil = (float) $normalized;

        return $negatif ? -$hasil : $hasil;
    }

    public function store(Request $request)
    {
        $this->allowSpjSubmit();

        $bagianId = (int) Auth::user()->bagian_id;

        $request->merge([
            'jenis_spj' => strtoupper((string) $request->input('jenis_spj', Spj::JENIS_GU)),
        ]);

        $request->validate([
            'jenis_spj' => ['required', 'in:GU,LS'],
            'penerima_nama' => ['nullable', 'required_if:jenis_spj,LS', 'string', 'max:150'],
            'penerima_npwp' => ['nullable', 'required_if:jenis_spj,LS', 'string', 'max:30'],
            'penerima_bank' => ['nullable', 'required_if:jenis_spj,LS', 'string', 'max:50'],
            'penerima_rekening' => ['nullable', 'required_if:jenis_spj,LS', 'string', 'max:50'],
            'penerima_atas_nama' => ['nullable', 'string', 'max:150'],

            'bagian' => ['required', 'string', 'max:100'],
            'tanggal_pengajuan' => ['required', 'date'],

            'kegiatans' => ['required', 'array', 'min:1'],
            'kegiatans.*.kegiatan_id' => ['required', 'integer', 'exists:kegiatans,id'],
            'kegiatans.*.kode_kegiatan' => ['nullable', 'string', 'max:100'],
            'kegiatans.*.nama_kegiatan' => ['nullable', 'string', 'max:255'],

            'kegiatans.*.sub_kegiatans' => ['required', 'array', 'min:1'],
            'kegiatans.*.sub_kegiatans.*.sub_kegiatan_id' => [
                'required',
                'integer',
                'exists:sub_kegiatans,id',
            ],
            'kegiatans.*.sub_kegiatans.*.kode' => ['nullable', 'string', 'max:100'],
            'kegiatans.*.sub_kegiatans.*.nama' => ['nullable', 'string', 'max:255'],

            // Dikirim form, tetapi DIABAIKAN: server menghitung sendiri dari
            // total Realisasi SPJ Periode Ini semua baris uraian.
            'kegiatans.*.sub_kegiatans.*.anggaran_diajukan' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'kegiatans.*.sub_kegiatans.*.uraian_belanja' => ['nullable', 'array'],
            'kegiatans.*.sub_kegiatans.*.uraian_belanja.*.kode_rekening' => ['nullable', 'string', 'max:100'],
            'kegiatans.*.sub_kegiatans.*.uraian_belanja.*.uraian' => ['nullable', 'string', 'max:255'],
            'kegiatans.*.sub_kegiatans.*.uraian_belanja.*.anggaran' => ['nullable'],
            'kegiatans.*.sub_kegiatans.*.uraian_belanja.*.akumulasi_spj_sebelumnya' => ['nullable'],
            'kegiatans.*.sub_kegiatans.*.uraian_belanja.*.jumlah_spj_periode_ini' => ['nullable'],
            'kegiatans.*.sub_kegiatans.*.uraian_belanja.*.sisa_anggaran' => ['nullable'],
            'kegiatans.*.sub_kegiatans.*.uraian_belanja.*.dokumen_json' => ['nullable', 'string'],

            'dokumen_checklist' => ['nullable', 'array'],
            'dokumen_checklist.*.master_dokumen_id' => ['nullable', 'integer'],
            'dokumen_checklist.*.nama' => ['nullable', 'string', 'max:255'],
            'dokumen_checklist.*.ada' => ['nullable'],
            'dokumen_checklist.*.catatan' => ['nullable', 'string', 'max:1000'],
            'dokumen_lainnya_ada' => ['nullable'],
            'dokumen_lainnya_keterangan' => ['nullable', 'string', 'max:255'],

            'catatan' => ['nullable', 'string'],
        ], [
            'penerima_nama.required_if' => 'Nama penerima wajib diisi untuk SPJ LS.',
            'penerima_npwp.required_if' => 'NPWP penerima wajib diisi untuk SPJ LS.',
            'penerima_bank.required_if' => 'Bank penerima wajib diisi untuk SPJ LS.',
            'penerima_rekening.required_if' => 'Nomor rekening penerima wajib diisi untuk SPJ LS.',
        ]);

        try {
            $spj = DB::transaction(function () use ($request, $bagianId) {
                $isLs = $request->input('jenis_spj') === Spj::JENIS_LS;

                $spj = Spj::create([
                    'kode_spj' => null,
                    'jenis_spj' => $request->input('jenis_spj'),
                    // Data penerima hanya disimpan untuk SPJ LS.
                    'penerima_nama' => $isLs ? $request->input('penerima_nama') : null,
                    'penerima_npwp' => $isLs ? $request->input('penerima_npwp') : null,
                    'penerima_bank' => $isLs ? $request->input('penerima_bank') : null,
                    'penerima_rekening' => $isLs ? $request->input('penerima_rekening') : null,
                    'penerima_atas_nama' => $isLs ? $request->input('penerima_atas_nama') : null,
                    'sub_kegiatan_id' => null,
                    'user_id' => Auth::id(),
                    'bagian_id' => $bagianId,
                    'bagian' => Auth::user()->bagian ?: trim($request->bagian),
                    'tanggal_pengajuan' => $request->tanggal_pengajuan,
                    'status' => 'menunggu',
                    'catatan_revisi' => null,
                ]);

                $subKegiatanModels = [];
                $masterDokumenList = $this->masterDokumenAktif();

                foreach ($request->input('kegiatans', []) as $kegiatanIndex => $kegiatanData) {
                    $kegiatanId = (int) ($kegiatanData['kegiatan_id'] ?? 0);

                    $kegiatan = Kegiatan::query()
                        ->whereKey($kegiatanId)
                        ->whereHas('subKegiatans', function ($query) use ($bagianId) {
                            $query->where('bagian_id', $bagianId);
                        })
                        ->first();

                    if (!$kegiatan) {
                        abort(422, 'Kegiatan yang dipilih tidak valid atau bukan milik Bagian Anda.');
                    }

                    foreach ($kegiatanData['sub_kegiatans'] ?? [] as $subIndex => $data) {
                        $subKegiatanId = (int) ($data['sub_kegiatan_id'] ?? 0);

                        $sub = SubKegiatan::query()
                            ->whereKey($subKegiatanId)
                            ->where('kegiatan_id', $kegiatan->id)
                            ->where('bagian_id', $bagianId)
                            ->lockForUpdate()
                            ->first();

                        if (!$sub) {
                            abort(422, 'Sub Kegiatan yang dipilih tidak valid atau bukan milik Kegiatan/Bagian Anda.');
                        }

                        // ==========================================================
                        // URAIAN BELANJA DIKUNCI KE MASTER ADMIN (BARU)
                        //
                        // Form hanya boleh mengisi jumlah_spj_periode_ini. Kode
                        // rekening, uraian, anggaran, dan realisasi sebelumnya
                        // SELALU diambil ulang dari master di server, jadi
                        // nilai yang diubah lewat inspect element diabaikan.
                        // Sisa anggaran dan anggaran_diajukan dihitung di server.
                        // ==========================================================

                        $masterUraian = collect(
                            $this->uraianMasterPerSub([$sub->id])[$sub->id] ?? []
                        )->keyBy(fn ($u) => mb_strtolower($u['kode_rekening']));

                        if ($masterUraian->isEmpty()) {
                            abort(422, sprintf(
                                'Uraian belanja untuk Sub Kegiatan "%s" (%s) belum diisi oleh admin, sehingga belum bisa diajukan. Hubungi admin untuk mengimpor Master Anggaran terlebih dahulu.',
                                $sub->nama,
                                $sub->kode
                            ));
                        }

                        $uraianInput = $data['uraian_belanja'] ?? [];
                        $uraianInput = is_array($uraianInput) ? $uraianInput : [];

                        $rincianValid = [];
                        $kodeTerpakai = [];
                        $totalPeriodeIni = 0.0;

                        foreach ($uraianInput as $baris) {

                            $kodeBaris = mb_strtolower(trim((string) ($baris['kode_rekening'] ?? '')));

                            if ($kodeBaris === '') {
                                continue;
                            }

                            $m = $masterUraian->get($kodeBaris);

                            if (!$m) {
                                abort(422, sprintf(
                                    'Kode rekening "%s" tidak ada di master Sub Kegiatan "%s". Muat ulang halaman lalu klik "Ambil Data Anggaran" lagi.',
                                    trim((string) ($baris['kode_rekening'] ?? '')),
                                    $sub->nama
                                ));
                            }

                            if (isset($kodeTerpakai[$kodeBaris])) {
                                abort(422, sprintf(
                                    'Kode rekening "%s" muncul lebih dari sekali pada Sub Kegiatan "%s".',
                                    $m['kode_rekening'],
                                    $sub->nama
                                ));
                            }

                            $kodeTerpakai[$kodeBaris] = true;

                            $periodeIni = $this->parseAngkaIndonesia($baris['jumlah_spj_periode_ini'] ?? 0);

                            if ($periodeIni < 0) {
                                abort(422, sprintf(
                                    'Realisasi SPJ Periode Ini untuk "%s" tidak boleh negatif.',
                                    $m['uraian']
                                ));
                            }

                            $rincianValid[] = [
                                'kode_rekening' => $m['kode_rekening'],
                                'uraian' => $m['uraian'],
                                'anggaran' => $m['anggaran'],
                                'akumulasi' => $m['akumulasi_spj_sebelumnya'],
                                'periode_ini' => $periodeIni,
                                'sisa' => $m['anggaran'] - $m['akumulasi_spj_sebelumnya'] - $periodeIni,
                                'dokumen_json' => $baris['dokumen_json'] ?? '{}',
                            ];

                            $totalPeriodeIni += $periodeIni;
                        }

                        if (empty($rincianValid) || $totalPeriodeIni <= 0) {
                            abort(422, sprintf(
                                'Isi Realisasi SPJ Periode Ini minimal pada satu baris untuk Sub Kegiatan "%s" (%s).',
                                $sub->nama,
                                $sub->kode
                            ));
                        }

                        // Pagu Diajukan = total Realisasi Periode Ini semua baris.
                        $anggaranDiajukan = round($totalPeriodeIni, 2);

                        // ==========================================================
                        // VALIDASI PAGU ANGGARAN SEBELUM SPJ DIBUAT
                        //
                        // Sisa anggaran Sub Kegiatan = pagu_anggaran - total
                        // anggaran_diajukan dari SPJ lain untuk Sub Kegiatan yang
                        // sama. Kalau yang diajukan melebihi sisa, seluruh
                        // pengajuan ditolak (rollback) dan pengaju diberi pesan
                        // (pop-up SweetAlert lewat session('error')).
                        // ==========================================================

                        $paguSub = (float) ($sub->pagu_anggaran ?? 0);

                        // Pagu belum diisi admin (0 / kosong): Sub Kegiatan
                        // ini BELUM BOLEH diajukan.
                        if ($paguSub <= 0) {
                            abort(422, sprintf(
                                'Pagu anggaran Sub Kegiatan "%s" (%s) belum diisi oleh admin, sehingga belum bisa diajukan. Hubungi admin untuk mengisi pagu terlebih dahulu.',
                                $sub->nama,
                                $sub->kode
                            ));
                        }

                        // Hanya SPJ tahun berjalan (lihat PaguSemesterService).
                        $terpakaiSub = app(PaguSemesterService::class)
                            ->terpakaiTotal($sub->id);

                        $sisaPaguSub = max($paguSub - $terpakaiSub, 0);

                        if ($anggaranDiajukan > $sisaPaguSub) {
                            abort(422, sprintf(
                                'Pagu anggaran tidak mencukupi untuk Sub Kegiatan "%s" (%s). Sisa pagu saat ini Rp %s, sedangkan yang diajukan Rp %s. Silakan kurangi jumlah yang diajukan.',
                                $sub->nama,
                                $sub->kode,
                                number_format($sisaPaguSub, 0, ',', '.'),
                                number_format($anggaranDiajukan, 0, ',', '.')
                            ));
                        }

                        $pivot = SpjSubKegiatan::firstOrCreate([
                            'spj_id' => $spj->id,
                            'sub_kegiatan_id' => $sub->id,
                        ]);

                        $pivot->anggaran_diajukan = $anggaranDiajukan;
                        $pivot->save();

                        $sub->update(['diajukan' => true]);

                        $subKegiatanModels[] = [
                            'sub' => $sub,
                            'pivot' => $pivot,
                        ];

                        $rab = Rab::create([
                            'spj_id' => $spj->id,
                            'sub_kegiatan_id' => $sub->id,
                            'nomor_rab' => null,
                            'status' => 'draft',
                            'tanggal_pengajuan' => null,
                            'tanggal_persetujuan' => null,
                            'total' => 0,
                        ]);

                        $totalRabItem = 0;

                        foreach ($rincianValid as $baris) {

                            $rabDetail = new RabDetail();
                            $rabDetail->rab_id = $rab->id;
                            $rabDetail->kode_rekening = trim((string) $baris['kode_rekening']) ?: null;
                            $rabDetail->uraian = $baris['uraian'];
                            $rabDetail->anggaran = $baris['anggaran'];
                            $rabDetail->akumulasi_spj_sebelumnya = $baris['akumulasi'];
                            $rabDetail->jumlah_spj_periode_ini = $baris['periode_ini'];
                            $rabDetail->sisa_anggaran = $baris['sisa'];
                            $rabDetail->save();

                            $totalRabItem += $baris['anggaran'];

                            // ==========================================================
                            // KELENGKAPAN DOKUMEN PER BARIS URAIAN BELANJA
                            //
                            // dokumen_json bentuknya:
                            // { "<master_dokumen_id>": { "ada": bool, "jumlah": int, "catatan": string } }
                            // Satu baris RabDetailDokumenItem disimpan untuk SETIAP
                            // dokumen master aktif (bukan hanya yang dicentang).
                            // ==========================================================

                            $dokumenJsonRaw = $baris['dokumen_json'] ?? '{}';

                            $dokumenState = json_decode(
                                is_string($dokumenJsonRaw) ? $dokumenJsonRaw : '{}',
                                true
                            );

                            $dokumenState = is_array($dokumenState) ? $dokumenState : [];

                            foreach ($masterDokumenList as $masterDokumen) {

                                $itemState = $dokumenState[(string) $masterDokumen->id] ?? [];

                                $adaBaris = !empty($itemState['ada']);

                                RabDetailDokumenItem::create([
                                    'rab_detail_id' => $rabDetail->id,
                                    'master_dokumen_id' => $masterDokumen->id,
                                    'ada' => $adaBaris,
                                    'jumlah' => $adaBaris
                                        ? max(0, (int) ($itemState['jumlah'] ?? 1))
                                        : 0,
                                    'catatan' => isset($itemState['catatan'])
                                        ? (trim((string) $itemState['catatan']) ?: null)
                                        : null,
                                ]);
                            }
                        }

                        $rab->update(['total' => $totalRabItem]);
                    }
                }

                if (empty($subKegiatanModels)) {
                    abort(422, 'Minimal satu Sub Kegiatan harus dipilih.');
                }

                $spj->update([
                    'sub_kegiatan_id' => $subKegiatanModels[0]['sub']->id,
                ]);

                $dokumenChecklistGlobal = $request->input('dokumen_checklist', []);
                $dokumenLainnyaAda = !empty($request->input('dokumen_lainnya_ada'));
                $dokumenLainnyaKeterangan = trim($request->input('dokumen_lainnya_keterangan', ''));

                foreach ($subKegiatanModels as $item) {
                    $sub = $item['sub'];

                    $spjDokumen = SpjDokumen::updateOrCreate(
                        [
                            'spj_id' => $spj->id,
                            'sub_kegiatan_id' => $sub->id,
                        ],
                        [
                            'status' => 'belum_diperiksa',
                            'alasan' => null,
                            'diverifikasi_at' => null,
                            'diverifikasi_oleh' => null,
                        ]
                    );

                    SpjDokumenItem::where('spj_dokumen_id', $spjDokumen->id)->delete();

                    foreach ($masterDokumenList as $masterDokumen) {
                        $checklistItem = $dokumenChecklistGlobal[$masterDokumen->id] ?? [];

                        SpjDokumenItem::create([
                            'spj_dokumen_id' => $spjDokumen->id,
                            'master_dokumen_id' => $masterDokumen->id,
                            'nama_dokumen' => $masterDokumen->nama,
                            'ada' => !empty($checklistItem['ada']),
                            'catatan' => trim($checklistItem['catatan'] ?? '') ?: null,
                        ]);
                    }

                    if ($dokumenLainnyaAda || $dokumenLainnyaKeterangan !== '') {
                        SpjDokumenItem::create([
                            'spj_dokumen_id' => $spjDokumen->id,
                            'master_dokumen_id' => null,
                            'nama_dokumen' => $dokumenLainnyaKeterangan !== ''
                                ? $dokumenLainnyaKeterangan
                                : 'Dokumen lain di luar daftar',
                            'ada' => $dokumenLainnyaAda,
                            'catatan' => null,
                        ]);
                    }
                }

                SpjRiwayat::create([
                    'spj_id' => $spj->id,
                    'user_id' => Auth::id(),
                    'status_sebelum' => null,
                    'status_sesudah' => 'menunggu',
                    'catatan' => $request->catatan ?: 'SPJ diajukan.',
                ]);

                $admins = User::whereIn('role', ['admin', 'super_admin'])->get();
                $pengajuBagian = optional($spj->user)->bagian ?: '-';

                foreach ($admins as $admin) {
                    Notification::create([
                        'recipient_id' => $admin->id,
                        'type' => 'spj_submitted',
                        'title' => 'Pengajuan SPJ Baru',
                        'message' => 'SPJ baru dari bagian ' . $pengajuBagian .
                            ' (ID #' . $spj->id . ') menunggu verifikasi. Kode SPJ belum diisi, mohon input kode SPJ resmi.',
                        'data' => json_encode(['spj_id' => $spj->id]),
                        'read_at' => null,
                    ]);
                }

                return $spj;
            });

            // Notifikasi push (Web Push) ke semua admin & super_admin:
            // penerimanya sama dengan notifikasi lonceng di atas.
            SpjPush::keAdmin(
                'Pengajuan SPJ Baru',
                'SPJ baru dari bagian ' . (optional($spj->user)->bagian ?: '-')
                    . ' (ID #' . $spj->id . ') menunggu verifikasi.',
                route('admin.spj.index')
            );

            return redirect()
                ->route('spj.show', $spj)
                ->with('success', 'SPJ berhasil diajukan. Kegiatan/Sub Kegiatan sekarang masuk ke Data Anggaran.');

        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage() ?: 'Gagal menyimpan SPJ.');

        } catch (\Throwable $e) {
            return back()
                ->withInput()
                ->with('error', 'Gagal menyimpan SPJ: ' . $e->getMessage());
        }
    }

    public function updateKodeSpj(Request $request, Spj $spj)
    {
        abort_unless(
            Auth::check() &&
            in_array(Auth::user()->role, ['admin', 'super_admin']),
            403
        );

        $validated = $request->validate(
            [
                'kode_spj' => [
                    'required',
                    'string',
                    'max:50',
                    'unique:spjs,kode_spj,' . $spj->id,
                ],
            ],
            [
                'kode_spj.required' => 'Kode SPJ wajib diisi.',
                'kode_spj.unique' => 'Kode SPJ tersebut sudah digunakan oleh SPJ lain.',
            ]
        );

        $kodeBaru = trim($validated['kode_spj']);
        $kodeLama = $spj->kode_spj;

        if ($kodeBaru === $kodeLama) {
            return back()->with('success', 'Kode SPJ tidak berubah.');
        }

        $statusSebelum = $spj->status;

        DB::transaction(function () use ($spj, $kodeBaru, $kodeLama, $statusSebelum) {
            $spj->update([
                'kode_spj' => $kodeBaru,
            ]);

            SpjRiwayat::create([
                'spj_id' => $spj->id,
                'user_id' => Auth::id(),
                'status_sebelum' => $statusSebelum,
                'status_sesudah' => $statusSebelum,
                'catatan' => $kodeLama
                    ? ('Kode SPJ diubah oleh admin dari "' . $kodeLama . '" menjadi "' . $kodeBaru . '".')
                    : ('Kode SPJ diisi oleh admin: "' . $kodeBaru . '".'),
            ]);
        });

        return back()->with(
            'success',
            'Kode SPJ berhasil diperbarui menjadi "' . $kodeBaru . '".'
        );
    }

    public function realisasiCreate(Spj $spj)
    {
        $this->allowSpjInput();

        abort_unless(
            (int) $spj->user_id === (int) Auth::id(),
            403
        );

        abort_unless(
            $spj->status === 'disetujui',
            422,
            'SPJ belum berstatus disetujui, realisasi belum bisa diisi.'
        );

        $spj->load([
            'subKegiatans.kegiatan',
            'realisasis'
        ]);

        return view(
            'backend.spj.realisasi',
            compact('spj')
        );
    }

    public function realisasiStore(
        Request $request,
        Spj $spj
    ) {

        $this->allowSpjInput();

        abort_unless(
            (int) $spj->user_id === (int) Auth::id(),
            403
        );

        abort_unless(
            $spj->status === 'disetujui',
            422,
            'SPJ belum berstatus disetujui, realisasi belum bisa diisi.'
        );

        $request->validate([
            'realisasis' => [
                'required',
                'array',
                'min:1'
            ],
            'realisasis.*.sub_kegiatan_id' => [
                'required',
                'integer'
            ],
            'realisasis.*.uraian' => [
                'required',
                'string',
                'max:255'
            ],
            'realisasis.*.anggaran_diajukan' => [
                'nullable',
                'numeric',
                'min:0'
            ],
            'realisasis.*.jumlah' => [
                'required',
                'numeric',
                'min:0'
            ],
        ]);

        DB::transaction(
            function () use ($request, $spj) {

                $pivotBySub =
                    $spj->spjSubKegiatans()
                        ->get()
                        ->keyBy('sub_kegiatan_id');

                $jumlahRealisasi = 0;

                foreach (
                    $request->input(
                        'realisasis',
                        []
                    ) as $realisasi
                ) {

                    $uraian =
                        trim(
                            $realisasi['uraian'] ?? ''
                        );

                    if ($uraian === '') {
                        continue;
                    }

                    $subKegiatanId =
                        (int) (
                            $realisasi[
                                'sub_kegiatan_id'
                            ] ?? 0
                        );

                    $pivot =
                        $pivotBySub->get(
                            $subKegiatanId
                        );

                    if (!$pivot) {
                        continue;
                    }

                    $jumlah =
                        (float) (
                            $realisasi['jumlah']
                            ?? 0
                        );

                    $anggaranDiajukanInput =
                        (float) (
                            $realisasi[
                                'anggaran_diajukan'
                            ] ?? 0
                        );

                    $anggaranDiajukan =
                        $anggaranDiajukanInput > 0
                            ? $anggaranDiajukanInput
                            : (
                                (float) (
                                    $pivot->anggaran_diajukan
                                    ?? 0
                                ) ?: $jumlah
                            );

                    SpjRealisasi::create([
                        'spj_id' => $spj->id,
                        'spj_sub_kegiatan_id' =>
                            $pivot->id,
                        'uraian' => $uraian,
                        'volume' => 1,
                        'satuan' => '-',
                        'harga_satuan' => $jumlah,
                        'jumlah' => $jumlah,
                        'anggaran_diajukan' =>
                            $anggaranDiajukan,
                    ]);

                    $jumlahRealisasi++;
                }

                if ($jumlahRealisasi === 0) {
                    abort(
                        422,
                        'Minimal satu realisasi harus diisi.'
                    );
                }

                SpjRiwayat::create([
                    'spj_id' => $spj->id,
                    'user_id' => Auth::id(),
                    'status_sebelum' => $spj->status,
                    'status_sesudah' => $spj->status,
                    'catatan' =>
                        'Realisasi anggaran diisi oleh pengaju.',
                ]);
            }
        );

        return redirect()
            ->route('spj.show', $spj)
            ->with(
                'success',
                'Realisasi berhasil disimpan.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER BAGIAN ADMIN (BARU)
    |--------------------------------------------------------------------------
    |
    | Admin / super admin bebas memilih Bagian mana yang sedang ia pegang
    | lewat tombol Filter di halaman SPJ, supaya dua admin bisa membagi
    | pekerjaan pengecekan. Ini HANYA filter tampilan, bukan pembatasan
    | akses: admin tetap bisa melihat Bagian mana pun.
    |
    | Cara kerja:
    |  - Form filter selalu mengirim "filter_bagian=1". Kalau ada, isi
    |    "bagian[]" (boleh kosong = semua Bagian) dipakai DAN disimpan ke
    |    users.spj_bagian_filter, jadi diingat untuk kunjungan berikutnya.
    |  - Kalau tidak ada (buka halaman biasa, pindah halaman paginasi),
    |    pilihan tersimpan yang dipakai.
    |  - Kalau kolom users.spj_bagian_filter belum dibuat (migration belum
    |    dijalankan), filter tetap jalan untuk permintaan itu saja, tidak
    |    error, hanya tidak diingat.
    |
    */

    protected function kolomFilterBagianAda(): bool
    {
        static $ada = null;

        if ($ada === null) {
            $ada = Schema::hasColumn('users', 'spj_bagian_filter');
        }

        return $ada;
    }

    protected function bagianFilterSpj(Request $request): array
    {
        $user = Auth::user();

        $kolomAda = $this->kolomFilterBagianAda();

        if ($request->has('filter_bagian')) {

            $diminta = collect((array) $request->input('bagian', []))
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values();

            // Hanya Bagian yang benar-benar ada.
            $ids = $diminta->isEmpty()
                ? []
                : Bagian::whereIn('id', $diminta->all())
                    ->orderBy('id')
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->values()
                    ->all();

            if ($kolomAda) {
                $user->forceFill([
                    'spj_bagian_filter' => empty($ids) ? null : $ids,
                ])->save();
            }

            return $ids;
        }

        if (!$kolomAda) {
            return [];
        }

        $tersimpan = collect((array) ($user->spj_bagian_filter ?? []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->values();

        if ($tersimpan->isEmpty()) {
            return [];
        }

        return Bagian::whereIn('id', $tersimpan->all())
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function index(Request $request)
    {
        $this->allowSpjInput();

        // FILTER BAGIAN (khusus admin / super admin). Kosong = semua Bagian.
        $isAdminHalaman = in_array(
            Auth::user()->role,
            ['admin', 'super_admin'],
            true
        );

        $bagianAktif = $isAdminHalaman
            ? $this->bagianFilterSpj($request)
            : [];

        $query = Spj::with([
            'subKegiatan.kegiatan',
            'subKegiatans.kegiatan',
            'user',
        ])->withExists([
            // Flag "pernah_revisi" per SPJ (subquery EXISTS, bukan N+1), dipakai
            // di index.blade.php untuk membedakan SPJ yang dikirim ulang setelah
            // revisi dari SPJ yang baru pertama kali diajukan.
            'riwayats as pernah_revisi' => function ($q) {
                $q->where('status_sesudah', 'revisi');
            },
        ]);

        if (Auth::user()->role === 'user') {
            $query->where(
                'bagian_id',
                Auth::user()->bagian_id
            );
        }

        if (!empty($bagianAktif)) {
            $query->whereIn('bagian_id', $bagianAktif);
        }

        if ($request->filled('search')) {

            $search = trim(
                $request->search
            );

            $query->where(
                function ($q) use ($search) {

                    $q->where(
                        'kode_spj',
                        'like',
                        "%{$search}%"
                    )

                    ->orWhereHas(
                        'subKegiatan',
                        function ($sq) use ($search) {

                            $sq->where(
                                'kode',
                                'like',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'nama',
                                'like',
                                "%{$search}%"
                            );
                        }
                    )

                    ->orWhereHas(
                        'subKegiatans.kegiatan',
                        function ($kq) use ($search) {

                            $kq->where(
                                'kode_rekening',
                                'like',
                                "%{$search}%"
                            )

                            ->orWhere(
                                'nama_kegiatan',
                                'like',
                                "%{$search}%"
                            );
                        }
                    );
                }
            );
        }

        // FILTER STATUS (klik kartu statistik di halaman index).
        // Nilai yang diterima = status internal di database:
        // menunggu | revisi | disetujui (tampil "Menunggu SPJ") |
        // cair (tampil "Tahap SPMGU"). Nilai lain diabaikan.
        // $statusCounts di bawah dihitung dari $baseQuery (bukan $query),
        // jadi angka di kartu tetap utuh walaupun tabel sedang difilter
        // status. Filter BAGIAN ikut diterapkan ke $baseQuery, supaya angka
        // kartu sama dengan Bagian yang sedang dipegang admin.
        $statusFilter = $request->query('status');

        if (in_array($statusFilter, ['menunggu', 'revisi', 'disetujui', 'cair'], true)) {
            $query->where('status', $statusFilter);
        }

        $spjs =
            $query
                ->latest()
                ->paginate(6)
                ->withQueryString();

        $baseQuery = Spj::query();

        if (Auth::user()->role === 'user') {
            $baseQuery->where(
                'bagian_id',
                Auth::user()->bagian_id
            );
        }

        if (!empty($bagianAktif)) {
            $baseQuery->whereIn('bagian_id', $bagianAktif);
        }

        $statusCounts = [
            'menunggu' =>
                (clone $baseQuery)
                    ->where('status', 'menunggu')
                    ->count(),

            'revisi' =>
                (clone $baseQuery)
                    ->where('status', 'revisi')
                    ->count(),

            'disetujui' =>
                (clone $baseQuery)
                    ->where('status', 'disetujui')
                    ->count(),

            'cair' =>
                (clone $baseQuery)
                    ->where('status', 'cair')
                    ->count(),

            'total' =>
                (clone $baseQuery)->count(),
        ];

        // Daftar pilihan Bagian untuk panel Filter (hanya admin).
        $bagianOptions = $isAdminHalaman
            ? Bagian::orderBy('nama')->get(['id', 'nama'])
            : collect();

        // Jumlah SPJ per Bagian (semua status) untuk badge di panel Filter.
        $bagianCounts = $isAdminHalaman
            ? Spj::query()
                ->selectRaw('bagian_id, COUNT(*) as jumlah')
                ->groupBy('bagian_id')
                ->pluck('jumlah', 'bagian_id')
            : collect();

        return view(
            'backend.spj.index',
            compact(
                'spjs',
                'statusCounts',
                'bagianOptions',
                'bagianAktif',
                'bagianCounts'
            )
        );
    }

    public function show(Spj $spj)
    {
        $this->allowSpjInput();

        if (
            Auth::user()->role === 'user' &&
            (int) $spj->bagian_id !==
            (int) Auth::user()->bagian_id
        ) {
            abort(403);
        }

        $spj->load([
            'user',
            'subKegiatan.kegiatan',
            'subKegiatans.kegiatan',
            'spjSubKegiatans.subKegiatan.kegiatan',
            'spjSubKegiatans.realisasis',
            'realisasis.spjSubKegiatan.subKegiatan',
            'dokumens',
            'riwayats.user',
            'diverifikasiOleh',
            'disetujuiOleh',
        ]);

        foreach ($spj->subKegiatans as $sub) {

            SpjDokumen::firstOrCreate(
                [
                    'spj_id' => $spj->id,
                    'sub_kegiatan_id' => $sub->id,
                ],
                [
                    'status' => 'belum_diperiksa',
                ]
            );
        }

        $documentMap =
            SpjDokumen::where(
                'spj_id',
                $spj->id
            )
            ->whereNotNull(
                'sub_kegiatan_id'
            )
            ->with('items')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get()
            ->unique('sub_kegiatan_id')
            ->keyBy('sub_kegiatan_id');

        $dokumenChecklistItems = $documentMap
            ->flatMap(function ($dokumen) {
                return $dokumen->items ?? collect();
            });

        $checklistItemsByType = $dokumenChecklistItems
            ->filter(function ($item) {
                return !is_null($item->master_dokumen_id);
            })
            ->sortByDesc(function ($item) {
                return $item->updated_at
                    ? $item->updated_at->timestamp
                    : 0;
            })
            ->keyBy('master_dokumen_id');

        $dokumenByType = $dokumenChecklistItems
            ->filter(function ($item) {
                return !is_null($item->master_dokumen_id) && $item->dokumen;
            })
            ->sortByDesc(function ($item) {
                return $item->updated_at
                    ? $item->updated_at->timestamp
                    : 0;
            })
            ->mapWithKeys(function ($item) {
                return [$item->master_dokumen_id => $item->dokumen];
            });

        $dokumenLainnyaItem = $dokumenChecklistItems
            ->filter(function ($item) {
                return is_null($item->master_dokumen_id)
                    && (bool) $item->ada;
            })
            ->sortByDesc(function ($item) {
                return $item->updated_at
                    ? $item->updated_at->timestamp
                    : 0;
            })
            ->first();

        $documentTypes =
            SpjDokumenType::where(
                'aktif',
                true
            )
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        $rabsBySubKegiatan =
            Rab::where('spj_id', $spj->id)
                ->with(['details' => function ($query) {
                    $query->orderBy('id')
                        ->with(['dokumenItems' => function ($q) {
                            $q->with('masterDokumen')->orderBy('master_dokumen_id');
                        }]);
                }])
                ->orderBy('id')
                ->get()
                ->groupBy('sub_kegiatan_id');

        $subKegiatans =
            $spj->subKegiatans;

        $totalDiajukan =
            $spj->spjSubKegiatans
                ->sum('anggaran_diajukan');

        $totalPagu =
            $totalDiajukan;

        $totalRab =
            Rab::where(
                'spj_id',
                $spj->id
            )->sum('total');

        $totalRealisasi =
            $spj->realisasis
                ->sum('jumlah');

        $sisaAnggaran =
            max(
                0,
                $totalPagu - $totalRealisasi
            );

        return view(
            'backend.spj.show',
            compact(
                'spj',
                'documentTypes',
                'documentMap',
                'dokumenByType',
                'checklistItemsByType',
                'dokumenLainnyaItem',
                'rabsBySubKegiatan',
                'subKegiatans',
                'totalPagu',
                'totalRab',
                'totalDiajukan',
                'totalRealisasi',
                'sisaAnggaran'
            )
        );
    }

    public function submitDokumenChecklist(Request $request, Spj $spj)
    {
        $this->allowSpjSubmit();

        abort_unless(
            (int) $spj->bagian_id === (int) Auth::user()->bagian_id,
            403
        );

        abort_unless(
            in_array($spj->status, ['menunggu', 'revisi']),
            422,
            'Kelengkapan dokumen hanya bisa diubah saat SPJ berstatus Menunggu atau Revisi.'
        );

        $request->validate([
            'dokumen_checklist' => ['nullable', 'array'],
            'dokumen_checklist.*.master_dokumen_id' => ['nullable', 'integer'],
            'dokumen_checklist.*.nama' => ['nullable', 'string', 'max:255'],
            'dokumen_checklist.*.ada' => ['nullable'],
            'dokumen_checklist.*.catatan' => ['nullable', 'string', 'max:1000'],
            'dokumen_lainnya_ada' => ['nullable'],
            'dokumen_lainnya_keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $dokumenChecklistGlobal = $request->input('dokumen_checklist', []);
        $dokumenLainnyaAda = !empty($request->input('dokumen_lainnya_ada'));
        $dokumenLainnyaKeterangan = trim($request->input('dokumen_lainnya_keterangan', ''));

        $masterDokumenList = $this->masterDokumenAktif();

        try {

            DB::transaction(function () use (
                $spj,
                $dokumenChecklistGlobal,
                $dokumenLainnyaAda,
                $dokumenLainnyaKeterangan,
                $masterDokumenList
            ) {

                $spjDokumens = SpjDokumen::where('spj_id', $spj->id)
                    ->whereNotNull('sub_kegiatan_id')
                    ->with('items')
                    ->get();

                foreach ($spjDokumens as $spjDokumen) {

                    foreach ($masterDokumenList as $masterDokumen) {

                        $checklistItem =
                            $dokumenChecklistGlobal[$masterDokumen->id] ?? [];

                        $adaBaru = !empty($checklistItem['ada']);
                        $catatanBaru = trim($checklistItem['catatan'] ?? '') ?: null;

                        $itemLama =
                            $spjDokumen->items
                                ->firstWhere('master_dokumen_id', $masterDokumen->id);

                        $dataUpdate = [
                            'nama_dokumen' => $masterDokumen->nama,
                            'ada' => $adaBaru,
                            'catatan' => $catatanBaru,
                        ];

                        $nilaiBerubah =
                            $itemLama &&
                            (
                                (bool) $itemLama->ada !== $adaBaru
                                ||
                                $itemLama->catatan !== $catatanBaru
                            );

                        if ($itemLama && $itemLama->diverifikasi_at && $nilaiBerubah) {
                            $dataUpdate['dokumen_diupdate_at'] = now();
                        }

                        SpjDokumenItem::updateOrCreate(
                            [
                                'spj_dokumen_id' => $spjDokumen->id,
                                'master_dokumen_id' => $masterDokumen->id,
                            ],
                            $dataUpdate
                        );
                    }

                    $itemLainnya = $spjDokumen->items
                        ->whereNull('master_dokumen_id')
                        ->first();

                    if ($dokumenLainnyaAda || $dokumenLainnyaKeterangan !== '') {

                        $namaLainnya = $dokumenLainnyaKeterangan !== ''
                            ? $dokumenLainnyaKeterangan
                            : 'Dokumen lain di luar daftar';

                        if ($itemLainnya) {

                            $nilaiBerubahLainnya =
                                (bool) $itemLainnya->ada !== $dokumenLainnyaAda
                                ||
                                $itemLainnya->nama_dokumen !== $namaLainnya;

                            $dataUpdateLainnya = [
                                'nama_dokumen' => $namaLainnya,
                                'ada' => $dokumenLainnyaAda,
                            ];

                            if ($itemLainnya->diverifikasi_at && $nilaiBerubahLainnya) {
                                $dataUpdateLainnya['dokumen_diupdate_at'] = now();
                            }

                            $itemLainnya->update($dataUpdateLainnya);

                        } else {

                            SpjDokumenItem::create([
                                'spj_dokumen_id' => $spjDokumen->id,
                                'master_dokumen_id' => null,
                                'nama_dokumen' => $namaLainnya,
                                'ada' => $dokumenLainnyaAda,
                                'catatan' => null,
                            ]);
                        }

                    } elseif ($itemLainnya) {

                        $itemLainnya->delete();
                    }
                }
            });

            return redirect()
                ->route('spj.show', $spj)
                ->with('success', 'Kelengkapan dokumen berhasil diperbarui.');

        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {

            return back()->with(
                'error',
                $e->getMessage() ?: 'Gagal memperbarui kelengkapan dokumen.'
            );

        } catch (\Throwable $e) {

            return back()->with(
                'error',
                'Gagal memperbarui kelengkapan dokumen: ' . $e->getMessage()
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | KONFIRMASI PERBAIKAN DOKUMEN OLEH PENGAJU
    |--------------------------------------------------------------------------
    |
    | Route: POST /spj/{spj}/dokumen-item/konfirmasi-perbaikan
    | Name : spj.dokumenItem.konfirmasiPerbaikan
    |
    | DIUBAH: memakai forceFill()->save() (tidak bergantung pada $fillable)
    | dan tanggal dikembalikan tanpa jam (d-m-Y).
    |
    */

    public function konfirmasiPerbaikanDokumen(Request $request, Spj $spj)
    {
        $this->allowSpjSubmit();

        abort_unless(
            (int) $spj->bagian_id === (int) Auth::user()->bagian_id,
            403
        );

        abort_unless(
            $spj->status === 'revisi',
            422,
            'SPJ tidak sedang dalam status revisi.'
        );

        $validated = $request->validate([
            'dokumen_item_id' => ['required', 'integer'],
            'konfirmasi'      => ['required', 'boolean'],
        ]);

        $item = RabDetailDokumenItem::whereKey($validated['dokumen_item_id'])
            ->whereHas('rabDetail.rab', function ($query) use ($spj) {
                $query->where('spj_id', $spj->id);
            })
            ->first();

        abort_unless(
            $item,
            404,
            'Item dokumen tidak ditemukan pada SPJ ini.'
        );

        // Item yang sudah diverifikasi admin dianggap final.
        abort_if(
            $item->diverifikasi,
            422,
            'Dokumen ini sudah diverifikasi admin dan tidak bisa diubah.'
        );

        $konfirmasi = (bool) $validated['konfirmasi'];

        $item->forceFill([
            'dikonfirmasi_pengaju_at' => $konfirmasi ? now() : null,
        ])->save();

        return response()->json([
            'success' => true,
            'dikonfirmasi_pengaju_at' => optional($item->dikonfirmasi_pengaju_at)->format('d-m-Y'),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | TAMBAH DOKUMEN PER URAIAN OLEH PENGAJU (SAAT REVISI)
    |--------------------------------------------------------------------------
    |
    | Route: POST /spj/{spj}/dokumen-item/tambah
    | Name : spj.dokumenItem.tambah
    |
    | DIUBAH: tanggal dikembalikan tanpa jam (d-m-Y).
    |
    */

    public function tambahDokumenItem(Request $request, Spj $spj)
    {
        $this->allowSpjSubmit();

        abort_unless(
            (int) $spj->bagian_id === (int) Auth::user()->bagian_id,
            403
        );

        abort_unless(
            $spj->status === 'revisi',
            422,
            'SPJ tidak sedang dalam status revisi.'
        );

        $validated = $request->validate([
            'rab_detail_id'     => ['required', 'integer'],
            'master_dokumen_id' => ['required', 'integer'],
            'jumlah'            => ['nullable', 'integer', 'min:1', 'max:999'],
            'catatan'           => ['nullable', 'string', 'max:500'],
        ]);

        // Baris uraian harus milik SPJ ini.
        $rabDetail = RabDetail::whereKey($validated['rab_detail_id'])
            ->whereHas('rab', function ($query) use ($spj) {
                $query->where('spj_id', $spj->id);
            })
            ->first();

        abort_unless(
            $rabDetail,
            404,
            'Baris uraian belanja tidak ditemukan pada SPJ ini.'
        );

        $master = SpjDokumenType::where('aktif', true)
            ->find($validated['master_dokumen_id']);

        abort_unless(
            $master,
            422,
            'Jenis dokumen tidak valid atau sudah tidak aktif.'
        );

        $item = RabDetailDokumenItem::firstOrNew([
            'rab_detail_id'     => $rabDetail->id,
            'master_dokumen_id' => $master->id,
        ]);

        // Item yang sudah diverifikasi admin dianggap final.
        abort_if(
            $item->exists && $item->diverifikasi_at,
            422,
            'Dokumen ini sudah diverifikasi admin dan tidak bisa diubah.'
        );

        $item->ada = true;
        $item->jumlah = $validated['jumlah'] ?? max(1, (int) $item->jumlah);

        if (array_key_exists('catatan', $validated)) {
            $item->catatan = trim((string) $validated['catatan']) ?: null;
        }

        // Menambahkan dokumen sudah dianggap perbaikan.
        $item->dikonfirmasi_pengaju_at = now();
        $item->save();

        return response()->json([
            'success'                 => true,
            'dokumen_item_id'         => $item->id,
            'nama'                    => $master->nama,
            'jumlah'                  => $item->jumlah,
            'dikonfirmasi_pengaju_at' => optional($item->dikonfirmasi_pengaju_at)->format('d-m-Y'),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | KEMBALIKAN SPJ UNTUK REVISI
    |--------------------------------------------------------------------------
    |
    | 'catatan_revisi' nullable (modal Revisi tidak mengirim textarea).
    | Kalau tidak dikirim, catatan_revisi lama TIDAK ditimpa kosong.
    |
    */

    public function revise(
        Request $request,
        Spj $spj
    ) {

        abort_unless(
            Auth::check() &&
            in_array(
                Auth::user()->role,
                ['admin', 'super_admin']
            ),
            403
        );

        $validated = $request->validate(
            [
                'catatan_revisi' =>
                    ['nullable', 'string'],

                'kode_spj' => [
                    'nullable',
                    'string',
                    'max:50',
                    'unique:spjs,kode_spj,' . $spj->id,
                ],
            ],
            [
                'kode_spj.unique' =>
                    'Kode SPJ tersebut sudah digunakan oleh SPJ lain.',
            ]
        );

        DB::transaction(
            function () use ($validated, $spj) {

                $statusSebelum =
                    $spj->status;

                $kodeBaru =
                    isset($validated['kode_spj'])
                        ? trim($validated['kode_spj'])
                        : '';

                $kodeLama = $spj->kode_spj;

                $catatanRevisiBaru =
                    isset($validated['catatan_revisi'])
                        ? trim($validated['catatan_revisi'])
                        : $spj->catatan_revisi;

                $dataUpdate = [
                    'status' => 'revisi',
                    'catatan_revisi' =>
                        $catatanRevisiBaru,
                    'diverifikasi_at' => now(),
                    'diverifikasi_oleh' =>
                        Auth::id(),
                ];

                if ($kodeBaru !== '') {
                    $dataUpdate['kode_spj'] = $kodeBaru;
                }

                $spj->update($dataUpdate);

                $catatanKode = '';

                if ($kodeBaru !== '' && $kodeBaru !== $kodeLama) {
                    $catatanKode = $kodeLama
                        ? (' Kode SPJ diubah dari "' . $kodeLama . '" menjadi "' . $kodeBaru . '".')
                        : (' Kode SPJ diisi: "' . $kodeBaru . '".');
                }

                // Ringkasan apa saja yang perlu direvisi, ditampilkan di riwayat.
                $ringkasanRevisi = $this->ringkasanYangDirevisi($spj);

                SpjRiwayat::create([
                    'spj_id' => $spj->id,
                    'user_id' => Auth::id(),
                    'status_sebelum' =>
                        $statusSebelum,
                    'status_sesudah' =>
                        'revisi',
                    'catatan' =>
                        ($catatanRevisiBaru
                            ?: 'SPJ dikembalikan untuk revisi.') .
                        $catatanKode .
                        (
                            $ringkasanRevisi !== ''
                                ? ("\n\nYang perlu direvisi:\n" . $ringkasanRevisi)
                                : ''
                        ),
                ]);

                if ($spj->user_id) {

                    $bagianPengaju =
                        optional(
                            $spj->user
                        )->bagian ?: '-';

                    Notification::create([
                        'recipient_id' =>
                            $spj->user_id,
                        'type' =>
                            'spj_revision',
                        'title' =>
                            'SPJ Perlu Revisi',
                        'message' =>
                            $this->kodeSpjLabel($spj) .
                            ' (Bagian ' .
                            $bagianPengaju .
                            ') perlu diperbaiki' .
                            (
                                $catatanRevisiBaru
                                    ? (': ' . Str::limit(
                                        $catatanRevisiBaru,
                                        120
                                    ))
                                    : '.'
                            ),
                        'data' => json_encode([
                            'spj_id' => $spj->id,
                        ]),
                        'read_at' => null,
                    ]);
                }
            }
        );

        // Notifikasi push ke pengaju SPJ (penerima sama dengan notifikasi lonceng).
        if ($spj->user_id) {
            SpjPush::keUserId(
                $spj->user_id,
                'SPJ Perlu Revisi',
                $this->kodeSpjLabel($spj) . ' perlu diperbaiki'
                    . ($spj->catatan_revisi
                        ? (': ' . Str::limit($spj->catatan_revisi, 120))
                        : '.'),
                route('spj.show', $spj)
            );
        }

        return back()->with(
            'success',
            'SPJ berhasil dikembalikan untuk revisi.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | REVISI SPJ YANG SUDAH DISETUJUI (ADMIN)
    |--------------------------------------------------------------------------
    |
    | Dipakai tombol "Revisi" di halaman SPJ berstatus Disetujui.
    | Status otomatis kembali dari 'disetujui' ke 'revisi', dokumen yang
    | belum terverifikasi dan Catatan Verifikator ikut terlihat oleh pengaju,
    | dan pengaju diberi notifikasi (lonceng + push).
    |
    | Route: PATCH /admin/spj/{spj}/buka-revisi
    | Name : admin.spj.bukaRevisi
    |
    */

    public function bukaRevisi(Request $request, Spj $spj)
    {
        abort_unless(
            Auth::check() &&
            in_array(
                Auth::user()->role,
                ['admin', 'super_admin']
            ),
            403
        );

        abort_unless(
            $spj->status === 'disetujui',
            422,
            'Hanya SPJ berstatus Disetujui yang bisa dikembalikan ke status Revisi.'
        );

        DB::transaction(function () use ($spj) {

            $statusSebelum = $spj->status;

            // diverifikasi_at diperbarui sebagai penanda awal putaran revisi baru
            // (dipakai ringkasanYangDiperbaiki()).
            $spj->update([
                'status' => 'revisi',
                'diverifikasi_at' => now(),
                'diverifikasi_oleh' => Auth::id(),
            ]);

            // Ringkasan apa saja yang perlu direvisi, ditampilkan di riwayat.
            $ringkasanRevisi = $this->ringkasanYangDirevisi($spj);

            SpjRiwayat::create([
                'spj_id' => $spj->id,
                'user_id' => Auth::id(),
                'status_sebelum' => $statusSebelum,
                'status_sesudah' => 'revisi',
                'catatan' => 'SPJ yang sudah disetujui dikembalikan untuk revisi.' .
                    (
                        $ringkasanRevisi !== ''
                            ? ("\n\nYang perlu direvisi:\n" . $ringkasanRevisi)
                            : ''
                    ),
            ]);

            if ($spj->user_id) {

                $bagianPengaju = optional($spj->user)->bagian ?: '-';

                Notification::create([
                    'recipient_id' => $spj->user_id,
                    'type' => 'spj_revision',
                    'title' => 'SPJ Perlu Revisi',
                    'message' => $this->kodeSpjLabel($spj) .
                        ' (Bagian ' . $bagianPengaju . ') perlu diperbaiki.',
                    'data' => json_encode([
                        'spj_id' => $spj->id,
                    ]),
                    'read_at' => null,
                ]);
            }
        });

        // Notifikasi push ke pengaju SPJ (penerima sama dengan notifikasi lonceng).
        if ($spj->user_id) {
            SpjPush::keUserId(
                $spj->user_id,
                'SPJ Perlu Revisi',
                $this->kodeSpjLabel($spj) . ' perlu diperbaiki.',
                route('spj.show', $spj)
            );
        }

        return back()->with(
            'success',
            'SPJ dikembalikan ke status Revisi dan pengaju sudah diberi notifikasi.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SETUJUI SPJ
    |--------------------------------------------------------------------------
    */

    public function approve(Request $request, Spj $spj)
    {
        abort_unless(
            Auth::check() &&
            in_array(
                Auth::user()->role,
                ['admin', 'super_admin']
            ),
            403
        );

        $validated = $request->validate(
            [
                'kode_spj' => [
                    'required',
                    'string',
                    'max:50',
                    'unique:spjs,kode_spj,' . $spj->id,
                ],
            ],
            [
                'kode_spj.required' =>
                    'Kode SPJ wajib diisi sebelum SPJ dapat disetujui.',
                'kode_spj.unique' =>
                    'Kode SPJ tersebut sudah digunakan oleh SPJ lain.',
            ]
        );

        $kodeSpj = trim($validated['kode_spj']);
        $kodeLama = $spj->kode_spj;

        DB::transaction(
            function () use ($spj, $kodeSpj, $kodeLama) {

                $statusSebelum =
                    $spj->status;

                $spj->update([
                    'status' => 'disetujui',
                    'kode_spj' => $kodeSpj,
                    'catatan_revisi' => null,
                    'diverifikasi_at' => now(),
                    'diverifikasi_oleh' =>
                        Auth::id(),
                    'disetujui_at' => now(),
                    'disetujui_oleh' =>
                        Auth::id(),
                ]);

                $catatanKode = $kodeLama === $kodeSpj
                    ? ''
                    : (
                        $kodeLama
                            ? (' Kode SPJ diubah dari "' . $kodeLama . '" menjadi "' . $kodeSpj . '".')
                            : (' Kode SPJ diisi: "' . $kodeSpj . '".')
                    );

                SpjRiwayat::create([
                    'spj_id' => $spj->id,
                    'user_id' => Auth::id(),
                    'status_sebelum' =>
                        $statusSebelum,
                    'status_sesudah' =>
                        'disetujui',
                    'catatan' =>
                        'SPJ disetujui.' . $catatanKode,
                ]);

                if ($spj->user_id) {

                    Notification::create([
                        'recipient_id' =>
                            $spj->user_id,
                        'type' =>
                            'disetujui',
                        'title' =>
                            'SPJ Disetujui',
                        'message' =>
                            $this->kodeSpjLabel($spj) .
                            ' telah disetujui.',
                        'data' => json_encode([
                            'spj_id' => $spj->id,
                        ]),
                        'read_at' => null,
                    ]);
                }
            }
        );

        // Notifikasi push ke pengaju SPJ (penerima sama dengan notifikasi lonceng).
        if ($spj->user_id) {
            SpjPush::keUserId(
                $spj->user_id,
                'SPJ Disetujui',
                $this->kodeSpjLabel($spj) . ' telah disetujui.',
                route('spj.show', $spj)
            );
        }

        return back()->with(
            'success',
            'SPJ berhasil disetujui dengan Kode SPJ "' . $kodeSpj . '".'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DAFTAR SPJ TAHAP SPMGU - ADMIN (SEMUA BAGIAN)
    |--------------------------------------------------------------------------
    |
    | SPJ berstatus 'cair', dikelompokkan per Bagian, dengan total anggaran.
    |
    | Route: GET /admin/spj/spmgu
    | Name : admin.spj.spmgu
    |
    | PENTING: daftarkan route ini SEBELUM /admin/spj/{spj}.
    |
    */

    public function spmgu(Request $request)
    {
        abort_unless(
            Auth::check() &&
            in_array(
                Auth::user()->role,
                ['admin', 'super_admin']
            ),
            403
        );

        return view(
            'backend.spj.spmgu',
            $this->dataSpmgu($request, null) + [
                'routeFilter' => route('admin.spj.spmgu'),
                'judul'       => 'Daftar SPJ Tahap SPMGU',
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DAFTAR SPJ TAHAP SPMGU - USER (HANYA BAGIAN SENDIRI)
    |--------------------------------------------------------------------------
    |
    | Route: GET /user/spj-spmgu
    | Name : user.spj.spmgu
    |
    | bagian_id SELALU diambil dari akun yang login, bukan dari request,
    | jadi user tidak bisa melihat bagian lain dengan mengubah URL.
    |
    */

    public function spmguUser(Request $request)
    {
        abort_unless(
            Auth::check() && Auth::user()->role === 'user',
            403
        );

        $bagianId = (int) Auth::user()->bagian_id;

        abort_unless(
            $bagianId > 0,
            403,
            'Akun Anda belum terhubung ke Bagian manapun. Hubungi admin.'
        );

        return view(
            'backend.spj.spmgu',
            $this->dataSpmgu($request, $bagianId) + [
                'routeFilter' => route('user.spj.spmgu'),
                'judul'       => 'SPJ Tahap SPMGU Bagian Saya',
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | LOGIKA BERSAMA SPMGU
    |--------------------------------------------------------------------------
    |
    | $bagianId = null  -> semua bagian (admin)
    | $bagianId = angka -> hanya SPJ milik bagian itu (user)
    |
    */

    /**
     * Baca tanggal filter (format Y-m-d). Kosong / tidak valid -> null.
     */
    protected function parseTanggalFilter($nilai): ?\Carbon\Carbon
    {
        $nilai = trim((string) $nilai);

        if ($nilai === '') {
            return null;
        }

        try {
            $tanggal = \Carbon\Carbon::createFromFormat('Y-m-d', $nilai);
        } catch (\Throwable $e) {
            return null;
        }

        // createFromFormat meloloskan tanggal "kebablasan" (mis. 2026-02-31), tolak.
        if (! $tanggal || $tanggal->format('Y-m-d') !== $nilai || $tanggal->year < 2000 || $tanggal->year > 2100) {
            return null;
        }

        return $tanggal->startOfDay();
    }

    protected function dataSpmgu(Request $request, ?int $bagianId = null): array
    {
        // Rentang periode pencairan per TANGGAL: Dari s/d Sampai (format Y-m-d).
        // Satu hari saja = isi Dari saja (Sampai kosong) atau keduanya sama.
        $dari   = $this->parseTanggalFilter($request->input('dari_tanggal'));
        $sampai = $this->parseTanggalFilter($request->input('sampai_tanggal'));

        if ($dari && ! $sampai) {
            $sampai = $dari->copy();
        } elseif ($sampai && ! $dari) {
            $dari = $sampai->copy();
        }

        // Kalau urutannya terbalik, tukar otomatis.
        if ($dari && $sampai && $dari->gt($sampai)) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $filterAktif = $dari !== null;

        // "Tahap SPMGU" = SPJ berstatus 'cair'. Tanggal masuk tahap SPMGU = dicairkan_at
        // (tanggal yang diisi admin di method cairkan()).
        $query = Spj::query()
            ->where('status', 'cair')
            // SPJ LS tidak masuk SPMGU / GU (punya menu SPJ LS sendiri).
            ->where(function ($q) {
                $q->whereNull('jenis_spj')
                  ->orWhere('jenis_spj', '!=', Spj::JENIS_LS);
            })
            ->with([
                'user',
                'subKegiatans.kegiatan',
                'spjSubKegiatans',
            ]);

        // Pembatasan bagian (khusus user).
        if ($bagianId !== null) {
            $query->where('bagian_id', $bagianId);
        }

        if ($filterAktif) {
            // Awal hari "Dari" 00:00:00 sampai akhir hari "Sampai" 23:59:59.
            $query->where('dicairkan_at', '>=', $dari->format('Y-m-d') . ' 00:00:00');
            $query->where('dicairkan_at', '<=', $sampai->format('Y-m-d') . ' 23:59:59');
        }

        $spjs = $query
            ->orderBy('dicairkan_at')
            ->orderBy('kode_spj')
            ->orderBy('id')
            ->get();

        // Nilai filter yang dipakai (sudah dirapikan) untuk mengisi ulang form.
        $filter = [
            'dari'   => $dari ? $dari->format('Y-m-d') : null,
            'sampai' => $sampai ? $sampai->format('Y-m-d') : null,
        ];

        $items = $spjs->map(function (Spj $spj) {

            $namaKegiatan = $spj->subKegiatans
                ->pluck('kegiatan.nama_kegiatan')
                ->filter()
                ->unique()
                ->implode(', ');

            return (object) [
                'spj' => $spj,
                'bagian' => $spj->bagian
                    ?: (optional($spj->user)->bagian ?: '-'),
                'nama_kegiatan' => $namaKegiatan !== ''
                    ? $namaKegiatan
                    : '-',
                'anggaran' => (float) $spj->spjSubKegiatans
                    ->sum('anggaran_diajukan'),
            ];
        });

        $grouped = $items
            ->groupBy('bagian')
            ->sortKeys();

        $totalAnggaran = $items->sum('anggaran');

        // ---------------- GU (Ganti Uang) ----------------

        // Hanya admin yang boleh membuat/mengubah GU. User bagian cuma melihat badge.
        $bolehGu   = $bagianId === null;
        $tahunIni  = (int) now()->year;

        // GU yang dipakai SPJ di halaman ini. Untuk admin ditambah semua GU Draft
        // tahun berjalan (muncul di menu "Masukkan ke GU yang ada").
        $guIds = $spjs->pluck('gu_id')->filter()->unique()->values();

        $gus = Gu::query()
            ->where(function ($q) use ($guIds, $bolehGu, $tahunIni) {
                $q->whereIn('id', $guIds);

                if ($bolehGu) {
                    $q->orWhere(function ($d) use ($tahunIni) {
                        $d->where('tahun', $tahunIni)
                          ->where('status', Gu::STATUS_DRAFT);
                    });
                }
            })
            ->orderBy('tahun')
            ->orderBy('nomor_urut')
            ->get();

        $guBerikutnya = (int) Gu::where('tahun', $tahunIni)->max('nomor_urut') + 1;

        $up = $bolehGu ? app(UangPersediaanService::class)->ringkasan() : null;

        return compact(
            'grouped',
            'totalAnggaran',
            'filter',
            'filterAktif',
            'gus',
            'guBerikutnya',
            'bolehGu',
            'up'
        );
    }

    public function spmguDitolak(
        Request $request,
        Spj $spj
    ) {

        abort_unless(
            Auth::check() &&
            in_array(
                Auth::user()->role,
                ['admin', 'super_admin']
            ),
            403
        );

        abort_unless(
            $spj->status === 'disetujui',
            422,
            $spj->labelTahap() . ' hanya dapat ditolak ketika SPJ berstatus disetujui.'
        );

        $validated =
            $request->validate(
                [
                    'alasan_penolakan' => [
                        'required',
                        'string',
                        'max:2000',
                    ],
                ],
                [
                    'alasan_penolakan.required' =>
                        'Alasan penolakan ' . $spj->labelTahap() . ' wajib diisi.',

                    'alasan_penolakan.max' =>
                        'Alasan penolakan maksimal 2000 karakter.',
                ]
            );

        DB::transaction(
            function () use ($validated, $spj) {

                $statusSebelum =
                    $spj->status;

                $alasan =
                    trim(
                        $validated[
                            'alasan_penolakan'
                        ]
                    );

                $spj->update([
                    'status' => 'revisi',
                    'catatan_revisi' =>
                        $alasan,
                    'diverifikasi_at' => now(),
                    'diverifikasi_oleh' =>
                        Auth::id(),
                ]);

                SpjRiwayat::create([
                    'spj_id' => $spj->id,
                    'user_id' => Auth::id(),
                    'status_sebelum' =>
                        $statusSebelum,
                    'status_sesudah' =>
                        'revisi',
                    'catatan' =>
                        $spj->labelTahap() . ' ditolak: ' .
                        $alasan,
                ]);

                if ($spj->user_id) {

                    $bagianPengaju =
                        optional(
                            $spj->user
                        )->bagian ?: '-';

                    Notification::create([
                        'recipient_id' =>
                            $spj->user_id,
                        'type' =>
                            'spmgu_ditolak',
                        'title' =>
                            $spj->labelTahap() . ' Ditolak',
                        'message' =>
                            $spj->labelTahap() . ' untuk ' .
                            $this->kodeSpjLabel($spj) .
                            ' (Bagian ' .
                            $bagianPengaju .
                            ') ditolak. Alasan: ' .
                            Str::limit(
                                $alasan,
                                150
                            ),
                        'data' => json_encode([
                            'spj_id' => $spj->id,
                        ]),
                        'read_at' => null,
                    ]);
                }
            }
        );

        // Notifikasi push ke pengaju SPJ (penerima sama dengan notifikasi lonceng).
        if ($spj->user_id) {
            SpjPush::keUserId(
                $spj->user_id,
                $spj->labelTahap() . ' Ditolak',
                $spj->labelTahap() . ' untuk ' . $this->kodeSpjLabel($spj)
                    . ' ditolak. Alasan: ' . Str::limit((string) $spj->catatan_revisi, 150),
                route('spj.show', $spj)
            );
        }

        return back()->with(
            'success',
            $spj->labelTahap() . ' berhasil ditolak dan SPJ dikembalikan ke tahap revisi.'
        );
    }

    public function cairkan(
        Request $request,
        Spj $spj
    ) {

        abort_unless(
            Auth::check() &&
            in_array(
                Auth::user()->role,
                ['admin', 'super_admin']
            ),
            403
        );

        abort_unless(
            $spj->status === 'disetujui',
            422,
            'SPJ belum berada pada tahap ' . $spj->labelTahap() . ', tidak bisa ditandai cair.'
        );

        $totalPagu =
            $spj->spjSubKegiatans()
                ->sum('anggaran_diajukan');

        $validated =
            $request->validate(
                [
                    'nominal_cair' => [
                        'required',
                        'numeric',
                        'min:0',
                        'max:' . $totalPagu,
                    ],

                    'tanggal_cair' => [
                        'required',
                        'date',
                    ],
                ],
                [
                    'nominal_cair.required' =>
                        'Nominal pencairan wajib diisi.',

                    'nominal_cair.numeric' =>
                        'Nominal pencairan harus berupa angka.',

                    'nominal_cair.min' =>
                        'Nominal pencairan tidak boleh kurang dari 0.',

                    'nominal_cair.max' =>
                        'Nominal cair tidak boleh melebihi Total Pagu SPJ (Rp ' .
                        number_format(
                            $totalPagu,
                            0,
                            ',',
                            '.'
                        ) .
                        ').',

                    'tanggal_cair.required' =>
                        'Tanggal cair wajib diisi.',

                    'tanggal_cair.date' =>
                        'Tanggal cair tidak valid.',
                ]
            );

        DB::transaction(
            function () use (
                $validated,
                $spj
            ) {

                $statusSebelum =
                    $spj->status;

                $spj->update([
                    'status' => 'cair',

                    'nominal_cair' =>
                        $validated[
                            'nominal_cair'
                        ],

                    'dicairkan_at' =>
                        $validated[
                            'tanggal_cair'
                        ],
                ]);

                $sudahAdaRealisasi =
                    SpjRealisasi::where(
                        'spj_id',
                        $spj->id
                    )->exists();

                if (!$sudahAdaRealisasi) {

                    $subKegiatanUtama =
                        $spj->spjSubKegiatans()
                            ->first();

                    if ($subKegiatanUtama) {

                        SpjRealisasi::create([
                            'spj_id' =>
                                $spj->id,

                            'spj_sub_kegiatan_id' =>
                                $subKegiatanUtama->id,

                            'uraian' =>
                                'Pencairan ' . $spj->labelTahap(),

                            'volume' => 1,

                            'satuan' => '-',

                            'harga_satuan' =>
                                $validated[
                                    'nominal_cair'
                                ],

                            'jumlah' =>
                                $validated[
                                    'nominal_cair'
                                ],

                            'anggaran_diajukan' =>
                                $validated[
                                    'nominal_cair'
                                ],
                        ]);
                    }
                }

                SpjRiwayat::create([
                    'spj_id' => $spj->id,
                    'user_id' => Auth::id(),
                    'status_sebelum' =>
                        $statusSebelum,
                    'status_sesudah' =>
                        'cair',
                    'catatan' =>
                        ($spj->isLs()
                            ? 'Dana ditransfer langsung ke ' . $spj->penerima_nama . ' sebesar Rp '
                            : 'SPJ dicairkan sebesar Rp ') .
                        number_format(
                            $validated[
                                'nominal_cair'
                            ],
                            0,
                            ',',
                            '.'
                        ) .
                        '.',
                ]);

                if ($spj->user_id) {

                    Notification::create([
                        'recipient_id' =>
                            $spj->user_id,

                        'type' =>
                            'spj_cair',

                        'title' =>
                            'SPJ Telah Cair',

                        'message' =>
                            $this->kodeSpjLabel($spj) .
                            ($spj->isLs()
                                ? ' telah ditransfer langsung ke penerima sebesar Rp '
                                : ' telah dicairkan sebesar Rp ') .
                            number_format(
                                $validated[
                                    'nominal_cair'
                                ],
                                0,
                                ',',
                                '.'
                            ) .
                            '.',

                        'data' => json_encode([
                            'spj_id' =>
                                $spj->id,
                        ]),

                        'read_at' => null,
                    ]);
                }
            }
        );

        // Notifikasi push ke pengaju SPJ (penerima sama dengan notifikasi lonceng).
        if ($spj->user_id) {
            SpjPush::keUserId(
                $spj->user_id,
                'SPJ Telah Cair',
                $this->kodeSpjLabel($spj)
                    . ($spj->isLs()
                        ? ' telah ditransfer langsung ke penerima sebesar Rp '
                        : ' telah dicairkan sebesar Rp ')
                    . number_format($validated['nominal_cair'], 0, ',', '.') . '.',
                route('spj.show', $spj)
            );
        }

        // Setelah cair langsung diarahkan ke daftar SPJ.
        // SPJ LS diarahkan ke menu SPJ LS.
        return redirect()
            ->route($spj->isLs() ? 'admin.spj.ls' : 'admin.spj.index')
            ->with(
                'success',
                $spj->labelTahap() . ' berhasil diturunkan dan SPJ sekarang berstatus Cair.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | KIRIM ULANG PERBAIKAN (PENGAJU)
    |--------------------------------------------------------------------------
    |
    | DIUBAH (bug "tanggal hilang"): dulu method ini mengosongkan
    | diverifikasi_at & diverifikasi_oleh pada SPJ (dan pada SpjDokumen
    | yang tidak_lengkap), sehingga tanggal verifikasi terakhir hilang
    | begitu pengaju mengirim perbaikan. Sekarang kedua kolom itu TIDAK
    | disentuh -- tanggal verifikasi terakhir tetap tersimpan sampai admin
    | memverifikasi ulang.
    |
    | DIUBAH: riwayat kirim ulang sekarang juga mencatat dokumen apa saja
    | yang sudah diperbaiki pengaju pada putaran revisi ini
    | (lihat ringkasanYangDiperbaiki).
    |
    */

    public function uploadRevisi(
        Request $request,
        Spj $spj
    ) {

        $this->allowSpjSubmit();

        abort_unless(
            (int) $spj->bagian_id ===
            (int) Auth::user()->bagian_id,
            403
        );

        abort_unless(
            $spj->status === 'revisi',
            422,
            'SPJ tidak sedang dalam status revisi.'
        );

        // Pastikan semua dokumen yang belum diverifikasi admin sudah
        // dikonfirmasi pengaju sebelum SPJ boleh dikirim ulang.
        $adaDokumenBelumDikonfirmasi = RabDetailDokumenItem::whereHas(
            'rabDetail.rab',
            function ($query) use ($spj) {
                $query->where('spj_id', $spj->id);
            }
        )
        ->where('ada', true)
        ->whereNull('diverifikasi_at')
        ->whereNull('dikonfirmasi_pengaju_at')
        ->exists();

        abort_if(
            $adaDokumenBelumDikonfirmasi,
            422,
            'Masih ada dokumen yang belum Anda konfirmasi perbaikannya. Centang dulu semua dokumen yang perlu diperbaiki di Section D.'
        );

        $validated =
            $request->validate([
                'catatan_user' => [
                    'nullable',
                    'string',
                    'max:2000'
                ],
            ]);

        $catatanUser = trim($validated['catatan_user'] ?? '');

        DB::transaction(
            function () use (
                $catatanUser,
                $spj
            ) {

                $statusSebelum =
                    $spj->status;

                // Dihitung SEBELUM status diubah, memakai diverifikasi_at
                // (waktu admin terakhir merevisi) sebagai batas putaran ini.
                $ringkasanDiperbaiki = $this->ringkasanYangDiperbaiki($spj);

                // Kembalikan status dokumen 'tidak_lengkap' ke 'belum_diperiksa'.
                // diverifikasi_at / diverifikasi_oleh TIDAK dikosongkan.
                SpjDokumen::where(
                    'spj_id',
                    $spj->id
                )
                ->whereNotNull(
                    'sub_kegiatan_id'
                )
                ->where(
                    'status',
                    'tidak_lengkap'
                )
                ->update([
                    'status' =>
                        'belum_diperiksa',
                    'alasan' => null,
                    'updated_at' => now(),
                ]);

                // diverifikasi_at / diverifikasi_oleh TIDAK dikosongkan.
                $spj->update([
                    'status' => 'menunggu',
                    'catatan_revisi' => null,
                ]);

                SpjRiwayat::create([
                    'spj_id' => $spj->id,
                    'user_id' => Auth::id(),
                    'status_sebelum' =>
                        $statusSebelum,
                    'status_sesudah' =>
                        'menunggu',
                    'catatan' =>
                        (
                            $catatanUser
                            ?: 'Perbaikan SPJ telah selesai dan dikirim kembali untuk pemeriksaan.'
                        ) .
                        (
                            $ringkasanDiperbaiki !== ''
                                ? ("\n\nDokumen yang diperbaiki:\n" . $ringkasanDiperbaiki)
                                : ''
                        ),
                ]);

                $admins =
                    User::whereIn(
                        'role',
                        [
                            'admin',
                            'super_admin'
                        ]
                    )->get();

                $bagianPengaju =
                    optional(
                        $spj->user
                    )->bagian ?: '-';

                foreach ($admins as $admin) {

                    Notification::create([
                        'recipient_id' =>
                            $admin->id,
                        'type' =>
                            'spj_submitted',
                        'title' =>
                            'SPJ Revisi Dikirim',
                        'message' =>
                            $this->kodeSpjLabel($spj) .
                            ' (Bagian ' .
                            $bagianPengaju .
                            ') telah diperbaiki dan menunggu pemeriksaan.',
                        'data' => json_encode([
                            'spj_id' =>
                                $spj->id,
                        ]),
                        'read_at' => null,
                    ]);
                }
            }
        );

        // Notifikasi push ke semua admin & super_admin (penerima sama dengan
        // notifikasi lonceng 'SPJ Revisi Dikirim').
        SpjPush::keAdmin(
            'SPJ Revisi Dikirim',
            $this->kodeSpjLabel($spj) . ' (Bagian ' . (optional($spj->user)->bagian ?: '-')
                . ') telah diperbaiki dan menunggu pemeriksaan.',
            route('admin.spj.index')
        );

        return redirect()
            ->route(
                'spj.show',
                $spj
            )
            ->with(
                'success',
                'Perbaikan SPJ berhasil dikirim dan menunggu pemeriksaan admin.'
            );
    }

    public function verifikasiDokumen(
        Request $request,
        SpjDokumen $dokumen
    ) {

        abort_unless(
            Auth::check() &&
            in_array(
                Auth::user()->role,
                ['admin', 'super_admin']
            ),
            403
        );

        abort_unless(
            $dokumen->sub_kegiatan_id,
            422,
            'Data verifikasi tidak terhubung ke Sub Kegiatan.'
        );

        $validated =
            $request->validate(
                [
                    'status' => [
                        'required',
                        'in:lengkap,tidak_lengkap'
                    ],

                    'alasan' => [
                        'nullable',
                        'string',
                        'max:1000',
                        'required_if:status,tidak_lengkap'
                    ],
                ],
                [
                    'status.required' =>
                        'Status verifikasi wajib dipilih.',

                    'status.in' =>
                        'Status verifikasi tidak valid.',

                    'alasan.required_if' =>
                        'Alasan dokumen tidak lengkap wajib diisi.',
                ]
            );

        $dokumen->update([
            'status' =>
                $validated['status'],

            'alasan' =>
                $validated['status'] ===
                'tidak_lengkap'
                    ? trim(
                        $validated['alasan']
                    )
                    : null,

            'diverifikasi_at' =>
                now(),

            'diverifikasi_oleh' =>
                Auth::id(),
        ]);

        return back()->with(
            'success',
            $validated['status'] ===
            'lengkap'
                ? 'Sub Kegiatan ditandai lengkap.'
                : 'Sub Kegiatan ditandai tidak lengkap dan alasannya berhasil disimpan.'
        );
    }

    public function verifyDokumenItem(
        Request $request,
        Spj $spj
    ) {

        abort_unless(
            Auth::check() &&
            in_array(
                Auth::user()->role,
                ['admin', 'super_admin']
            ),
            403
        );

        $validated =
            $request->validate([
                'master_dokumen_id' => [
                    'nullable',
                    'integer'
                ],

                'nama_dokumen' => [
                    'nullable',
                    'string',
                    'max:255'
                ],

                'verified' => [
                    'required',
                    'boolean'
                ],
            ]);

        abort_unless(
            in_array(
                $spj->status,
                ['menunggu', 'revisi']
            ),
            422,
            'Verifikasi dokumen hanya bisa diubah saat SPJ berstatus Menunggu atau Revisi.'
        );

        $verified =
            (bool) $validated['verified'];

        $query =
            SpjDokumenItem::whereHas(
                'dokumen',
                function ($q) use ($spj) {
                    $q->where(
                        'spj_id',
                        $spj->id
                    );
                }
            );

        if (
            !empty(
                $validated[
                    'master_dokumen_id'
                ]
            )
        ) {

            $query->where(
                'master_dokumen_id',
                $validated[
                    'master_dokumen_id'
                ]
            );

        } elseif (
            !empty(
                $validated[
                    'nama_dokumen'
                ]
            )
        ) {

            $query
                ->whereNull(
                    'master_dokumen_id'
                )
                ->where(
                    'nama_dokumen',
                    $validated[
                        'nama_dokumen'
                    ]
                );

        } else {

            abort(
                422,
                'Dokumen yang ingin diverifikasi tidak dikenali.'
            );
        }

        $jumlahDiupdate =
            $query
                ->get()
                ->each(
                    function ($item) use (
                        $verified
                    ) {

                        $item->update([
                            'diverifikasi_at' =>
                                $verified
                                    ? now()
                                    : null,

                            'diverifikasi_oleh' =>
                                $verified
                                    ? Auth::id()
                                    : null,
                        ]);
                    }
                )
                ->count();

        abort_if(
            $jumlahDiupdate === 0,
            404,
            'Item dokumen tidak ditemukan pada SPJ ini.'
        );

        return response()->json([
            'success' => true,
            'verified' => $verified,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | VERIFIKASI ITEM DOKUMEN PER BARIS URAIAN BELANJA (RAB DETAIL)
    |--------------------------------------------------------------------------
    |
    | Route: POST /admin/spj/{spj}/dokumen-item/verify-rab
    | Name : admin.spj.dokumenItem.verifyRab
    |
    | DIUBAH: memakai forceFill()->save() (tidak bergantung pada $fillable).
    |
    */

    public function verifyRabDokumenItem(
        Request $request,
        Spj $spj
    ) {

        abort_unless(
            Auth::check() &&
            in_array(
                Auth::user()->role,
                ['admin', 'super_admin']
            ),
            403
        );

        $validated = $request->validate([
            'dokumen_item_id' => ['required', 'integer'],
            'verified'        => ['required', 'boolean'],
        ]);

        $item = RabDetailDokumenItem::whereKey(
            $validated['dokumen_item_id']
        )
        ->whereHas('rabDetail.rab', function ($query) use ($spj) {
            $query->where('spj_id', $spj->id);
        })
        ->first();

        abort_unless(
            $item,
            404,
            'Item dokumen tidak ditemukan pada SPJ ini.'
        );

        $verified = (bool) $validated['verified'];

        $item->forceFill([
            'diverifikasi_at'   => $verified ? now() : null,
            'diverifikasi_oleh' => $verified ? Auth::id() : null,
        ])->save();

        return response()->json([
            'success'  => true,
            'verified' => $verified,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE URAIAN BELANJA (RAB DETAIL) - EDIT INLINE ADMIN
    |--------------------------------------------------------------------------
    |
    | Route: POST /admin/spj/{spj}/uraian
    | Name : admin.spj.uraian.update
    |
    | DIUBAH: memakai forceFill()->save().
    |
    */

    public function updateUraian(
        Request $request,
        Spj $spj
    ) {

        abort_unless(
            Auth::check() &&
            in_array(
                Auth::user()->role,
                ['admin', 'super_admin']
            ),
            403
        );

        $validated = $request->validate(
            [
                'rab_detail_id' => [
                    'required',
                    'integer',
                ],
                'uraian' => [
                    'nullable',
                    'string',
                    'max:500',
                ],
            ],
            [
                'rab_detail_id.required' =>
                    'Baris uraian belanja tidak dikenali.',
            ]
        );

        // Pastikan RabDetail benar-benar milik SPJ ini.
        $rabDetail = RabDetail::whereKey(
            $validated['rab_detail_id']
        )
        ->whereHas('rab', function ($query) use ($spj) {
            $query->where('spj_id', $spj->id);
        })
        ->first();

        abort_unless(
            $rabDetail,
            404,
            'Baris uraian belanja tidak ditemukan pada SPJ ini.'
        );

        $rabDetail->forceFill([
            'uraian' => trim($validated['uraian'] ?? ''),
        ])->save();

        return response()->json([
            'success' => true,
            'uraian' => $rabDetail->uraian,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE NOMINAL RAB DETAIL - EDIT INLINE ADMIN
    |--------------------------------------------------------------------------
    |
    | Kolom: anggaran, akumulasi_spj_sebelumnya, jumlah_spj_periode_ini,
    | sisa_anggaran. Kalau yang diubah bukan sisa_anggaran, sisa dihitung
    | ulang otomatis di server.
    |
    | Route: POST /admin/spj/{spj}/rab-detail
    | Name : admin.spj.rabDetail.update
    |
    */

    public function updateRabDetail(
        Request $request,
        Spj $spj
    ) {

        abort_unless(
            Auth::check() &&
            in_array(
                Auth::user()->role,
                ['admin', 'super_admin']
            ),
            403
        );

        $validated = $request->validate(
            [
                'rab_detail_id' => [
                    'required',
                    'integer',
                ],
                'field' => [
                    'required',
                    'in:anggaran,akumulasi_spj_sebelumnya,jumlah_spj_periode_ini,sisa_anggaran',
                ],
                'value' => [
                    'required',
                    'numeric',
                    'min:0',
                ],
            ],
            [
                'rab_detail_id.required' =>
                    'Baris rincian belanja tidak dikenali.',

                'field.required' =>
                    'Kolom yang diubah tidak dikenali.',

                'field.in' =>
                    'Kolom yang diubah tidak valid.',

                'value.required' =>
                    'Nilai wajib diisi.',

                'value.numeric' =>
                    'Nilai harus berupa angka.',

                'value.min' =>
                    'Nilai tidak boleh kurang dari 0.',
            ]
        );

        $rabDetail = RabDetail::whereKey(
            $validated['rab_detail_id']
        )
        ->whereHas('rab', function ($query) use ($spj) {
            $query->where('spj_id', $spj->id);
        })
        ->first();

        abort_unless(
            $rabDetail,
            404,
            'Baris rincian belanja tidak ditemukan pada SPJ ini.'
        );

        $field = $validated['field'];
        $value = (float) $validated['value'];

        $rabDetail->{$field} = $value;

        if ($field !== 'sisa_anggaran') {

            $rabDetail->sisa_anggaran =
                (float) $rabDetail->anggaran
                - (float) $rabDetail->akumulasi_spj_sebelumnya
                - (float) $rabDetail->jumlah_spj_periode_ini;
        }

        $rabDetail->save();

        return response()->json([
            'success' => true,
            'field' => $field,
            'value' => $value,
            'anggaran' => (float) $rabDetail->anggaran,
            'akumulasi_spj_sebelumnya' => (float) $rabDetail->akumulasi_spj_sebelumnya,
            'jumlah_spj_periode_ini' => (float) $rabDetail->jumlah_spj_periode_ini,
            'sisa_anggaran' => (float) $rabDetail->sisa_anggaran,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE CATATAN PER ITEM DOKUMEN - EDIT INLINE
    |--------------------------------------------------------------------------
    |
    | Route: POST /admin/spj/{spj}/dokumen-item/catatan
    | Name : admin.spj.dokumenItem.catatan
    |
    | DIUBAH: memakai forceFill()->save().
    |
    */

    public function updateCatatanDokumen(
        Request $request,
        Spj $spj
    ) {

        abort_unless(
            Auth::check() &&
            in_array(
                Auth::user()->role,
                ['admin', 'super_admin']
            ),
            403
        );

        $validated = $request->validate(
            [
                'dokumen_item_id' => [
                    'required',
                    'integer',
                ],
                'catatan' => [
                    'nullable',
                    'string',
                    'max:500',
                ],
            ],
            [
                'dokumen_item_id.required' =>
                    'Item dokumen tidak dikenali.',
            ]
        );

        $dokumenItem = RabDetailDokumenItem::whereKey(
            $validated['dokumen_item_id']
        )
        ->whereHas('rabDetail.rab', function ($query) use ($spj) {
            $query->where('spj_id', $spj->id);
        })
        ->first();

        abort_unless(
            $dokumenItem,
            404,
            'Item dokumen tidak ditemukan pada SPJ ini.'
        );

        $dokumenItem->forceFill([
            'catatan' => trim($validated['catatan'] ?? '') ?: null,
        ])->save();

        return response()->json([
            'success' => true,
            'catatan' => $dokumenItem->catatan,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | HAPUS SPJ (ADMIN) + NOTIFIKASI KE BAGIAN PENGAJU
    |--------------------------------------------------------------------------
    |
    | Route: DELETE /admin/spj/{spj}
    | Name : admin.spj.destroy
    |
    | BARU: admin wajib mengisi 'alasan_hapus'. Sebelum SPJ dihapus, semua
    | user di bagian pengaju SPJ (plus pengaju aslinya) dibuatkan notifikasi
    | bertype 'spj_dihapus' yang memuat kode SPJ dan alasannya, lalu dikirim
    | juga sebagai push notification.
    |
    */

    public function destroy(Request $request, Spj $spj)
    {
        abort_unless(
            Auth::check() &&
            in_array(Auth::user()->role, ['admin', 'super_admin'], true),
            403
        );

        // Halaman asal tombol hapus (daftar SPJ LS / SPMGU), supaya bisa kembali ke sana.
        $dariDaftar = in_array($request->input('kembali'), ['ls', 'spmgu'], true);

        // SPJ yang sudah masuk GU ikut menentukan nilai GU dan saldo UP, jadi tidak boleh dihapus.
        if ($spj->gu_id) {
            return back()->with(
                'error',
                'SPJ ini sudah masuk GU sehingga tidak bisa dihapus.'
            );
        }

        $validated = $request->validate(
            [
                'alasan_hapus' => ['required', 'string', 'min:5', 'max:150'],
            ],
            [
                'alasan_hapus.required' => 'Alasan penghapusan SPJ wajib diisi.',
                'alasan_hapus.min'      => 'Alasan penghapusan minimal 5 karakter.',
                'alasan_hapus.max'      => 'Alasan penghapusan maksimal 150 karakter.',
            ]
        );

        $alasan = trim($validated['alasan_hapus']);

        // Data ini diambil SEBELUM SPJ dihapus, karena setelah itu sudah hilang.
        $labelSpj      = $this->kodeSpjLabel($spj);
        $bagianPengaju = $spj->bagian ?: (optional($spj->user)->bagian ?: '-');

        // Penerima: semua user (role 'user') di bagian pengaju SPJ,
        // ditambah pengaju aslinya kalau belum termasuk.
        $penerimaIds = User::query()
            ->where('role', 'user')
            ->when($spj->bagian_id, function ($q) use ($spj) {
                $q->where('bagian_id', $spj->bagian_id);
            })
            ->pluck('id')
            ->when($spj->user_id, function ($ids) use ($spj) {
                return $ids->push($spj->user_id);
            })
            ->unique()
            ->values();

        $judulNotif = 'SPJ Dihapus oleh Admin';
        $pesanNotif = $labelSpj . ' (Bagian ' . $bagianPengaju . ') telah dihapus oleh admin. Alasan: ' . $alasan;

        DB::transaction(function () use ($spj, $penerimaIds, $judulNotif, $pesanNotif, $labelSpj, $alasan) {

            $subKegiatanIds = SpjSubKegiatan::where('spj_id', $spj->id)
                ->pluck('sub_kegiatan_id')
                ->toArray();

            // Notifikasi dibuat sebelum SPJ dihapus. Tidak menyimpan spj_id
            // karena halaman detailnya sudah tidak ada setelah ini.
            foreach ($penerimaIds as $penerimaId) {
                Notification::create([
                    'recipient_id' => $penerimaId,
                    'type'         => 'spj_dihapus',
                    'title'        => $judulNotif,
                    'message'      => $pesanNotif,
                    'data'         => json_encode([
                        'kode_spj' => $labelSpj,
                        'alasan'   => $alasan,
                    ]),
                    'read_at'      => null,
                ]);
            }

            $rabIds = Rab::where('spj_id', $spj->id)->pluck('id');

            if ($rabIds->isNotEmpty()) {
                // Hapus item dokumen per uraian lebih dulu supaya tidak
                // tertinggal sebagai data yatim setelah RabDetail dihapus.
                $detailIds = RabDetail::whereIn('rab_id', $rabIds)->pluck('id');

                if ($detailIds->isNotEmpty()) {
                    RabDetailDokumenItem::whereIn('rab_detail_id', $detailIds)->delete();
                }

                RabDetail::whereIn('rab_id', $rabIds)->delete();
                Rab::whereIn('id', $rabIds)->delete();
            }

            $pivotIds = SpjSubKegiatan::where('spj_id', $spj->id)->pluck('id');

            if ($pivotIds->isNotEmpty()) {
                SpjRealisasi::whereIn('spj_sub_kegiatan_id', $pivotIds)->delete();
            }

            $dokumenIds = SpjDokumen::where('spj_id', $spj->id)->pluck('id');

            if ($dokumenIds->isNotEmpty()) {
                SpjDokumenItem::whereIn('spj_dokumen_id', $dokumenIds)->delete();
                SpjDokumen::whereIn('id', $dokumenIds)->delete();
            }

            SpjRiwayat::where('spj_id', $spj->id)->delete();
            SpjSubKegiatan::where('spj_id', $spj->id)->delete();
            $spj->delete();

            foreach ($subKegiatanIds as $subId) {
                $masihDipakai = SpjSubKegiatan::where('sub_kegiatan_id', $subId)->exists();

                if (!$masihDipakai) {
                    SubKegiatan::whereKey($subId)->update(['diajukan' => false]);
                }
            }
        });

        // Notifikasi push ke penerima yang sama. Kalau push gagal,
        // penghapusan SPJ tetap dianggap berhasil.
        foreach ($penerimaIds as $penerimaId) {
            try {
                SpjPush::keUserId(
                    $penerimaId,
                    $judulNotif,
                    $pesanNotif,
                    route('notifications.index')
                );
            } catch (\Throwable $e) {
                Log::warning('Push notifikasi SPJ dihapus gagal', [
                    'user_id' => $penerimaId,
                    'error'   => $e->getMessage(),
                ]);
            }
        }

        $tujuan = $dariDaftar ? back() : redirect()->route('spj.index');

        return $tujuan->with(
            'success',
            'SPJ berhasil dihapus dan bagian pengaju sudah diberi notifikasi beserta alasannya. Master Kegiatan/Sub Kegiatan tetap tersedia untuk pengajuan berikutnya.'
        );
    }

    public function export(
        Request $request
    ) {

        $this->allowSpjInput();

        $ids =
            $request->input(
                'ids',
                []
            );

        if (!is_array($ids)) {
            $ids = [$ids];
        }

        $query = Spj::query();

        if (
            Auth::user()->role ===
            'user'
        ) {

            $query->where(
                'bagian_id',
                Auth::user()->bagian_id
            );
        }

        if (!empty($ids)) {

            $query->whereIn(
                'id',
                $ids
            );
        }

        $spjs =
            $query
                ->pluck('id')
                ->toArray();

        return Excel::download(
            new SpjExport($spjs),
            'SPJ_' .
            now()->format(
                'Ymd_His'
            ) .
            '.xlsx'
        );
    }

    public function import(
        Request $request
    ) {

        abort_unless(
            Auth::check() &&
            in_array(
                Auth::user()->role,
                [
                    'admin',
                    'super_admin',
                    'user'
                ]
            ),
            403
        );

        $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:xlsx,xls,csv',
                'max:20480'
            ],
        ]);

        try {

            $import =
                new SpjImport();

            Excel::import(
                $import,
                $request->file('file')
            );

            $results =
                $import->getResults();

            if (
                !empty(
                    $results['gagal']
                )
            ) {

                $pesan =
                    count(
                        $results['berhasil']
                    ) .
                    ' SPJ berhasil diproses, ' .
                    count(
                        $results['gagal']
                    ) .
                    ' gagal.';

                return back()
                    ->with(
                        'warning',
                        $pesan
                    )
                    ->with(
                        'import_results',
                        $results
                    );
            }

            return back()
                ->with(
                    'success',
                    count(
                        $results['berhasil']
                    ) .
                    ' SPJ berhasil diimport dan disinkronkan ke database.'
                )
                ->with(
                    'import_results',
                    $results
                );

        } catch (\Throwable $e) {

            return back()->with(
                'error',
                'Import gagal: ' .
                $e->getMessage()
            );
        }
    }

    public function template()
    {
        abort_unless(
            Auth::check() &&
            in_array(
                Auth::user()->role,
                ['admin', 'super_admin']
            ),
            403
        );

        return Excel::download(
            new SpjTemplateExport(),
            'Template_Import_SPJ_SIPUR.xlsx'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE CATATAN VERIFIKATOR PER URAIAN BELANJA (RAB DETAIL)
    |--------------------------------------------------------------------------
    |
    | Memakai kolom correction_note (+ corrected_by, corrected_at).
    |
    | Route: POST /admin/spj/{spj}/catatan-verifikator
    | Name : admin.spj.catatanVerifikator.update
    |
    | DIUBAH: forceFill()->save() dan corrected_at dikembalikan tanpa jam
    | (d-m-Y).
    |
    */

    public function updateCatatanVerifikator(Request $request, Spj $spj)
    {
        abort_unless(
            Auth::check() &&
            in_array(Auth::user()->role, ['admin', 'super_admin']),
            403
        );

        $validated = $request->validate(
            [
                'rab_detail_id' => ['required', 'integer'],
                'catatan' => ['nullable', 'string', 'max:2000'],
            ],
            [
                'rab_detail_id.required' => 'Baris uraian belanja tidak dikenali.',
            ]
        );

        // Pastikan RabDetail benar-benar milik SPJ ini.
        $rabDetail = RabDetail::whereKey($validated['rab_detail_id'])
            ->whereHas('rab', function ($query) use ($spj) {
                $query->where('spj_id', $spj->id);
            })
            ->first();

        abort_unless(
            $rabDetail,
            404,
            'Baris uraian belanja tidak ditemukan pada SPJ ini.'
        );

        $catatan = trim($validated['catatan'] ?? '') ?: null;

        $rabDetail->forceFill([
            'correction_note' => $catatan,
            'corrected_by' => $catatan ? Auth::id() : null,
            'corrected_at' => $catatan ? now() : null,
        ])->save();

        $rabDetail->refresh()->load('correctedBy');

        return response()->json([
            'success' => true,
            'catatan' => $rabDetail->correction_note,
            'corrected_by_nama' => optional($rabDetail->correctedBy)->name,
            'corrected_at' => optional($rabDetail->corrected_at)->format('d-m-Y'),
        ]);
    }

}