@extends('layouts.app') {{-- ganti sesuai layout yang dipakai halaman backend lain --}}

@section('title', 'SPJ SPMGU - SIPUR')

@section('content')

@php
    $namaBulanId = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

    /* Dikirim dari controller. Default dipasang supaya aman kalau tidak dikirim. */
    $routeFilter = $routeFilter ?? route('admin.spj.spmgu');
    $judul       = $judul ?? 'Daftar SPJ Tahap SPMGU';

    /* Tombol "Cetak Semua" (rekap gabungan semua bagian) hanya tampil kalau yang
       muncul lebih dari satu bagian (sisi admin). Untuk pengguna satu bagian tombol
       ini disembunyikan karena hasilnya sama dengan "Cetak Bagian".
       Controller boleh mengirim $tampilCetakSemua (true/false) untuk memaksa. */
    $tampilCetakSemua = $tampilCetakSemua ?? (count($grouped) > 1);

    /* Isi KOP SURAT pada detail & cetak. Ganti sesuai instansi. */
    $kopInstansi = 'SEKRETARIAT DAERAH';
    $kopDaerah   = 'KABUPATEN TEGAL';
    $kopAlamat   = 'Jl. Dr. Soetomo No. 1 Slawi, Kabupaten Tegal, Jawa Tengah, Kode Pos 52417';
    $kopJudul    = 'LAPORAN PERTANGGUNGJAWABAN UANG PERSEDIAAN';

    /* LOGO KOP: taruh file logo di public/assets/images/logo_setda.png
       (sama dengan logo di sidebar). Kalau mau logo lain, ganti path-nya.
       Kosongkan ('') kalau kop tidak memakai logo. */
    $kopLogo = asset('assets/images/logo_setda.png');

    /* Data KOP untuk JavaScript. Disiapkan di sini (bukan langsung di dalam @json)
       karena directive @json di Blade memecah isinya berdasarkan tanda koma,
       sehingga array multi-baris di dalam @json merusak hasil kompilasi. */
    $kopData = [
        'instansi' => $kopInstansi,
        'daerah'   => $kopDaerah,
        'alamat'   => $kopAlamat,
        'judul'    => $kopJudul,
        'logo'     => $kopLogo,
    ];

    /* ---------------- GU (GANTI UANG) ----------------
       Dikirim dari SpjController@dataSpmgu: $gus, $guBerikutnya, $bolehGu, $up.
       Default dipasang supaya halaman tetap aman kalau tidak dikirim.
       Hanya admin ($bolehGu = true) yang bisa membuat/mengubah GU.
       User bagian hanya melihat badge GU pada SPJ-nya. */
    $gus          = isset($gus) ? collect($gus) : collect();
    $bolehGu      = $bolehGu ?? false;
    $up           = $up ?? null;
    $guBerikutnya = $guBerikutnya ?? 1;
    $guMap        = $gus->keyBy('id');
    $statusGuDraft = \App\Models\Gu::STATUS_DRAFT;

    /* RIWAYAT GU (khusus admin): dikirim controller sebagai $riwayat.
       Kalau tidak dikirim, diambil di sini (tahun berjalan, 100 terbaru)
       supaya SpjController tidak perlu diubah. */
    if ($bolehGu && ! isset($riwayat)) {
        $riwayat = \App\Models\GuRiwayat::with('user')
            ->where('tahun', now()->year)
            ->latest()
            ->limit(100)
            ->get();
    }

    /* RIWAYAT ISI ULANG KAS UP (khusus admin): tahun berjalan, 100 terbaru */
    $isiUlangList = collect();
    if ($bolehGu) {
        $isiUlangList = \App\Models\UpIsiUlang::with('user')
            ->where('tahun', now()->year)
            ->latest()
            ->limit(100)
            ->get();
    }

    $labelAksiRiwayat = [
        'dibuat'    => 'GU dibuat',
        'tambah'    => 'Tambah SPJ',
        'keluar'    => 'SPJ dikeluarkan',
        'diajukan'  => 'Diajukan',
        'sp2d_cair' => 'SP2D cair',
        'dihapus'   => 'GU dihapus',
    ];

    $labelGu = function ($gu) {
        return 'GU ke-' . $gu->nomor_urut . ' / ' . $gu->tahun;
    };

    /* nilai status "SP2D cair" diambil dari konstanta model (sama dengan yang dipakai UangPersediaanService) */
    $statusGuCair = \App\Models\Gu::STATUS_SP2D_CAIR;

    $labelStatusGu = function ($status) use ($statusGuDraft, $statusGuCair) {
        if ($status === $statusGuDraft) {
            return 'Draft';
        }
        if ($status === $statusGuCair) {
            return 'Cair';
        }
        return ucfirst(str_replace('_', ' ', (string) $status));
    };

    /* jumlah SPJ & total anggaran per GU (dari SPJ yang tampil di halaman ini) */
    $spjPerGu = [];
    foreach ($grouped as $itemsGu) {
        foreach ($itemsGu as $itemGu) {
            $gidTmp = optional($itemGu->spj)->gu_id;
            if ($gidTmp) {
                $spjPerGu[$gidTmp]['n']     = ($spjPerGu[$gidTmp]['n'] ?? 0) + 1;
                $spjPerGu[$gidTmp]['total'] = ($spjPerGu[$gidTmp]['total'] ?? 0) + (float) $itemGu->anggaran;
            }
        }
    }

    /* total nominal SPJ per GU (satu query), dipakai sebagai isian awal "Jumlah SP2D" */
    $totalNominalGu = [];
    if ($bolehGu && $gus->isNotEmpty()) {
        $totalNominalGu = \App\Models\Spj::query()
            ->whereIn('gu_id', $gus->pluck('id')->all())
            ->selectRaw('gu_id, SUM(nominal_cair) as total')
            ->groupBy('gu_id')
            ->pluck('total', 'gu_id')
            ->all();
    }

    /* GU berstatus draft = tujuan "Masukkan ke GU yang ada" */
    $guDraft = $gus
        ->filter(function ($g) use ($statusGuDraft) { return $g->status === $statusGuDraft; })
        ->map(function ($g) use ($labelGu) { return ['id' => $g->id, 'label' => $labelGu($g)]; })
        ->values()
        ->all();

    /* hitungan untuk tab filter GU (Semua / Belum masuk GU) */
    $jmlSemua   = 0;
    $jmlBelumGu = 0;
    foreach ($grouped as $itemsTab) {
        foreach ($itemsTab as $itTab) {
            $jmlSemua++;
            if (! optional($itTab->spj)->gu_id) {
                $jmlBelumGu++;
            }
        }
    }

    /* jumlah kolom tabel (kolom centang hanya untuk admin) */
    $jmlKolom = $bolehGu ? 8 : 7;

    /* Konfigurasi GU untuk JavaScript. URL hanya dibuat untuk admin.
       Nama field form ada di 'fields' -- samakan dengan yang dibaca GuController
       kalau namanya berbeda. */
    $guCfg = [
        'bolehGu'      => (bool) $bolehGu,
        'csrf'         => csrf_token(),
        'saldo'        => (float) ($up['saldo'] ?? 0),
        'modal'        => (float) ($up['modal'] ?? 0),
        'guBerikutnya' => (int) $guBerikutnya,
        'draft'        => $guDraft,
        'url'          => $bolehGu ? [
            'store'     => route('admin.gu.store'),
            'tambah'    => route('admin.gu.tambah',    ['gu' => '__ID__']),
            'keluarkan' => route('admin.gu.keluarkan', ['gu' => '__ID__']),
            'ajukan'    => route('admin.gu.ajukan',    ['gu' => '__ID__']),
            'cairkan'   => route('admin.gu.cairkan',   ['gu' => '__ID__']),
            'destroy'   => route('admin.gu.destroy',   ['gu' => '__ID__']),
        ] : [],
        'fields'       => [
            'spj'     => 'spj_ids',
            'tanggal' => 'tanggal_cair',
            'sp2d'    => 'nomor_sp2d',
            'jumlah'  => 'jumlah_sp2d',
        ],
    ];

    /* Filter per TANGGAL atau per BULAN.
       Keduanya tetap dikirim ke controller sebagai dari_tanggal & sampai_tanggal (Y-m-d),
       jadi controller tidak perlu diubah.
       - Mode "tanggal": tanggal awal s/d tanggal akhir (akhir kosong = satu hari).
       - Mode "bulan"  : bulan awal s/d bulan akhir (akhir kosong = satu bulan).
         dari_tanggal   = tanggal 1 bulan awal
         sampai_tanggal = tanggal terakhir bulan akhir
       Parameter tambahan "mode" cuma dipakai halaman ini untuk mengingat tampilan terakhir.
       $filter['dari'] dan $filter['sampai'] berformat Y-m-d (atau null kalau filter tidak aktif). */
    $filterDari   = $filter['dari']   ?? null;
    $filterSampai = $filter['sampai'] ?? $filterDari;

    $tglId = function ($carbon) use ($namaBulanId) {
        return $carbon->day . ' ' . $namaBulanId[$carbon->month - 1] . ' ' . $carbon->year;
    };

    $bulanSingkat = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

    /* format ringkas untuk kolom tabel: 12 Okt 2026 */
    $tglSingkat = function ($carbon) use ($bulanSingkat) {
        return $carbon->day . ' ' . $bulanSingkat[$carbon->month - 1] . ' ' . $carbon->year;
    };

    $satuHari = $filterAktif && $filterDari && $filterDari === $filterSampai;

    /* Mode tampilan filter: 'bulan' hanya dipakai kalau rentangnya memang utuh per bulan
       (tanggal 1 bulan awal s/d tanggal terakhir bulan akhir). Selain itu 'tanggal'. */
    $modeAktif = 'tanggal';

    if (request('mode') === 'bulan') {
        if ($filterAktif && $filterDari) {
            $cekDari   = \Carbon\Carbon::parse($filterDari);
            $cekSampai = \Carbon\Carbon::parse($filterSampai);

            if ($cekDari->day === 1 && $cekSampai->toDateString() === $cekSampai->copy()->endOfMonth()->toDateString()) {
                $modeAktif = 'bulan';
            }
        } else {
            $modeAktif = 'bulan';
        }
    }

    /* Nama kolom di tabel SPJ (relasi $item->spj). Ganti kalau beda. */
    $kolomTanggalCair  = 'dicairkan_at';   // kapan SPJ dicairkan
    $kolomTanggalSpmgu = 'dicairkan_at';   // tahap SPMGU = status 'cair', jadi tanggal masuknya = tanggal cair (diisi admin di cairkan())

    /* Zona waktu: nilai di database dibaca sebagai zona waktu aplikasi (config/app.php),
       lalu ditampilkan dalam WIB. Kalau kolom hanya berisi tanggal (tanpa jam),
       tidak dikonversi supaya tanggalnya tidak bergeser. */
    $zonaApp    = config('app.timezone', 'UTC');
    $zonaTampil = 'Asia/Jakarta';

    $ambilTanggal = function ($item, $kolom) use ($zonaApp, $zonaTampil) {
        $nilai = optional($item->spj)->{$kolom};

        if (! $nilai) {
            return null;
        }

        $c = $nilai instanceof \Carbon\CarbonInterface
            ? \Carbon\Carbon::instance($nilai)
            : \Carbon\Carbon::parse($nilai, $zonaApp);

        if ($c->format('H:i:s') === '00:00:00') {
            return $c;
        }

        return $c->setTimezone($zonaTampil);
    };

    $adaJam     = function ($c) { return $c->format('H:i') !== '00:00'; };
    $jamTampil  = function ($c) { return $c->format('H:i') . ' WIB'; };
    $tglLengkap = function ($c) use ($tglId, $adaJam, $jamTampil) {
        return $tglId($c) . ($adaJam($c) ? ', ' . $jamTampil($c) : '');
    };

    $tanggalCair  = function ($item) use ($ambilTanggal, $kolomTanggalCair)  { return $ambilTanggal($item, $kolomTanggalCair); };
    $tanggalSpmgu = function ($item) use ($ambilTanggal, $kolomTanggalSpmgu) { return $ambilTanggal($item, $kolomTanggalSpmgu); };

    /* jumlah SPJ per bulan cair, kuncinya 'Y-m' (untuk rincian kalau periode melewati beberapa bulan) */
    $jumlahPerBulan = [];
    foreach ($grouped as $items) {
        foreach ($items as $item) {
            $cair = $tanggalCair($item);
            if (! $cair) {
                continue;
            }
            $idSpj = optional($item->spj)->getKey() ?? spl_object_id($item);
            $jumlahPerBulan[$cair->format('Y-m')][$idSpj] = true;
        }
    }
    $jumlahPerBulan = array_map('count', $jumlahPerBulan);

    /* Rincian belanja per SPJ untuk popup detail & cetak.
       Satu kali query untuk semua SPJ yang tampil (tidak N+1).
       Struktur: [spj_id => [ {kode_kegiatan, nama_kegiatan, kode_sub, nama_sub, rows:[...]}, ... ]] */
    $idSpjSemua = [];
    foreach ($grouped as $items) {
        foreach ($items as $item) {
            $idTmp = optional($item->spj)->getKey();
            if ($idTmp) {
                $idSpjSemua[$idTmp] = $idTmp;
            }
        }
    }

    $rincianPerSpj = [];

    if (! empty($idSpjSemua)) {
        $rabsSemua = \App\Models\Rab::query()
            ->whereIn('spj_id', array_values($idSpjSemua))
            ->with(['details' => function ($q) {
                $q->orderBy('id');
            }])
            ->orderBy('id')
            ->get();

        $subMap = \App\Models\SubKegiatan::query()
            ->with('kegiatan')
            ->whereIn('id', $rabsSemua->pluck('sub_kegiatan_id')->filter()->unique()->values())
            ->get()
            ->keyBy('id');

        foreach ($rabsSemua as $rabTmp) {
            $subTmp = $subMap->get($rabTmp->sub_kegiatan_id);

            $rincianPerSpj[$rabTmp->spj_id][] = [
                'kode_kegiatan' => optional(optional($subTmp)->kegiatan)->kode_rekening ?: '-',
                'nama_kegiatan' => optional(optional($subTmp)->kegiatan)->nama_kegiatan ?: '-',
                'kode_sub'      => optional($subTmp)->kode ?: '-',
                'nama_sub'      => optional($subTmp)->nama ?: '-',
                'rows'          => $rabTmp->details->map(function ($d) {
                    return [
                        'kode'       => $d->kode_rekening ?: '-',
                        'uraian'     => $d->uraian,
                        'anggaran'   => (float) $d->anggaran,
                        'periode'    => (float) $d->jumlah_spj_periode_ini,
                        'akumulasi'  => (float) $d->akumulasi_spj_sebelumnya,
                        'sisa'       => (float) $d->sisa_anggaran,
                    ];
                })->values()->all(),
            ];
        }
    }

    /* label periode (dipakai di info hasil & judul cetak rekap) + kata penghubung ("pada bulan / tanggal / periode") */
    if ($filterAktif && $filterDari) {
        $cDari   = \Carbon\Carbon::parse($filterDari);
        $cSampai = \Carbon\Carbon::parse($filterSampai);

        if ($modeAktif === 'bulan') {
            $labelBulanAwal  = $namaBulanId[$cDari->month - 1] . ' ' . $cDari->year;
            $labelBulanAkhir = $namaBulanId[$cSampai->month - 1] . ' ' . $cSampai->year;

            if ($labelBulanAwal === $labelBulanAkhir) {
                $labelPeriode = $labelBulanAwal;
                $kataPeriode  = 'bulan';
            } else {
                $labelPeriode = $labelBulanAwal . ' s/d ' . $labelBulanAkhir;
                $kataPeriode  = 'periode';
            }
        } elseif ($satuHari) {
            $labelPeriode = $tglId($cDari);
            $kataPeriode  = 'tanggal';
        } else {
            $labelPeriode = $tglId($cDari) . ' s/d ' . $tglId($cSampai);
            $kataPeriode  = 'periode';
        }
    } else {
        $labelPeriode = 'Semua periode';
        $kataPeriode  = 'periode';
    }
@endphp

<style>

/* =========================================================
   GENERAL
========================================================= */

.spmgu-wrapper {
    padding: 28px 30px;
    max-width: 1500px;
    margin: 0 auto;
}

.spmgu-title {
    font-size: 24px;
    font-weight: 700;
    color: #212529;
    margin: 0;
}


/* =========================================================
   CARD TOTAL ANGGARAN
========================================================= */

.spmgu-total-card {
    position: relative;
    overflow: hidden;
    min-width: 260px;
    padding: 16px 22px;
    border-radius: 14px;
    background: #185fa5;
    color: #fff;
    box-shadow: 0 5px 18px rgba(24, 95, 165, .25);
    text-align: left;
}

.spmgu-total-card::after {
    content: "";
    position: absolute;
    width: 100px;
    height: 100px;
    right: -26px;
    top: -34px;
    border-radius: 50%;
    background: rgba(255, 255, 255, .12);
}

.spmgu-total-label {
    position: relative;
    z-index: 1;
    font-size: 12px;
    font-weight: 600;
    color: #b5d4f4;
    margin-bottom: 2px;
}

.spmgu-total-value {
    position: relative;
    z-index: 1;
    font-size: 22px;
    font-weight: 700;
    line-height: 1.2;
}


/* =========================================================
   FILTER PERIODE (mode Per Tanggal / Per Bulan)
========================================================= */

.spmgu-filter {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: 12px;
    margin-bottom: 18px;
}

.spmgu-filter-group {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 7px;
}

.spmgu-filter-top {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
}

.spmgu-filter-label {
    font-size: 13px;
    font-weight: 600;
    color: #6b7280;
}

/* TOGGLE MODE */

.spmgu-mode {
    display: inline-flex;
    gap: 2px;
    padding: 3px;
    border-radius: 10px;
    background: #f1f5f9;
}

.spmgu-mode button {
    height: 30px;
    padding: 0 14px;
    border: none;
    border-radius: 8px;
    background: transparent;
    color: #64748b;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: background .15s ease, color .15s ease;
}

.spmgu-mode button:hover {
    color: #185fa5;
}

.spmgu-mode button.is-on {
    background: #fff;
    color: #185fa5;
    box-shadow: 0 1px 3px rgba(15, 23, 42, .12);
}

.spmgu-filter .btn-filter {
    height: 44px;
    padding: 0 24px;
    border: none;
    border-radius: 10px;
    background: #185fa5;
    color: #fff;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.spmgu-filter .btn-filter:hover {
    background: #0c447c;
}

.spmgu-filter .btn-reset {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 44px;
    padding: 0 20px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #fff;
    color: #555;
    font-size: 13px;
    text-decoration: none;
}

.spmgu-filter .btn-reset:hover {
    background: #f4f7fa;
}

.spmgu-filter-help {
    margin: -8px 0 16px;
    font-size: 12px;
    color: #64748b;
}

.spmgu-filter-help.is-error {
    color: #dc2626;
}

.spmgu-filter-help:empty {
    display: none;
}


/* FIELD PERIODE */

.spmgu-periode-row {
    display: flex;
    align-items: center;
    gap: 10px;
}

.spmgu-periode-row[hidden] {
    display: none;
}

.spmgu-periode-wrap {
    position: relative;
}

.spmgu-periode-sep {
    width: 12px;
    text-align: center;
    font-size: 18px;
    color: #94a3b8;
}

.spmgu-periode-field {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 210px;
    height: 44px;
    padding: 0 14px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #f8fafc;
    color: #475569;
    font-size: 15px;
    text-align: left;
    cursor: pointer;
    transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
}

.spmgu-periode-field:hover {
    border-color: #cbd5e1;
}

.spmgu-periode-field:focus-visible,
.spmgu-periode-field[aria-expanded="true"] {
    outline: none;
    background: #fff;
    border-color: #185fa5;
    box-shadow: 0 0 0 3px rgba(24, 95, 165, .12);
}

.spmgu-periode-field i {
    color: #94a3b8;
    font-size: 14px;
}

.spmgu-periode-text {
    flex: 1;
    white-space: nowrap;
}

.spmgu-periode-text.is-placeholder {
    color: #94a3b8;
}


/* POPUP KALENDER TANGGAL */

.spmgu-pop {
    position: absolute;
    top: calc(100% + 6px);
    left: 0;
    z-index: 30;
    display: none;
    width: 280px;
    padding: 12px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 10px 30px rgba(15, 23, 42, .14);
}

.spmgu-pop.is-open {
    display: block;
}

.spmgu-cal-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 30px;
    margin-bottom: 8px;
    font-size: 14px;
    font-weight: 700;
    color: #212529;
}

.spmgu-cal-title {
    flex: 1;
    text-align: center;
}

.spmgu-pop-nav {
    width: 28px;
    height: 28px;
    padding: 0;
    border: none;
    border-radius: 50%;
    background: transparent;
    color: #64748b;
    font-size: 12px;
    cursor: pointer;
}

.spmgu-pop-nav:hover {
    background: #f1f5f9;
}

.spmgu-cal-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 2px;
}

.spmgu-cal-dow {
    height: 26px;
    line-height: 26px;
    text-align: center;
    font-size: 11px;
    font-weight: 600;
    color: #94a3b8;
}

.spmgu-day {
    height: 34px;
    padding: 0;
    border: none;
    border-radius: 8px;
    background: transparent;
    color: #334155;
    font-size: 13px;
    cursor: pointer;
}

.spmgu-day:hover {
    background: #f1f5f9;
}

.spmgu-day.is-today {
    box-shadow: inset 0 0 0 1px #94a3b8;
}

.spmgu-day.is-in {
    background: #e6f1fb;
    color: #185fa5;
    border-radius: 0;
}

.spmgu-day.is-edge,
.spmgu-day.is-edge:hover {
    background: #185fa5;
    color: #fff;
    border-radius: 8px;
}

.spmgu-pop-clear {
    width: 100%;
    height: 30px;
    margin-top: 8px;
    border: none;
    border-radius: 8px;
    background: transparent;
    color: #64748b;
    font-size: 12px;
    cursor: pointer;
}

.spmgu-pop-clear:hover {
    background: #f1f5f9;
}


/* POPUP PILIH BULAN */

.spmgu-month-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 6px;
}

.spmgu-mon {
    height: 40px;
    padding: 0;
    border: none;
    border-radius: 8px;
    background: transparent;
    color: #334155;
    font-size: 13px;
    cursor: pointer;
}

.spmgu-mon:hover {
    background: #f1f5f9;
}

.spmgu-mon.is-today {
    box-shadow: inset 0 0 0 1px #94a3b8;
}

.spmgu-mon.is-in {
    background: #e6f1fb;
    color: #185fa5;
}

.spmgu-mon.is-edge,
.spmgu-mon.is-edge:hover {
    background: #185fa5;
    color: #fff;
}


/* INFO HASIL PENCARIAN PERIODE */

.spmgu-result {
    position: relative;
    margin-bottom: 18px;
    padding: 16px 20px 16px 24px;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 2px 10px rgba(15, 23, 42, .04);
    overflow: hidden;
}

.spmgu-result::before {
    content: "";
    position: absolute;
    top: 0;
    bottom: 0;
    left: 0;
    width: 4px;
    background: #22c55e;
}

.spmgu-result.is-empty::before {
    background: #f59e0b;
}

.spmgu-result-head {
    display: flex;
    align-items: center;
    gap: 14px;
}

.spmgu-result-icon {
    flex: none;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: #dcfce7;
    color: #16a34a;
    font-size: 17px;
}

.spmgu-result.is-empty .spmgu-result-icon {
    background: #fef3c7;
    color: #d97706;
}

.spmgu-result-text {
    flex: 1;
    min-width: 0;
}

.spmgu-result-title {
    font-size: 15px;
    font-weight: 700;
    line-height: 1.3;
    color: #0f172a;
}

.spmgu-result-sub {
    margin-top: 2px;
    font-size: 13px;
    color: #64748b;
}

.spmgu-result-sub strong {
    font-weight: 600;
    color: #334155;
}

.spmgu-result-count {
    flex: none;
    min-width: 64px;
    padding: 6px 14px;
    border-radius: 10px;
    background: #f0fdf4;
    color: #166534;
    text-align: center;
    line-height: 1.2;
}

.spmgu-result-count b {
    display: block;
    font-size: 20px;
    font-weight: 700;
}

.spmgu-result-count span {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: #16a34a;
}

.spmgu-bulan-detail {
    display: grid;
    grid-template-columns: max-content 1fr;
    align-items: center;
    gap: 12px 20px;
    margin-top: 14px;
    padding-top: 14px;
    border-top: 1px dashed #e2e8f0;
}

.spmgu-bulan-lbl {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 600;
    color: #475569;
}

.spmgu-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #22c55e;
}

.spmgu-dot.is-kosong {
    background: #cbd5e1;
}

.spmgu-bulan-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.spmgu-chip {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 500;
    white-space: nowrap;
}

.spmgu-chip.is-ada {
    padding-right: 4px;
    background: #f0fdf4;
    color: #166534;
}

.spmgu-chip.is-kosong {
    background: #f1f5f9;
    color: #475569;
}

.spmgu-chip-n {
    padding: 1px 9px;
    border-radius: 20px;
    background: #16a34a;
    color: #fff;
    font-size: 11px;
    font-style: normal;
    font-weight: 600;
}


/* =========================================================
   BAR CETAK TERPILIH (cetak global)
========================================================= */

.spmgu-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 14px;
    padding: 12px 18px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 2px 10px rgba(15, 23, 42, .04);
}

.spmgu-toolbar-info {
    font-size: 13px;
    color: #64748b;
}

.spmgu-toolbar-info strong {
    font-weight: 700;
    color: #185fa5;
}

.spmgu-btn-cetak-semua {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 38px;
    padding: 0 18px;
    border: none;
    border-radius: 9px;
    background: #185fa5;
    color: #fff;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.spmgu-btn-cetak-semua:hover {
    background: #0c447c;
}

.spmgu-btn-cetak-semua:disabled {
    opacity: .45;
    cursor: not-allowed;
}


/* =========================================================
   PANEL UANG PERSEDIAAN (UP)  (khusus admin)
========================================================= */

.spmgu-up {
    display: flex;
    align-items: stretch;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 14px;
}

.spmgu-up-card {
    flex: 1 1 200px;
    padding: 14px 18px;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 2px 10px rgba(15, 23, 42, .04);
}

.spmgu-up-label {
    font-size: 12px;
    font-weight: 600;
    color: #64748b;
}

.spmgu-up-value {
    margin-top: 2px;
    font-size: 20px;
    font-weight: 700;
    color: #185fa5;
}

.spmgu-up-form {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 8px;
}

.spmgu-up-form input {
    flex: 1;
    min-width: 0;
    height: 34px;
    padding: 0 10px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 13px;
}

.spmgu-up-form button {
    height: 34px;
    padding: 0 14px;
    border: none;
    border-radius: 8px;
    background: #185fa5;
    color: #fff;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.spmgu-up-form button:hover {
    background: #0c447c;
}


/* =========================================================
   GU: TAB FILTER, BANNER, BADGE, BAR BUNDEL
========================================================= */

.gu-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 14px;
}

.gu-tab {
    height: 32px;
    padding: 0 14px;
    border: 1px solid #e2e8f0;
    border-radius: 20px;
    background: #fff;
    color: #334155;
    font-size: 12px;
    cursor: pointer;
}

.gu-tab:hover {
    border-color: #b5d4f4;
}

.gu-tab.is-on {
    background: #185fa5;
    border-color: #185fa5;
    color: #fff;
    font-weight: 600;
}

.gu-banner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 14px;
    padding: 12px 18px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #fff;
    font-size: 13px;
    color: #334155;
}

.gu-banner[hidden] {
    display: none;
}

.gu-banner-aksi {
    display: flex;
    gap: 8px;
}

.gu-btn-primer {
    height: 34px;
    padding: 0 16px;
    border: none;
    border-radius: 8px;
    background: #185fa5;
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.gu-btn-primer:hover {
    background: #0c447c;
}

.gu-btn-bahaya {
    height: 34px;
    padding: 0 14px;
    border: 1px solid #fecaca;
    border-radius: 8px;
    background: #fff;
    color: #dc2626;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.gu-btn-bahaya:hover {
    background: #dc2626;
    color: #fff;
}

.spmgu-gu-badge {
    display: inline-flex;
    align-items: center;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.spmgu-gu-badge.is-belum {
    background: #eef1f5;
    color: #64748b;
}

.spmgu-gu-badge.is-akan,
.spmgu-gu-badge.is-draft {
    background: #fef3c7;
    color: #b45309;
}

.spmgu-gu-badge.is-proses {
    background: #e6f1fb;
    color: #185fa5;
}

.spmgu-gu-badge.is-cair {
    background: #e3f8ec;
    color: #18844a;
}

.spmgu-gu-field {
    display: block;
    width: 100%;
    height: 38px;
    margin-top: 10px;
    padding: 0 12px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 13px;
}

.gu-bar {
    position: sticky;
    bottom: 12px;
    z-index: 20;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 18px;
    padding: 14px 20px;
    border-radius: 12px;
    background: #0f2d52;
    color: #fff;
    box-shadow: 0 8px 24px rgba(15, 45, 82, .28);
}

.gu-bar-utama {
    font-size: 13px;
    font-weight: 700;
}

.gu-bar-utama.is-hint {
    font-weight: 400;
}

.gu-bar-sub {
    margin-top: 2px;
    font-size: 11px;
    color: #b5d4f4;
}

.gu-bar-sub[hidden],
.gu-bar-aksi[hidden] {
    display: none;
}

.gu-bar-aksi {
    display: flex;
    align-items: center;
    gap: 10px;
}

.gu-bar-aksi select {
    height: 36px;
    padding: 0 12px;
    border: 1px solid #7f9cc0;
    border-radius: 8px;
    background: transparent;
    color: #fff;
    font-size: 12px;
}

.gu-bar-aksi select option {
    color: #111;
}

.gu-bar-buat {
    height: 36px;
    padding: 0 18px;
    border: none;
    border-radius: 8px;
    background: #f59e0b;
    color: #1f1300;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.gu-bar-buat:hover {
    background: #d98a06;
}

.gu-bar.is-minus {
    background: #7f1d1d;
}

.gu-bar.is-minus .gu-bar-utama {
    font-weight: 700;
}

.spmgu-up-minus {
    margin-top: 4px;
    font-size: 11px;
    font-weight: 600;
    color: #dc2626;
}

.spmgu-table tbody tr.spmgu-total th {
    padding: 15px 12px;
    background: #0f2d52;
    color: #fff;
    font-size: 14px;
    font-weight: 700;
    border: none;
}

.spmgu-table tbody tr.spmgu-total th.spmgu-subtotal-label {
    text-align: right;
}

.spmgu-table tbody tr.spmgu-total th.spmgu-subtotal-value {
    text-align: right;
    white-space: nowrap;
    color: #fff;
}

.spmgu-total-n {
    margin-left: 6px;
    font-size: 12px;
    font-weight: 400;
    color: #b5d4f4;
}


/* =========================================================
   CARD TABEL
========================================================= */

.spmgu-card {
    background: #fff;
    border: 1px solid #edf0f3;
    border-radius: 14px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, .05);
    overflow: hidden;
}

.spmgu-table-wrapper {
    overflow-x: auto;
}

.spmgu-table {
    width: 100%;
    min-width: 1040px;
    border-collapse: collapse;
    font-size: 13px;
}


/* HEADER */

.spmgu-table thead th {
    background: #185fa5;
    color: #fff;
    font-weight: 600;
    padding: 14px 12px;
    border: none;
    white-space: nowrap;
}


/* BARIS */

.spmgu-table tbody td {
    padding: 13px 12px;
    border-bottom: 1px solid #edf0f3;
    color: #333;
    vertical-align: middle;
}

.spmgu-table tbody tr.spmgu-row {
    transition: .15s ease;
}

.spmgu-table tbody tr.spmgu-row:hover {
    background: #f6faff;
}

.spmgu-table tbody tr.spmgu-row.is-terkunci td {
    background: #f8fafc;
    color: #64748b;
}

.spmgu-table tbody tr.spmgu-row.is-terkunci .spmgu-kode {
    color: #7c93ad;
}

.spmgu-table tbody tr.spmgu-row.is-dipilih td {
    background: #eaf2fc;
}

.spmgu-no {
    width: 50px;
    text-align: center;
    color: #8a8f98;
}

.spmgu-kode {
    width: 160px;
    font-weight: 700;
    color: #185fa5;
    white-space: nowrap;
}

.spmgu-status {
    width: 160px;
    text-align: center;
}

.spmgu-anggaran {
    width: 190px;
    text-align: right;
    font-weight: 600;
    white-space: nowrap;
}

.spmgu-aksi {
    width: 160px;
    text-align: center;
    white-space: nowrap;
}


/* KOTAK CENTANG */

.spmgu-cek-col {
    width: 44px;
    text-align: center;
}

.spmgu-cek {
    width: 16px;
    height: 16px;
    margin: 0;
    cursor: pointer;
    accent-color: #185fa5;
    vertical-align: middle;
}

.spmgu-cek:disabled {
    cursor: not-allowed;
}


/* NAMA BAGIAN (PRK, dll) */

.spmgu-group td {
    background: #e6f1fb;
    color: #0c447c;
    font-weight: 700;
    padding: 11px 14px !important;
    border-left: 4px solid #185fa5;
}

.spmgu-group-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}

.spmgu-group-nama {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    margin: 0;
    cursor: pointer;
}

.spmgu-btn-bagian {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 30px;
    padding: 0 14px;
    border: 1px solid #b5d4f4;
    border-radius: 8px;
    background: #fff;
    color: #185fa5;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: .15s ease;
}

.spmgu-btn-bagian:hover {
    background: #185fa5;
    border-color: #185fa5;
    color: #fff;
}

.spmgu-btn-bagian:disabled {
    opacity: .45;
    cursor: not-allowed;
}

.spmgu-btn-bagian:disabled:hover {
    background: #fff;
    border-color: #b5d4f4;
    color: #185fa5;
}


/* SUBTOTAL */

.spmgu-subtotal th {
    background: #f4f7fa;
    padding: 14px 12px;
    font-weight: 700;
    border-bottom: 1px solid #edf0f3;
}

.spmgu-subtotal th.spmgu-subtotal-label {
    text-align: right;
    color: #444;
}

.spmgu-subtotal th.spmgu-subtotal-value {
    text-align: right;
    color: #185fa5;
    white-space: nowrap;
}


/* TANGGAL MASUK SPMGU (ikon kalender + jam WIB) */

.spmgu-tgl {
    width: 150px;
    text-align: center;
    color: #475569;
    white-space: nowrap;
}

.spmgu-tgl-tanggal {
    font-weight: 600;
    color: #334155;
}

.spmgu-tgl-tanggal i {
    margin-right: 4px;
    color: #94a3b8;
    font-size: 12px;
}

.spmgu-tgl-jam {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    margin-top: 3px;
    font-size: 12px;
    color: #64748b;
}

.spmgu-tgl-jam svg {
    width: 12px;
    height: 12px;
    stroke: #94a3b8;
}


/* AKSI */

.spmgu-btn-aksi {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    padding: 0;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #fff;
    color: #185fa5;
    font-size: 13px;
    cursor: pointer;
    transition: .15s ease;
}

.spmgu-btn-aksi:hover {
    background: #e6f1fb;
    border-color: #b5d4f4;
}


/* KOSONG */

.spmgu-empty {
    text-align: center;
    padding: 45px 15px !important;
    color: #8a8f98 !important;
}

.spmgu-empty i {
    display: block;
    font-size: 35px;
    margin-bottom: 10px;
}


/* =========================================================
   MODAL DETAIL SPJ
========================================================= */

.spmgu-modal {
    position: fixed;
    inset: 0;
    z-index: 1050;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(15, 23, 42, .45);
}

.spmgu-modal.is-open {
    display: flex;
}

.spmgu-modal-box {
    width: 100%;
    max-width: 1020px;
    max-height: 92vh;
    overflow-y: auto;
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 20px 50px rgba(15, 23, 42, .25);
}

.spmgu-modal-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px;
    border-bottom: 1px solid #edf0f3;
}

.spmgu-modal-head h5 {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #212529;
}

.spmgu-modal-x {
    width: 30px;
    height: 30px;
    border: none;
    border-radius: 50%;
    background: transparent;
    color: #64748b;
    font-size: 20px;
    line-height: 1;
    cursor: pointer;
}

.spmgu-modal-x:hover {
    background: #f1f5f9;
}

.spmgu-modal-body {
    padding: 16px 22px 4px;
}

.spmgu-detail-row {
    display: grid;
    grid-template-columns: 170px 1fr;
    gap: 12px;
    padding: 8px 0;
    border-bottom: 1px dashed #e2e8f0;
    font-size: 13px;
}

.spmgu-detail-row:last-child {
    border-bottom: none;
}

.spmgu-detail-row dt {
    font-weight: 600;
    color: #64748b;
}

.spmgu-detail-row dd {
    margin: 0;
    color: #212529;
    word-break: break-word;
}

.spmgu-modal-foot {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 14px 20px 18px;
}

.spmgu-modal-foot button {
    height: 38px;
    padding: 0 18px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.spmgu-modal-foot .btn-tutup {
    border: 1px solid #e2e8f0;
    background: #fff;
    color: #555;
}


/* KOP SURAT (di popup detail) */

.spmgu-kop {
    padding-bottom: 10px;
    margin-bottom: 14px;
    border-bottom: 3px double #334155;
    text-align: center;
}

.spmgu-kop-head {
    display: flex;
    align-items: center;
    gap: 14px;
}

.spmgu-kop-logo {
    flex: none;
    width: 72px;
    height: 72px;
    object-fit: contain;
}

.spmgu-kop-spacer {
    flex: none;
    width: 72px;
}

.spmgu-kop-teks {
    flex: 1;
    min-width: 0;
    text-align: center;
}

.spmgu-kop-instansi {
    font-size: 17px;
    font-weight: 700;
    letter-spacing: .02em;
    line-height: 1.25;
    color: #0f172a;
}

.spmgu-kop-alamat {
    margin-top: 4px;
    font-size: 12px;
    color: #64748b;
}

.spmgu-kop-judul {
    margin-top: 10px;
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
}

.spmgu-kop-sub {
    margin-top: 2px;
    font-size: 12px;
    color: #475569;
}


/* TABEL RINCIAN BELANJA (di popup detail) */

.spmgu-rinci-judul {
    margin: 16px 0 8px;
    font-size: 13px;
    font-weight: 700;
    color: #0c447c;
}

.spmgu-rinci-wrap {
    overflow-x: auto;
    margin-bottom: 10px;
}

.spmgu-rinci {
    width: 100%;
    min-width: 760px;
    border-collapse: collapse;
    font-size: 12px;
}

.spmgu-rinci th {
    padding: 9px 8px;
    border: 1px solid #b5d4f4;
    background: #185fa5;
    color: #fff;
    font-weight: 600;
    text-align: center;
    vertical-align: middle;
}

.spmgu-rinci td {
    padding: 8px;
    border: 1px solid #e2e8f0;
    color: #334155;
    vertical-align: top;
}

.spmgu-rinci td.num {
    text-align: right;
    white-space: nowrap;
}

.spmgu-rinci td.kode {
    white-space: nowrap;
    font-weight: 600;
    color: #185fa5;
}

.spmgu-rinci tr.grup td {
    background: #e6f1fb;
    color: #0c447c;
    font-weight: 700;
}

.spmgu-rinci tr.total td {
    background: #f4f7fa;
    font-weight: 700;
    color: #0f172a;
}

.spmgu-rinci-kosong {
    padding: 16px;
    border: 1px dashed #cbd5e1;
    border-radius: 10px;
    text-align: center;
    font-size: 12px;
    color: #94a3b8;
}


/* =========================================================
   DIALOG PILIH SPJ (muncul setelah klik Cetak Semua / Cetak Bagian)
========================================================= */

.spmgu-pilih-box {
    max-width: 680px;
}

.spmgu-pilih-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
    padding: 12px 20px;
    border-bottom: 1px solid #edf0f3;
    background: #f8fafc;
    font-size: 13px;
}

.spmgu-pilih-all {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin: 0;
    font-weight: 600;
    color: #334155;
    cursor: pointer;
}

.spmgu-pilih-info {
    color: #64748b;
}

.spmgu-pilih-list {
    max-height: 50vh;
    overflow-y: auto;
    padding: 6px 20px;
}

.spmgu-pilih-grup {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 10px 0 2px;
    padding: 8px 10px;
    border-radius: 8px;
    background: #e6f1fb;
    color: #0c447c;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.spmgu-pilih-item {
    display: grid;
    grid-template-columns: 20px 130px 1fr auto;
    align-items: center;
    gap: 10px;
    margin: 0;
    padding: 9px 4px;
    border-bottom: 1px dashed #e2e8f0;
    font-size: 13px;
    cursor: pointer;
}

.spmgu-pilih-item:hover {
    background: #f6faff;
}

.spmgu-pilih-kode {
    font-weight: 700;
    color: #185fa5;
    white-space: nowrap;
}

.spmgu-pilih-nama {
    color: #334155;
}

.spmgu-pilih-ang {
    font-weight: 600;
    color: #475569;
    white-space: nowrap;
}

.spmgu-modal-foot .btn-cetak {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border: none;
    background: #185fa5;
    color: #fff;
}

.spmgu-modal-foot .btn-cetak:hover {
    background: #0c447c;
}

.spmgu-modal-foot .btn-cetak:disabled {
    opacity: .45;
    cursor: not-allowed;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 768px) {

    .spmgu-wrapper {
        padding: 20px 15px;
    }

    .spmgu-title {
        font-size: 20px;
    }

    .spmgu-total-card {
        width: 100%;
    }

    .spmgu-total-value {
        font-size: 20px;
    }

    .spmgu-filter .btn-filter,
    .spmgu-filter .btn-reset {
        width: 100%;
        justify-content: center;
        text-align: center;
        margin-left: 0;
    }

    .spmgu-filter-group {
        width: 100%;
    }

    .spmgu-periode-row {
        width: 100%;
    }

    .spmgu-periode-wrap {
        flex: 1;
        min-width: 0;
    }

    .spmgu-periode-field {
        width: 100%;
        padding: 0 10px;
    }

    .spmgu-pop {
        width: min(280px, calc(100vw - 40px));
    }

    .spmgu-periode-wrap--akhir .spmgu-pop {
        left: auto;
        right: 0;
    }

    .spmgu-result {
        padding: 14px 14px 14px 20px;
    }

    .spmgu-bulan-detail {
        grid-template-columns: 1fr;
        gap: 8px;
    }

    .spmgu-bulan-chips {
        margin-bottom: 6px;
    }

    .spmgu-toolbar {
        padding: 12px 14px;
    }

    .spmgu-btn-cetak-semua {
        width: 100%;
        justify-content: center;
    }

    .spmgu-detail-row {
        grid-template-columns: 1fr;
        gap: 3px;
    }

    .spmgu-pilih-item {
        grid-template-columns: 20px 1fr auto;
    }

    .spmgu-pilih-kode {
        grid-column: 2 / 4;
    }

    .spmgu-pilih-nama {
        grid-column: 2;
    }

    .spmgu-kop-logo {
        width: 52px;
        height: 52px;
    }

    .spmgu-kop-spacer {
        width: 52px;
    }

    .spmgu-kop-instansi {
        font-size: 14px;
    }

    .gu-bar-aksi {
        width: 100%;
        flex-wrap: wrap;
    }

    .gu-bar-aksi select,
    .gu-bar-buat {
        flex: 1 1 100%;
    }
}

</style>


<div class="container-fluid spmgu-wrapper">

    {{-- =====================================================
         HEADER + TOTAL ANGGARAN
    ====================================================== --}}

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">

        <h4 class="spmgu-title">
            SPJ Tahap SPMGU Bagian {{ auth()->user()->bagian ?? 'Anda' }}
        </h4>

        <div class="spmgu-total-card">

            <div class="spmgu-total-label">
                Total Anggaran
            </div>

            <div class="spmgu-total-value">
                Rp {{ number_format($totalAnggaran, 0, ',', '.') }}
            </div>

        </div>

    </div>


    {{-- =====================================================
         FILTER PERIODE (berdasarkan tanggal cair)
         Dua pilihan:
         - Per Tanggal : tanggal awal - tanggal akhir
                         (satu hari: isi tanggal awal saja; rentang: isi keduanya)
         - Per Bulan   : bulan awal - bulan akhir
                         (satu bulan: isi bulan awal saja; rentang: isi keduanya)
                         otomatis tanggal 1 bulan awal s/d akhir bulan akhir
         Query string ke controller tetap: dari_tanggal, sampai_tanggal (Y-m-d)
         + mode (bulan / tanggal) hanya untuk mengingat tampilan.
    ====================================================== --}}

    <form method="GET" action="{{ $routeFilter }}" class="spmgu-filter" id="spmgu-filter-form" autocomplete="off">

        <div class="spmgu-filter-group" id="spmgu-filter-group">

            <div class="spmgu-filter-top">

                <span class="spmgu-filter-label">Periode</span>

                <div class="spmgu-mode" role="tablist" aria-label="Cari berdasarkan">
                    <button type="button" id="spmgu-mode-tanggal" data-mode="tanggal" role="tab"
                            class="{{ $modeAktif === 'tanggal' ? 'is-on' : '' }}"
                            aria-selected="{{ $modeAktif === 'tanggal' ? 'true' : 'false' }}">Per Tanggal</button>
                    <button type="button" id="spmgu-mode-bulan" data-mode="bulan" role="tab"
                            class="{{ $modeAktif === 'bulan' ? 'is-on' : '' }}"
                            aria-selected="{{ $modeAktif === 'bulan' ? 'true' : 'false' }}">Per Bulan</button>
                </div>

            </div>

            {{-- MODE PER TANGGAL --}}
            <div class="spmgu-periode-row" id="spmgu-row-tanggal" {{ $modeAktif === 'tanggal' ? '' : 'hidden' }}>

                <div class="spmgu-periode-wrap" id="spmgu-wrap-awal">

                    <button type="button" class="spmgu-periode-field" id="spmgu-field-awal"
                            aria-haspopup="dialog" aria-expanded="false" aria-controls="spmgu-pop-awal">
                        <i class="fa fa-calendar" aria-hidden="true"></i>
                        <span class="spmgu-periode-text" id="spmgu-text-awal"></span>
                        <i class="fa fa-chevron-down" aria-hidden="true"></i>
                    </button>

                    <div class="spmgu-pop" id="spmgu-pop-awal" role="dialog" aria-label="Pilih tanggal awal"></div>

                </div>

                <span class="spmgu-periode-sep" aria-hidden="true">-</span>

                <div class="spmgu-periode-wrap spmgu-periode-wrap--akhir" id="spmgu-wrap-akhir">

                    <button type="button" class="spmgu-periode-field" id="spmgu-field-akhir"
                            aria-haspopup="dialog" aria-expanded="false" aria-controls="spmgu-pop-akhir">
                        <i class="fa fa-calendar" aria-hidden="true"></i>
                        <span class="spmgu-periode-text" id="spmgu-text-akhir"></span>
                        <i class="fa fa-chevron-down" aria-hidden="true"></i>
                    </button>

                    <div class="spmgu-pop" id="spmgu-pop-akhir" role="dialog" aria-label="Pilih tanggal akhir"></div>

                </div>

            </div>

            {{-- MODE PER BULAN (bulan awal - bulan akhir) --}}
            <div class="spmgu-periode-row" id="spmgu-row-bulan" {{ $modeAktif === 'bulan' ? '' : 'hidden' }}>

                <div class="spmgu-periode-wrap" id="spmgu-wrap-bulanAwal">

                    <button type="button" class="spmgu-periode-field" id="spmgu-field-bulanAwal"
                            aria-haspopup="dialog" aria-expanded="false" aria-controls="spmgu-pop-bulanAwal">
                        <i class="fa fa-calendar" aria-hidden="true"></i>
                        <span class="spmgu-periode-text" id="spmgu-text-bulanAwal"></span>
                        <i class="fa fa-chevron-down" aria-hidden="true"></i>
                    </button>

                    <div class="spmgu-pop" id="spmgu-pop-bulanAwal" role="dialog" aria-label="Pilih bulan awal"></div>

                </div>

                <span class="spmgu-periode-sep" aria-hidden="true">-</span>

                <div class="spmgu-periode-wrap spmgu-periode-wrap--akhir" id="spmgu-wrap-bulanAkhir">

                    <button type="button" class="spmgu-periode-field" id="spmgu-field-bulanAkhir"
                            aria-haspopup="dialog" aria-expanded="false" aria-controls="spmgu-pop-bulanAkhir">
                        <i class="fa fa-calendar" aria-hidden="true"></i>
                        <span class="spmgu-periode-text" id="spmgu-text-bulanAkhir"></span>
                        <i class="fa fa-chevron-down" aria-hidden="true"></i>
                    </button>

                    <div class="spmgu-pop" id="spmgu-pop-bulanAkhir" role="dialog" aria-label="Pilih bulan akhir"></div>

                </div>

            </div>

        </div>

        <input type="hidden" name="mode"           id="spmgu-mode-input"     value="{{ $modeAktif }}">
        <input type="hidden" name="dari_tanggal"   id="spmgu-dari-tanggal"   value="{{ $filterDari }}">
        <input type="hidden" name="sampai_tanggal" id="spmgu-sampai-tanggal" value="{{ $filterSampai }}">

        <button type="submit" class="btn-filter">
            Filter
        </button>

        @if ($filterAktif)
            <a href="{{ $routeFilter }}" class="btn-reset">
                Reset
            </a>
        @endif

    </form>

    <div class="spmgu-filter-help" id="spmgu-help" role="alert"></div>


    @if ($filterAktif)

        @php
            $adaData = collect($grouped)->isNotEmpty();

            $totalSpj = collect($grouped)->sum(function ($items) {
                return count($items);
            });

            /* rincian per bulan, hanya kalau periodenya melewati lebih dari satu bulan */
            $rincian = [];

            if ($filterDari) {
                $kursor = \Carbon\Carbon::parse($filterDari)->startOfMonth();
                $batas  = \Carbon\Carbon::parse($filterSampai)->startOfMonth();

                while ($kursor->lte($batas)) {
                    $rincian[] = [
                        'label'  => $namaBulanId[$kursor->month - 1] . ' ' . $kursor->year,
                        'jumlah' => $jumlahPerBulan[$kursor->format('Y-m')] ?? 0,
                    ];
                    $kursor->addMonth();
                }
            }

            $bulanAda = collect($rincian)->where('jumlah', '>', 0)->values();

            /* bulan tanpa SPJ yang berurutan digabung jadi satu rentang */
            $rentangKosong = [];
            $sedang = null;

            foreach ($rincian as $r) {
                if ($r['jumlah'] === 0) {
                    if ($sedang === null) {
                        $sedang = ['dari' => $r['label'], 'sampai' => $r['label']];
                    } else {
                        $sedang['sampai'] = $r['label'];
                    }
                } elseif ($sedang !== null) {
                    $rentangKosong[] = $sedang;
                    $sedang = null;
                }
            }

            if ($sedang !== null) {
                $rentangKosong[] = $sedang;
            }

            $tampilRincian = count($rincian) > 1 && $adaData && ! empty($jumlahPerBulan);
        @endphp

        @if ($adaData)
            <div class="spmgu-result is-found" role="status">

                <div class="spmgu-result-head">

                    <div class="spmgu-result-icon">
                        <i class="fa fa-check" aria-hidden="true"></i>
                    </div>

                    <div class="spmgu-result-text">
                        <div class="spmgu-result-title">SPJ ditemukan</div>
                        <div class="spmgu-result-sub">
                            Dicairkan pada {{ $kataPeriode }} <strong>{{ $labelPeriode }}</strong>
                        </div>
                    </div>

                    <div class="spmgu-result-count">
                        <b>{{ $totalSpj }}</b>
                        <span>SPJ</span>
                    </div>

                </div>

                @if ($tampilRincian)
                    <div class="spmgu-bulan-detail">

                        <div class="spmgu-bulan-lbl">
                            <span class="spmgu-dot"></span>
                            Ada SPJ
                        </div>

                        <div class="spmgu-bulan-chips">
                            @foreach ($bulanAda as $b)
                                <span class="spmgu-chip is-ada">
                                    {{ $b['label'] }}
                                    <em class="spmgu-chip-n">{{ $b['jumlah'] }} SPJ</em>
                                </span>
                            @endforeach
                        </div>

                        @if (! empty($rentangKosong))
                            <div class="spmgu-bulan-lbl">
                                <span class="spmgu-dot is-kosong"></span>
                                Tidak ada SPJ
                            </div>

                            <div class="spmgu-bulan-chips">
                                @foreach ($rentangKosong as $r)
                                    <span class="spmgu-chip is-kosong">
                                        {{ $r['dari'] === $r['sampai'] ? $r['dari'] : $r['dari'] . ' s/d ' . $r['sampai'] }}
                                    </span>
                                @endforeach
                            </div>
                        @endif

                    </div>
                @endif

            </div>
        @else
            <div class="spmgu-result is-empty" role="status">
                <div class="spmgu-result-head">

                    <div class="spmgu-result-icon">
                        <i class="fa fa-search" aria-hidden="true"></i>
                    </div>

                    <div class="spmgu-result-text">
                        <div class="spmgu-result-title">SPJ tidak ditemukan</div>
                        <div class="spmgu-result-sub">
                            Tidak ada SPJ yang dicairkan pada {{ $kataPeriode }} <strong>{{ $labelPeriode }}</strong>
                        </div>
                    </div>

                </div>
            </div>
        @endif

    @endif


    {{-- =====================================================
         UANG PERSEDIAAN (UP) -- khusus admin
         Kartu ringkasan: Modal Awal UP, Saldo UP, GU ke berapa + form simpan Modal Awal UP.
    ====================================================== --}}

    {{-- PESAN HASIL SIMPAN (sukses / gagal / error validasi) --}}

    @if (session('success') || session('status') || session('error') || ($errors ?? null) && $errors->any())

        <div role="alert" style="margin-bottom:14px;padding:12px 18px;border-radius:10px;font-size:13px;
             {{ (session('error') || (($errors ?? null) && $errors->any())) ? 'background:#fef2f2;border:1px solid #fecaca;color:#b91c1c' : 'background:#f0fdf4;border:1px solid #bbf7d0;color:#166534' }}">

            @if (session('success') || session('status'))
                {{ session('success') ?? session('status') }}
            @endif

            @if (session('error'))
                {{ session('error') }}
            @endif

            @if (($errors ?? null) && $errors->any())
                @foreach ($errors->all() as $pesanError)
                    <div>{{ $pesanError }}</div>
                @endforeach
            @endif

        </div>

    @endif


    @if ($bolehGu)

        @php
            $modalSudahAda = (float) ($up['modal'] ?? 0) > 0;
        @endphp

        <div class="spmgu-up">

            <div class="spmgu-up-card">
                <div class="spmgu-up-label">Modal Awal Uang Persediaan</div>
                <div class="spmgu-up-value">Rp {{ number_format((float) ($up['modal'] ?? 0), 0, ',', '.') }}</div>

                @if ($modalSudahAda)

                    {{-- modal awal sudah diisi: menambah kas lewat Isi Ulang (wajib nomor SP2D) --}}
                    <div style="margin-top:10px">
                        <button type="button" class="gu-btn-primer js-isi-ulang">
                            Isi Ulang Kas UP
                        </button>
                    </div>

                    @if ((float) ($up['isi_ulang'] ?? 0) > 0)
                        <div style="margin-top:6px;font-size:11px;color:#64748b">
                            Total isi ulang tahun ini: Rp {{ number_format((float) $up['isi_ulang'], 0, ',', '.') }}
                        </div>
                    @endif

                @else

                    {{-- modal awal belum diisi: diisi sekali di awal tahun --}}
                    <form method="POST" action="{{ route('admin.up.simpan') }}" class="spmgu-up-form">
                        @csrf
                        <input type="number" name="modal" min="0" step="1" required
                               placeholder="Isi nominal modal awal UP">
                        <button type="submit">Simpan Modal Awal</button>
                    </form>

                @endif
            </div>

            <div class="spmgu-up-card">
                <div class="spmgu-up-label">Saldo Uang Persediaan</div>
                <div class="spmgu-up-value" style="{{ (float) ($up['saldo'] ?? 0) < 0 ? 'color:#dc2626' : '' }}">
                    Rp {{ number_format((float) ($up['saldo'] ?? 0), 0, ',', '.') }}
                </div>

                @if ((float) ($up['saldo'] ?? 0) < 0)
                    <div class="spmgu-up-minus">Saldo minus: SPJ tidak bisa dimasukkan ke GU.</div>
                @endif
            </div>

            <div class="spmgu-up-card">
                <div class="spmgu-up-label">Ganti Uang (GU) berjalan</div>
                <div class="spmgu-up-value">GU ke-{{ $up['gu_ke'] ?? $guBerikutnya }}</div>
            </div>

        </div>

    @endif


    {{-- =====================================================
         TAB FILTER GU (semua pengguna)
         Semua · Belum masuk GU · satu tab per GU.
         Filter berjalan di browser tanpa reload.
    ====================================================== --}}

    <div class="gu-tabs" id="gu-tabs">

        <button type="button" class="gu-tab is-on" data-f="semua">Semua · {{ $jmlSemua }}</button>
        <button type="button" class="gu-tab" data-f="belum">Belum masuk GU · {{ $jmlBelumGu }}</button>

        @foreach ($gus as $guTab)
            <button type="button" class="gu-tab" data-f="{{ $guTab->id }}">
                GU {{ $guTab->nomor_urut }} · {{ $labelStatusGu($guTab->status) }} · {{ $spjPerGu[$guTab->id]['n'] ?? 0 }}
            </button>
        @endforeach

    </div>


    {{-- BANNER PER GU (muncul saat tab GU dipilih) --}}

    @foreach ($gus as $guB)

        @php
            $bDraft = $guB->status === $statusGuDraft;
            $bCair  = $guB->status === $statusGuCair;
            $bNama  = 'GU ' . $guB->nomor_urut;
        @endphp

        <div class="gu-banner" data-banner="{{ $guB->id }}" hidden>

            <div>
                @if ($bDraft)
                    {{ $bNama }} masih Draft. Saat diajukan, total SPJ di dalamnya mengurangi saldo UP. SPJ masih bisa dikeluarkan lewat tombol di kolom Aksi.
                @elseif ($bCair)
                    {{ $bNama }} sudah SP2D cair.
                @else
                    {{ $bNama }} sudah diajukan. SPJ masih bisa dikeluarkan lewat kolom Aksi (saldo UP ikut bertambah). Input nomor SP2D dan jumlahnya saat dana cair untuk menambah saldo UP.
                @endif
            </div>

            @if ($bolehGu)
                <div class="gu-banner-aksi">

                    @if ($bDraft)
                        <button type="button" class="gu-btn-bahaya js-gu-aksi"
                                data-act="destroy" data-id="{{ $guB->id }}" data-label="{{ $labelGu($guB) }}">
                            Hapus
                        </button>
                        <button type="button" class="gu-btn-primer js-gu-aksi"
                                data-act="ajukan" data-id="{{ $guB->id }}" data-label="{{ $labelGu($guB) }}"
                                data-total="{{ (float) ($totalNominalGu[$guB->id] ?? 0) }}">
                            Ajukan {{ $bNama }}
                        </button>
                    @elseif (! $bCair)
                        <button type="button" class="gu-btn-primer js-gu-aksi"
                                data-act="cairkan" data-id="{{ $guB->id }}" data-label="{{ $labelGu($guB) }}"
                                data-total="{{ (float) ($totalNominalGu[$guB->id] ?? 0) }}">
                            Input SP2D &amp; tandai Cair
                        </button>
                    @endif

                </div>
            @endif

        </div>

    @endforeach


    {{-- =====================================================
         BAR CETAK SEMUA (sisi admin: lebih dari satu bagian)
         Klik "Cetak Semua" -> muncul dialog pilihan SPJ (semua tercentang
         secara default, boleh dihilangkan centangnya) -> klik "Cetak".
         "Cetak Bagian" (di tiap bagian) cara kerjanya sama, tapi hanya untuk
         bagian itu. Cetak detail per SPJ tetap lewat kolom Aksi.
    ====================================================== --}}

    @if (collect($grouped)->isNotEmpty() && $tampilCetakSemua)

        @php
            $jumlahSpjTampil = collect($grouped)->sum(function ($items) {
                return count($items);
            });
        @endphp

        <div class="spmgu-toolbar" id="spmgu-toolbar">

            <div class="spmgu-toolbar-info">
                <strong>{{ $jumlahSpjTampil }} SPJ</strong>
                &nbsp;&middot;&nbsp; Cetak rekap semua bagian. Kamu bisa memilih SPJ mana saja yang dicetak di dialog berikutnya.
            </div>

            <button type="button" class="spmgu-btn-cetak-semua js-cetak-semua">
                <i class="fa fa-print" aria-hidden="true"></i>
                Cetak Semua
            </button>

        </div>

    @endif


    {{-- =====================================================
         TABEL
    ====================================================== --}}

    <div class="spmgu-card">

        <div class="spmgu-table-wrapper">

            <table class="spmgu-table">

                <thead>

                    <tr>

                        @if ($bolehGu)
                            <th class="spmgu-cek-col">
                                <input type="checkbox" class="spmgu-cek" id="gu-cek-semua" aria-label="Pilih semua SPJ">
                            </th>
                        @endif

                        <th class="text-center" style="width:50px">
                            No
                        </th>

                        <th style="width:160px">
                            Kode SPJ
                        </th>

                        <th>
                            Nama Kegiatan
                        </th>

                        <th class="text-center" style="width:160px">
                            Status GU
                        </th>

                        <th class="text-center" style="width:150px">
                            Tgl Masuk SPMGU
                        </th>

                        <th class="text-end" style="width:190px">
                            Anggaran
                        </th>

                        <th class="text-center" style="width:150px">
                            Aksi
                        </th>

                    </tr>

                </thead>


                <tbody>

                    @forelse ($grouped as $bagian => $items)

                        @php
                            $idGrup = $loop->index;
                        @endphp

                        {{-- NAMA BAGIAN (di dalam tabel) + tombol cetak rekap bagian --}}

                        <tr class="spmgu-group">

                            <td colspan="{{ $jmlKolom }}">

                                <div class="spmgu-group-inner">

                                    <span class="spmgu-group-nama">{{ $bagian }}</span>

                                    <button type="button" class="spmgu-btn-bagian js-cetak-bagian" data-grup="{{ $idGrup }}" data-nama="{{ $bagian }}" title="Cetak rekap SPJ bagian {{ $bagian }}">
                                        <i class="fa fa-print" aria-hidden="true"></i>
                                        Cetak Bagian
                                    </button>

                                </div>

                            </td>

                        </tr>


                        @foreach ($items as $item)

                            @php
                                $tglMasuk = $tanggalSpmgu($item);
                                $rincianItem = $rincianPerSpj[optional($item->spj)->getKey()] ?? [];

                                $guRow   = optional($item->spj)->gu_id ? $guMap->get($item->spj->gu_id) : null;
                                $guLabel = $guRow ? $labelGu($guRow) : '';
                            @endphp

                            <tr class="spmgu-row {{ $guRow ? 'is-terkunci' : '' }}"
                                data-grup="{{ $idGrup }}"
                                data-spj-id="{{ optional($item->spj)->getKey() }}"
                                data-gu-id="{{ $guRow ? $guRow->id : '' }}"
                                data-gu="{{ $guLabel !== '' ? $guLabel : '-' }}"
                                data-kode="{{ $item->spj->kode_spj ?: '-' }}"
                                data-bagian="{{ $bagian }}"
                                data-kegiatan="{{ $item->nama_kegiatan }}"
                                data-anggaran="Rp {{ number_format($item->anggaran, 0, ',', '.') }}"
                                data-anggaran-num="{{ (float) $item->anggaran }}"
                                data-masuk="{{ $tglMasuk ? $tglLengkap($tglMasuk) : '-' }}"
                                data-nominal="Rp {{ number_format((float) ($item->spj->nominal_cair ?? 0), 0, ',', '.') }}"
                                data-nominal-num="{{ (float) ($item->spj->nominal_cair ?? 0) }}"
                                data-rincian="{{ json_encode($rincianItem) }}">

                                @if ($bolehGu)
                                    <td class="spmgu-cek-col">
                                        <input type="checkbox" class="spmgu-cek js-baris-cek"
                                               {{ $guRow ? 'checked disabled' : '' }}
                                               aria-label="Pilih SPJ {{ $item->spj->kode_spj }}">
                                    </td>
                                @endif

                                <td class="spmgu-no">
                                    {{ $loop->iteration }}
                                </td>

                                <td class="spmgu-kode">
                                    {{ $item->spj->kode_spj ?: '-' }}
                                </td>

                                <td>
                                    {{ $item->nama_kegiatan }}
                                </td>

                                {{-- status GU: tampil untuk admin dan user bagian --}}
                                <td class="spmgu-status">

                                    @if ($guRow)
                                        <span class="spmgu-gu-badge js-badge {{ $guRow->status === $statusGuDraft ? 'is-draft' : ($guRow->status === $statusGuCair ? 'is-cair' : 'is-proses') }}"
                                              title="Status GU: {{ $labelStatusGu($guRow->status) }}"
                                              data-awal="GU {{ $guRow->nomor_urut }} · {{ $labelStatusGu($guRow->status) }}">
                                            GU {{ $guRow->nomor_urut }} · {{ $labelStatusGu($guRow->status) }}
                                        </span>
                                    @else
                                        <span class="spmgu-gu-badge js-badge is-belum" data-awal="Belum masuk GU">
                                            Belum masuk GU
                                        </span>
                                    @endif

                                </td>

                                {{-- kapan SPJ masuk tahap SPMGU (tanggal + jam WIB) --}}
                                <td class="spmgu-tgl">
                                    @if ($tglMasuk)
                                        <div class="spmgu-tgl-tanggal">
                                            <i class="fa fa-calendar" aria-hidden="true"></i>{{ $tglSingkat($tglMasuk) }}
                                        </div>

                                        @if ($adaJam($tglMasuk))
                                            <div class="spmgu-tgl-jam">
                                                <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                                    <circle cx="12" cy="12" r="9"></circle>
                                                    <path d="M12 7v5l3 2"></path>
                                                </svg>
                                                {{ $jamTampil($tglMasuk) }}
                                            </div>
                                        @endif
                                    @else
                                        -
                                    @endif
                                </td>

                                <td class="spmgu-anggaran">
                                    Rp {{ number_format($item->anggaran, 0, ',', '.') }}
                                </td>

                                {{-- aksi: lihat detail + cetak per SPJ --}}
                                <td class="spmgu-aksi">

                                    <button type="button" class="spmgu-btn-aksi js-lihat" title="Lihat detail" aria-label="Lihat detail">
                                        <i class="fa fa-eye" aria-hidden="true"></i>
                                    </button>

                                    <button type="button" class="spmgu-btn-aksi js-cetak-row" title="Cetak" aria-label="Cetak">
                                        <i class="fa fa-print" aria-hidden="true"></i>
                                    </button>

                                    {{-- hapus / keluarkan: khusus admin --}}
                                    @if ($bolehGu && optional($item->spj)->getKey())

                                        @if ($guRow && $guRow->status !== $statusGuCair)

                                            {{-- GU masih Draft/Diajukan: SPJ boleh dikeluarkan dari GU --}}
                                            <button type="button" class="spmgu-btn-aksi js-keluarkan"
                                                    title="Keluarkan dari {{ $guLabel }}" aria-label="Keluarkan dari GU"
                                                    data-gu-id="{{ $guRow->id }}"
                                                    data-spj-id="{{ $item->spj->getKey() }}"
                                                    data-status="{{ $guRow->status }}"
                                                    data-label="{{ $guLabel }}"
                                                    data-kode="{{ $item->spj->kode_spj ?: 'SPJ #' . $item->spj->getKey() }}">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                     stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                                    <polyline points="16 17 21 12 16 7"></polyline>
                                                    <line x1="21" y1="12" x2="9" y2="12"></line>
                                                </svg>
                                            </button>

                                        @elseif ($guRow)

                                            {{-- GU sudah SP2D cair: tetap terkunci --}}
                                            <button type="button" class="spmgu-btn-aksi spj-btn-hapus" disabled
                                                    title="Tidak bisa diubah: GU sudah SP2D cair" aria-label="Terkunci">
                                                <i class="fa fa-lock" aria-hidden="true"></i>
                                            </button>

                                        @elseif (Route::has('admin.spj.hapus'))

                                            <button type="button" class="spmgu-btn-aksi spj-btn-hapus js-hapus-spj" title="Hapus SPJ" aria-label="Hapus SPJ"
                                                    data-action="{{ route('admin.spj.hapus', $item->spj->getKey()) }}"
                                                    data-kode="{{ $item->spj->kode_spj ?: 'SPJ #' . $item->spj->getKey() }}"
                                                    data-bagian="{{ $bagian }}">
                                                <i class="fa fa-trash" aria-hidden="true"></i>
                                            </button>

                                        @endif

                                    @endif

                                </td>

                            </tr>

                        @endforeach


                        {{-- SUBTOTAL --}}

                        <tr class="spmgu-subtotal">

                            <th colspan="{{ $jmlKolom - 2 }}" class="spmgu-subtotal-label">
                                Subtotal {{ $bagian }}
                            </th>

                            <th class="spmgu-subtotal-value">
                                Rp {{ number_format($items->sum('anggaran'), 0, ',', '.') }}
                            </th>

                            <th></th>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="{{ $jmlKolom }}" class="spmgu-empty">

                                <i class="fa fa-folder-open"></i>

                                {{ $filterAktif
                                    ? 'SPJ tidak ditemukan pada periode yang dipilih.'
                                    : 'Belum ada SPJ yang SPMGU-nya diturunkan.' }}

                            </td>

                        </tr>

                    @endforelse


                    {{-- TOTAL KESELURUHAN (mengikuti tab yang sedang dipilih, dihitung ulang lewat JavaScript) --}}

                    @if (collect($grouped)->isNotEmpty())

                        @php
                            $grandTotal = 0;
                            foreach ($grouped as $itemsGrand) {
                                $grandTotal += $itemsGrand->sum('anggaran');
                            }
                        @endphp

                        <tr class="spmgu-total" id="spmgu-total-row">

                            <th colspan="{{ $jmlKolom - 2 }}" class="spmgu-subtotal-label">
                                Total Keseluruhan
                                <span class="spmgu-total-n" id="spmgu-total-n">({{ $jmlSemua }} SPJ)</span>
                            </th>

                            <th class="spmgu-subtotal-value" id="spmgu-total-nilai">
                                Rp {{ number_format($grandTotal, 0, ',', '.') }}
                            </th>

                            <th></th>

                        </tr>

                    @endif

                </tbody>

            </table>

        </div>

    </div>


    {{-- =====================================================
         RIWAYAT ISI ULANG KAS UP (khusus admin)
         Setiap isi ulang wajib punya nomor SP2D. Waktu input ditampilkan dalam WIB.
    ====================================================== --}}

    @if ($bolehGu)

        <div style="margin:22px 0 8px;font-size:15px;font-weight:700;color:#212529">
            Riwayat Isi Ulang Kas UP Tahun {{ now()->year }}
        </div>

        <div class="spmgu-card">

            <div class="spmgu-table-wrapper">

                <table class="spmgu-table" style="min-width:760px">

                    <thead>
                        <tr>
                            <th style="width:170px">Waktu Input</th>
                            <th>No. SP2D</th>
                            <th style="width:140px">Tanggal SP2D</th>
                            <th class="text-end" style="width:170px">Jumlah</th>
                            <th style="width:160px">Oleh</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($isiUlangList as $iu)

                            <tr class="spmgu-row">

                                <td>{{ $iu->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</td>

                                <td><strong>{{ $iu->nomor_sp2d }}</strong></td>

                                <td>{{ optional($iu->tanggal_sp2d)->format('d M Y') ?: '-' }}</td>

                                <td class="spmgu-anggaran">Rp {{ number_format((float) $iu->jumlah, 0, ',', '.') }}</td>

                                <td>{{ optional($iu->user)->name ?: '-' }}</td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="5" class="spmgu-empty">
                                    <i class="fa fa-history"></i>
                                    Belum ada isi ulang kas UP tahun ini.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    @endif


    {{-- =====================================================
         BAR BUNDEL GU (khusus admin)
         Centang SPJ yang belum masuk GU -> Buat GU baru / masukkan ke GU draft.
    ====================================================== --}}

    @if ($bolehGu)

        <div class="gu-bar" id="gu-bar">

            <div>
                <div class="gu-bar-utama is-hint" id="gu-bar-utama">
                    Centang SPJ yang belum masuk GU untuk mulai membuat bundel.
                </div>
                <div class="gu-bar-sub" id="gu-bar-sub" hidden></div>
            </div>

            <div class="gu-bar-aksi" id="gu-bar-aksi" hidden>

                <select id="gu-bar-tujuan" aria-label="Tujuan GU">
                    <option value="">Masukkan ke GU yang ada</option>
                    @foreach ($guDraft as $gd)
                        <option value="{{ $gd['id'] }}">{{ $gd['label'] }} (draft)</option>
                    @endforeach
                </select>

                <button type="button" class="gu-bar-buat" id="gu-bar-buat"></button>

            </div>

        </div>

    @endif

</div>


{{-- =====================================================
     MODAL DETAIL SPJ (hanya tombol Tutup, cetak lewat kolom Aksi)
====================================================== --}}

<div class="spmgu-modal" id="spmgu-modal" role="dialog" aria-modal="true" aria-labelledby="spmgu-modal-judul">
    <div class="spmgu-modal-box">

        <div class="spmgu-modal-head">
            <h5 id="spmgu-modal-judul">Detail SPJ</h5>
            <button type="button" class="spmgu-modal-x" id="spmgu-modal-x" aria-label="Tutup">&times;</button>
        </div>

        <div class="spmgu-modal-body" id="spmgu-modal-body"></div>

        <div class="spmgu-modal-foot">
            <button type="button" class="btn-tutup" id="spmgu-modal-tutup">Tutup</button>
        </div>

    </div>
</div>


{{-- =====================================================
     DIALOG PILIH SPJ UNTUK DICETAK
     Dibuka oleh tombol Cetak Semua / Cetak Bagian. Isinya diisi lewat JavaScript.
====================================================== --}}

<div class="spmgu-modal" id="spmgu-pilih-modal" role="dialog" aria-modal="true" aria-labelledby="spmgu-pilih-judul">
    <div class="spmgu-modal-box spmgu-pilih-box">

        <div class="spmgu-modal-head">
            <h5 id="spmgu-pilih-judul">Cetak SPJ</h5>
            <button type="button" class="spmgu-modal-x" id="spmgu-pilih-x" aria-label="Tutup">&times;</button>
        </div>

        <div class="spmgu-pilih-bar">
            <label class="spmgu-pilih-all">
                <input type="checkbox" class="spmgu-cek" id="spmgu-pilih-semua" checked>
                Pilih semua
            </label>
            <span class="spmgu-pilih-info" id="spmgu-pilih-info"></span>
        </div>

        <div class="spmgu-pilih-list" id="spmgu-pilih-list"></div>

        <div class="spmgu-modal-foot">
            <button type="button" class="btn-tutup" id="spmgu-pilih-batal">Batal</button>
            <button type="button" class="btn-cetak" id="spmgu-pilih-cetak">
                <i class="fa fa-print" aria-hidden="true"></i>
                Cetak
            </button>
        </div>

    </div>
</div>


@if ($bolehGu)

{{-- POP UP ISI ULANG KAS UP: nomor SP2D, jumlah, dan tanggal wajib diisi, baru bisa disimpan --}}

<div class="spmgu-modal" id="spmgu-iu-modal" role="dialog" aria-modal="true" aria-labelledby="spmgu-iu-judul">
    <div class="spmgu-modal-box spmgu-pilih-box" style="max-width:460px">

        <form method="POST" action="{{ route('admin.up.isiulang') }}" id="spmgu-iu-form" novalidate>
            @csrf

            <div class="spmgu-modal-head">
                <h5 id="spmgu-iu-judul">Isi Ulang Kas UP</h5>
                <button type="button" class="spmgu-modal-x" id="spmgu-iu-x" aria-label="Tutup">&times;</button>
            </div>

            <div class="spmgu-modal-body" style="padding-bottom:10px">

                <div style="font-size:13px;color:#334155">
                    Isi nomor SP2D dan jumlahnya. Jumlah ini langsung menambah saldo kas UP.
                </div>

                <label for="spmgu-iu-sp2d" style="display:block;margin-top:12px;font-size:12px;font-weight:600;color:#64748b">
                    Nomor SP2D <span style="color:#dc2626">*</span>
                </label>
                <input type="text" class="spmgu-gu-field" id="spmgu-iu-sp2d" name="nomor_sp2d"
                       style="margin-top:4px" maxlength="100" autocomplete="off"
                       placeholder="Nomor SP2D" required>

                <label for="spmgu-iu-jumlah" style="display:block;margin-top:12px;font-size:12px;font-weight:600;color:#64748b">
                    Jumlah isi ulang (Rp) <span style="color:#dc2626">*</span>
                </label>
                <input type="text" inputmode="numeric" class="spmgu-gu-field" id="spmgu-iu-jumlah" name="jumlah_sp2d"
                       style="margin-top:4px" autocomplete="off"
                       placeholder="Contoh: 5.000.000" required>

                <label for="spmgu-iu-tanggal" style="display:block;margin-top:12px;font-size:12px;font-weight:600;color:#64748b">
                    Tanggal SP2D <span style="color:#dc2626">*</span>
                </label>
                <input type="date" class="spmgu-gu-field" id="spmgu-iu-tanggal" name="tanggal_sp2d"
                       style="margin-top:4px" required>

                <div id="spmgu-iu-error" style="display:none;margin-top:8px;font-size:12px;font-weight:600;color:#dc2626"></div>

            </div>

            <div class="spmgu-modal-foot">
                <button type="button" class="btn-tutup" id="spmgu-iu-batal">Batal</button>
                <button type="submit" class="btn-cetak" id="spmgu-iu-ok" disabled>Simpan Isi Ulang</button>
            </div>

        </form>

    </div>
</div>


{{-- KONFIRMASI AKSI GU (Ajukan / SP2D Cair / Hapus / Keluarkan SPJ) --}}

<div class="spmgu-modal" id="spmgu-gk-modal" role="dialog" aria-modal="true" aria-labelledby="spmgu-gk-judul">
    <div class="spmgu-modal-box spmgu-pilih-box" style="max-width:460px">

        <div class="spmgu-modal-head">
            <h5 id="spmgu-gk-judul">Konfirmasi</h5>
            <button type="button" class="spmgu-modal-x" id="spmgu-gk-x" aria-label="Tutup">&times;</button>
        </div>

        <div class="spmgu-modal-body" style="padding-bottom:10px">
            <div id="spmgu-gk-teks" style="font-size:13px;color:#334155"></div>

            <input type="text" class="spmgu-gu-field" id="spmgu-gk-sp2d" style="display:none"
                   placeholder="Nomor SP2D (wajib diisi)" aria-label="Nomor SP2D" maxlength="100" required>

            <input type="number" class="spmgu-gu-field" id="spmgu-gk-jumlah" style="display:none"
                   min="1" step="1" placeholder="Jumlah SP2D (Rp, wajib diisi)" aria-label="Jumlah SP2D" required>

            <div id="spmgu-gk-total" style="display:none;margin-top:6px;font-size:12px;color:#64748b"></div>

            <input type="date" class="spmgu-gu-field" id="spmgu-gk-tanggal" style="display:none" aria-label="Tanggal SP2D cair">

            <div id="spmgu-gk-error" style="display:none;margin-top:8px;font-size:12px;font-weight:600;color:#dc2626"></div>
        </div>

        <div class="spmgu-modal-foot">
            <button type="button" class="btn-tutup" id="spmgu-gk-batal">Batal</button>
            <button type="button" class="btn-cetak" id="spmgu-gk-ok">Lanjutkan</button>
        </div>

    </div>
</div>

@endif


<script>
(function () {

    var NAMA  = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    var SINGK = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    var HARI  = ['Sen','Sel','Rab','Kam','Jum','Sab','Min'];
    var HELP  = '';

    var KOP = @json($kopData);

    /* konfigurasi GU (URL route, token CSRF, daftar GU draft, nama field form) */
    var GUCFG = @json($guCfg);

    /* label periode yang sedang tampil, dipakai di kop cetak rekap */
    var PERIODE = @json($labelPeriode);

    var pad = function (n) { return (n < 10 ? '0' : '') + n; };
    var iso = function (y, m0, d) { return y + '-' + pad(m0 + 1) + '-' + pad(d); };
    var teks = function (s) {
        var p = s.split('-');
        return parseInt(p[2], 10) + ' ' + SINGK[parseInt(p[1], 10) - 1] + ' ' + p[0];
    };
    var esc = function (s) {
        var d = document.createElement('div');
        d.textContent = (s === null || s === undefined) ? '' : s;
        return d.innerHTML;
    };
    var rp = function (n) {
        n = Number(n) || 0;
        return n.toLocaleString('id-ID', { maximumFractionDigits: 2 });
    };

    /* bulan disimpan sebagai {y, m} (m = 0..11). Nilai urut dipakai untuk membandingkan. */
    var urut = function (b) { return b.y * 12 + b.m; };
    var bulanDariIso = function (s) {
        var p = s.split('-');
        return { y: parseInt(p[0], 10), m: parseInt(p[1], 10) - 1 };
    };
    var hariTerakhir = function (b) { return new Date(b.y, b.m + 1, 0).getDate(); };

    var skrg = new Date();
    var isoHariIni = iso(skrg.getFullYear(), skrg.getMonth(), skrg.getDate());

    var form = document.getElementById('spmgu-filter-form');
    var help = document.getElementById('spmgu-help');

    function buatPicker(nama, kosong) {
        return {
            wrap:  document.getElementById('spmgu-wrap-' + nama),
            field: document.getElementById('spmgu-field-' + nama),
            pop:   document.getElementById('spmgu-pop-' + nama),
            text:  document.getElementById('spmgu-text-' + nama),
            kosong: kosong
        };
    }

    var P = {
        awal:       buatPicker('awal',       'Pilih tanggal awal'),
        akhir:      buatPicker('akhir',      'Tanggal akhir'),
        bulanAwal:  buatPicker('bulanAwal',  'Pilih bulan awal'),
        bulanAkhir: buatPicker('bulanAkhir', 'Bulan akhir')
    };

    var SEMUA = ['awal', 'akhir', 'bulanAwal', 'bulanAkhir'];

    var rowTanggal = document.getElementById('spmgu-row-tanggal');
    var rowBulan   = document.getElementById('spmgu-row-bulan');
    var modeInput  = document.getElementById('spmgu-mode-input');
    var btnMode    = {
        tanggal: document.getElementById('spmgu-mode-tanggal'),
        bulan:   document.getElementById('spmgu-mode-bulan')
    };

    /* Nilai awal dari filter yang sedang aktif (format Y-m-d) */
    var MODE      = @json($modeAktif);
    var awalReq   = @json($filterDari);
    var akhirReq  = @json($filterSampai);

    var awal  = awalReq;
    var akhir = akhirReq;

    /* PER TANGGAL: satu hari = tanggal akhir sama dengan awal, tampilkan kosong */
    if (akhir === awal) akhir = null;

    /* PER BULAN: bulan awal dari tanggal awal, bulan akhir dari tanggal akhir.
       Kalau bulannya sama (satu bulan), bulan akhir dikosongkan. */
    var bulanAwal  = null;
    var bulanAkhir = null;

    if (MODE === 'bulan' && awalReq) {
        bulanAwal = bulanDariIso(awalReq);

        if (akhirReq) {
            var ba = bulanDariIso(akhirReq);
            if (urut(ba) !== urut(bulanAwal)) bulanAkhir = ba;
        }
    }

    /* Karena mode bulan memakai rentang penuh bulan, tanggal awal/akhir
       untuk mode tanggal dikosongkan dulu supaya tidak membingungkan.
       Kalau pengguna pindah ke Per Tanggal, diisi lagi dari bulan tersebut. */
    if (MODE === 'bulan') {
        awal = null;
        akhir = null;
    }

    /* bulan yang sedang ditampilkan di tiap popup tanggal */
    var bulanView = function (s) {
        return bulanDariIso(s || isoHariIni);
    };
    var view = {
        awal:  bulanView(awal),
        akhir: bulanView(akhir || awal)
    };

    /* tahun yang sedang ditampilkan di tiap popup bulan */
    var tahunView = {
        bulanAwal:  bulanAwal ? bulanAwal.y : skrg.getFullYear(),
        bulanAkhir: bulanAkhir ? bulanAkhir.y : (bulanAwal ? bulanAwal.y : skrg.getFullYear())
    };

    var geser = function (v, n) {
        var total = v.y * 12 + v.m + n;
        return { y: Math.floor(total / 12), m: ((total % 12) + 12) % 12 };
    };

    var aktif = null;

    function setHelp(pesan, galat) {
        help.textContent = pesan;
        help.classList.toggle('is-error', !!galat);
    }

    /* tanggal akhir kosong = satu hari (sampai = dari) */
    function isiHidden() {
        if (awal === null) return;
        document.getElementById('spmgu-dari-tanggal').value   = awal;
        document.getElementById('spmgu-sampai-tanggal').value = (akhir === null) ? awal : akhir;
    }

    /* mode bulan: dari = tanggal 1 bulan awal, sampai = tanggal terakhir bulan akhir
       (bulan akhir kosong = bulan awal, jadi satu bulan penuh) */
    function isiHiddenBulan() {
        if (bulanAwal === null) return;
        var ujung = bulanAkhir || bulanAwal;
        document.getElementById('spmgu-dari-tanggal').value   = iso(bulanAwal.y, bulanAwal.m, 1);
        document.getElementById('spmgu-sampai-tanggal').value = iso(ujung.y, ujung.m, hariTerakhir(ujung));
    }

    function gambarField() {
        [['awal', awal], ['akhir', akhir]].forEach(function (x) {
            var p = P[x[0]], nilai = x[1];
            p.text.textContent = nilai === null ? p.kosong : teks(nilai);
            p.text.classList.toggle('is-placeholder', nilai === null);
        });

        [['bulanAwal', bulanAwal], ['bulanAkhir', bulanAkhir]].forEach(function (x) {
            var p = P[x[0]], nilai = x[1];
            p.text.textContent = nilai === null ? p.kosong : NAMA[nilai.m] + ' ' + nilai.y;
            p.text.classList.toggle('is-placeholder', nilai === null);
        });
    }

    function gambarPop(w) {
        var v = view[w], h = '';

        h += '<div class="spmgu-cal-head">' +
             '<button type="button" class="spmgu-pop-nav" data-nav="-12" aria-label="Tahun sebelumnya"><i class="fa fa-angle-double-left" aria-hidden="true"></i></button>' +
             '<button type="button" class="spmgu-pop-nav" data-nav="-1" aria-label="Bulan sebelumnya"><i class="fa fa-chevron-left" aria-hidden="true"></i></button>' +
             '<span class="spmgu-cal-title">' + NAMA[v.m] + ' ' + v.y + '</span>' +
             '<button type="button" class="spmgu-pop-nav" data-nav="1" aria-label="Bulan berikutnya"><i class="fa fa-chevron-right" aria-hidden="true"></i></button>' +
             '<button type="button" class="spmgu-pop-nav" data-nav="12" aria-label="Tahun berikutnya"><i class="fa fa-angle-double-right" aria-hidden="true"></i></button>' +
             '</div>';

        h += '<div class="spmgu-cal-grid">';

        HARI.forEach(function (n) { h += '<span class="spmgu-cal-dow">' + n + '</span>'; });

        var offset = (new Date(v.y, v.m, 1).getDay() + 6) % 7;   /* Senin = kolom pertama */
        var jumlah = new Date(v.y, v.m + 1, 0).getDate();

        for (var i = 0; i < offset; i++) h += '<span></span>';

        for (var d = 1; d <= jumlah; d++) {
            var s = iso(v.y, v.m, d), cls = 'spmgu-day';
            if (s === awal || s === akhir) cls += ' is-edge';
            else if (awal !== null && akhir !== null && s > awal && s < akhir) cls += ' is-in';
            if (s === isoHariIni) cls += ' is-today';
            h += '<button type="button" class="' + cls + '" data-d="' + s + '">' + d + '</button>';
        }

        h += '</div>';

        if (w === 'akhir' && akhir !== null) {
            h += '<button type="button" class="spmgu-pop-clear" data-clear="1">Kosongkan tanggal akhir</button>';
        }

        P[w].pop.innerHTML = h;
    }

    /* popup pilih bulan: 12 bulan dalam grid 3 kolom, navigasi per tahun.
       Dipakai untuk bulan awal dan bulan akhir; rentang di antaranya diberi warna muda. */
    function gambarBulan(w) {
        var tahun = tahunView[w], h = '';

        h += '<div class="spmgu-cal-head">' +
             '<button type="button" class="spmgu-pop-nav" data-nav="-1" aria-label="Tahun sebelumnya"><i class="fa fa-chevron-left" aria-hidden="true"></i></button>' +
             '<span class="spmgu-cal-title">' + tahun + '</span>' +
             '<button type="button" class="spmgu-pop-nav" data-nav="1" aria-label="Tahun berikutnya"><i class="fa fa-chevron-right" aria-hidden="true"></i></button>' +
             '</div>';

        h += '<div class="spmgu-month-grid">';

        for (var m = 0; m < 12; m++) {
            var cls = 'spmgu-mon', u = tahun * 12 + m;

            if ((bulanAwal !== null && u === urut(bulanAwal)) || (bulanAkhir !== null && u === urut(bulanAkhir))) {
                cls += ' is-edge';
            } else if (bulanAwal !== null && bulanAkhir !== null && u > urut(bulanAwal) && u < urut(bulanAkhir)) {
                cls += ' is-in';
            }

            if (skrg.getFullYear() === tahun && skrg.getMonth() === m) cls += ' is-today';
            h += '<button type="button" class="' + cls + '" data-m="' + m + '">' + SINGK[m] + '</button>';
        }

        h += '</div>';

        if (w === 'bulanAkhir' && bulanAkhir !== null) {
            h += '<button type="button" class="spmgu-pop-clear" data-clear="1">Kosongkan bulan akhir</button>';
        }

        P[w].pop.innerHTML = h;
    }

    function tutupSemua() {
        SEMUA.forEach(function (w) {
            P[w].pop.classList.remove('is-open');
            P[w].field.setAttribute('aria-expanded', 'false');
        });
        aktif = null;
    }

    function buka(w) {
        tutupSemua();

        if (w === 'bulanAwal' || w === 'bulanAkhir') {
            var dasarB = (w === 'bulanAwal') ? bulanAwal : bulanAkhir;
            if (dasarB !== null) tahunView[w] = dasarB.y;
            else if (w === 'bulanAkhir' && bulanAwal !== null) tahunView[w] = bulanAwal.y;
            gambarBulan(w);
        } else {
            var dasar = (w === 'awal') ? awal : akhir;
            if (dasar !== null) view[w] = bulanView(dasar);
            gambarPop(w);
        }

        P[w].pop.classList.add('is-open');
        P[w].field.setAttribute('aria-expanded', 'true');
        aktif = w;
    }

    function klikPop(w, e) {
        var btn = e.target.closest('button');
        if (!btn || btn.disabled) return;

        if (btn.dataset.nav) {
            view[w] = geser(view[w], parseInt(btn.dataset.nav, 10));
            gambarPop(w);
            return;
        }

        if (btn.dataset.clear) {
            akhir = null;
            gambarField();
            tutupSemua();
            return;
        }

        if (btn.dataset.d) {
            var k = btn.dataset.d;

            if (w === 'awal') {
                awal = k;
                if (akhir !== null && akhir < awal) akhir = null;
            } else if (awal !== null && k < awal) {
                /* tanggal akhir dipilih lebih awal dari tanggal awal: tukar otomatis */
                akhir = awal;
                awal  = k;
            } else {
                akhir = k;
            }

            setHelp(HELP, false);
            gambarField();
            tutupSemua();
        }
    }

    function klikBulan(w, e) {
        var btn = e.target.closest('button');
        if (!btn || btn.disabled) return;

        if (btn.dataset.nav) {
            tahunView[w] += parseInt(btn.dataset.nav, 10);
            gambarBulan(w);
            return;
        }

        if (btn.dataset.clear) {
            bulanAkhir = null;
            gambarField();
            tutupSemua();
            return;
        }

        if (btn.dataset.m !== undefined) {
            var pilih = { y: tahunView[w], m: parseInt(btn.dataset.m, 10) };

            if (w === 'bulanAwal') {
                bulanAwal = pilih;
                /* bulan akhir yang lebih awal dari bulan awal dikosongkan */
                if (bulanAkhir !== null && urut(bulanAkhir) < urut(bulanAwal)) bulanAkhir = null;
            } else if (bulanAwal !== null && urut(pilih) < urut(bulanAwal)) {
                /* bulan akhir dipilih lebih awal dari bulan awal: tukar otomatis */
                bulanAkhir = bulanAwal;
                bulanAwal  = pilih;
            } else {
                bulanAkhir = pilih;
            }

            /* memilih bulan akhir yang sama dengan bulan awal = satu bulan saja */
            if (bulanAkhir !== null && bulanAwal !== null && urut(bulanAkhir) === urut(bulanAwal)) {
                bulanAkhir = null;
            }

            setHelp(HELP, false);
            gambarField();
            tutupSemua();
        }
    }

    ['awal', 'akhir'].forEach(function (w) {
        P[w].field.addEventListener('click', function () {
            aktif === w ? tutupSemua() : buka(w);
        });
        P[w].pop.addEventListener('click', function (e) { klikPop(w, e); });
    });

    ['bulanAwal', 'bulanAkhir'].forEach(function (w) {
        P[w].field.addEventListener('click', function () {
            aktif === w ? tutupSemua() : buka(w);
        });
        P[w].pop.addEventListener('click', function (e) { klikBulan(w, e); });
    });

    /* Cek klik di dalam elemen lewat composedPath. Tombol panah dirender ulang
       (innerHTML) saat diklik, jadi e.target sudah lepas dari DOM ketika event sampai
       ke document dan contains() salah menganggapnya klik di luar. */
    function didalam(e, el) {
        var jalur = e.composedPath ? e.composedPath() : null;
        return jalur ? jalur.indexOf(el) !== -1 : el.contains(e.target);
    }

    document.addEventListener('click', function (e) {
        var diLuar = SEMUA.every(function (w) { return !didalam(e, P[w].wrap); });
        if (diLuar) tutupSemua();
    });


    /* =====================================================
       PINDAH MODE: Per Tanggal <-> Per Bulan
    ===================================================== */

    function setMode(m) {
        MODE = m;
        modeInput.value = m;

        rowTanggal.hidden = (m !== 'tanggal');
        rowBulan.hidden   = (m !== 'bulan');

        Object.keys(btnMode).forEach(function (k) {
            var on = (k === m);
            btnMode[k].classList.toggle('is-on', on);
            btnMode[k].setAttribute('aria-selected', on ? 'true' : 'false');
        });

        /* bawa pilihan yang sudah ada ke mode baru supaya tidak mulai dari nol */
        if (m === 'bulan' && bulanAwal === null && awal !== null) {
            bulanAwal = bulanDariIso(awal);

            if (akhir !== null) {
                var ba = bulanDariIso(akhir);
                if (urut(ba) !== urut(bulanAwal)) bulanAkhir = ba;
            }

            tahunView.bulanAwal  = bulanAwal.y;
            tahunView.bulanAkhir = (bulanAkhir || bulanAwal).y;
        }

        if (m === 'tanggal' && awal === null && bulanAwal !== null) {
            var ujung = bulanAkhir || bulanAwal;
            awal  = iso(bulanAwal.y, bulanAwal.m, 1);
            akhir = iso(ujung.y, ujung.m, hariTerakhir(ujung));
            view.awal  = bulanView(awal);
            view.akhir = bulanView(akhir);
        }

        setHelp(HELP, false);
        gambarField();
        tutupSemua();
    }

    Object.keys(btnMode).forEach(function (k) {
        btnMode[k].addEventListener('click', function () {
            if (MODE !== k) setMode(k);
        });
    });


    /* =====================================================
       SUBMIT
       - Per Bulan  : dari = tanggal 1 bulan awal,
                      sampai = tanggal terakhir bulan akhir (kosong = bulan awal)
       - Per Tanggal: seperti sebelumnya (akhir kosong = satu hari)
    ===================================================== */

    form.addEventListener('submit', function (e) {

        if (MODE === 'bulan') {
            if (bulanAwal === null) {
                e.preventDefault();
                setHelp('Pilih bulan awal dulu.', true);
                buka('bulanAwal');
                return;
            }

            modeInput.value = 'bulan';
            isiHiddenBulan();
            return;
        }

        if (awal === null) {
            e.preventDefault();
            setHelp('Pilih tanggal awal dulu.', true);
            buka('awal');
            return;
        }

        modeInput.value = 'tanggal';
        isiHidden();
    });

    if (MODE === 'bulan') isiHiddenBulan(); else isiHidden();
    gambarField();


    /* =====================================================
       CETAK

       Supaya hasil cetak bersih (tanpa tanggal, judul halaman, URL,
       nomor halaman di pojok):
       - @page margin 0  -> browser tidak punya area untuk menggambar
         header/footer bawaannya.
       - Jarak atas/bawah diganti spacer di thead/tfoot tabel pembungkus,
         jadi tetap ada ruang kosong di setiap halaman.

       Dua jenis cetak:
       - Per SPJ (kolom Aksi)  : detail lengkap, kop + info + rincian belanja.
       - Cetak Semua / Bagian  : REKAP ringkas, satu kop + satu tabel daftar SPJ
                                 yang dipilih, plus subtotal per bagian (dan total
                                 keseluruhan kalau lebih dari satu bagian).
    ===================================================== */

    var CSS_CETAK =
        '@page{size:A4;margin:0}' +
        'html,body{margin:0;padding:0}' +
        'body{font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#111;padding:0 14mm}' +
        'table.pg{width:100%;border-collapse:collapse}' +
        'table.pg>thead>tr>td,table.pg>tbody>tr>td,table.pg>tfoot>tr>td{border:none;padding:0}' +
        '.sp{height:14mm}' +
        '.kop{padding-bottom:10px;margin-bottom:14px;border-bottom:3px double #111;text-align:center}' +
        '.kop-head{display:flex;align-items:center;gap:14px}' +
        '.kop-logo{flex:none;width:76px;height:76px;object-fit:contain}' +
        '.kop-spacer{flex:none;width:76px}' +
        '.kop-teks{flex:1;text-align:center}' +
        '.kop .instansi{font-size:18px;font-weight:700;letter-spacing:.02em;line-height:1.25}' +
        '.kop .alamat{margin-top:4px;font-size:11px;color:#444}' +
        '.kop .judul{margin-top:10px;font-size:15px;font-weight:700}' +
        '.kop .sub{margin-top:2px;font-size:12px;color:#333}' +
        'dl{margin:0 0 14px}' +
        '.baris{display:flex;padding:5px 0}' +
        '.baris dt{width:180px;font-weight:700;color:#333}' +
        '.baris dd{margin:0;flex:1}' +
        '.rinci-judul{margin:14px 0 6px;font-size:13px;font-weight:700}' +
        'table.rinci{width:100%;border-collapse:collapse;font-size:11px}' +
        'table.rinci th,table.rinci td{border:1px solid #444;padding:6px 6px;vertical-align:top}' +
        'table.rinci th{background:#e5e7eb;text-align:center}' +
        'table.rinci td.num{text-align:right;white-space:nowrap}' +
        'table.rinci td.kode{white-space:nowrap}' +
        'table.rinci tr{page-break-inside:avoid}' +
        'table.rinci tr.grup td{background:#f3f4f6;font-weight:700}' +
        'table.rinci tr.total td{font-weight:700;background:#f3f4f6}' +
        '.kosong{padding:12px;border:1px dashed #888;text-align:center;color:#555}' +
        'table.rekap{width:100%;border-collapse:collapse;font-size:11px}' +
        'table.rekap th,table.rekap td{border:1px solid #444;padding:6px;vertical-align:top}' +
        'table.rekap th{background:#e5e7eb;text-align:center}' +
        'table.rekap td.num{text-align:right;white-space:nowrap}' +
        'table.rekap td.c{text-align:center}' +
        'table.rekap tr{page-break-inside:avoid}' +
        'table.rekap tr.grup td{background:#f3f4f6;font-weight:700}' +
        'table.rekap tr.subtotal td,table.rekap tr.total td{font-weight:700;background:#f3f4f6}';

    function cetakWindow(judul, isi) {
        var w = window.open('', '_blank', 'width=1050,height=750');
        if (!w) {
            setHelp('Popup diblokir browser. Izinkan popup untuk situs ini supaya bisa mencetak.', true);
            return;
        }

        /* tabel pembungkus: thead & tfoot berisi spacer yang diulang di tiap halaman */
        var bungkus =
            '<table class="pg">' +
            '<thead><tr><td><div class="sp"></div></td></tr></thead>' +
            '<tbody><tr><td>' + isi + '</td></tr></tbody>' +
            '<tfoot><tr><td><div class="sp"></div></td></tr></tfoot>' +
            '</table>';

        w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>' + esc(judul) + '</title><style>' + CSS_CETAK + '</style></head><body>' + bungkus + '</body></html>');
        w.document.close();
        w.focus();
        /* beri waktu supaya logo selesai dimuat sebelum dialog cetak dibuka */
        setTimeout(function () { w.print(); }, 700);
    }

    /* baca rincian belanja dari atribut data-rincian */
    function bacaRincian(d) {
        try {
            var r = JSON.parse(d.rincian || '[]');
            return Array.isArray(r) ? r : [];
        } catch (err) {
            return [];
        }
    }

    /* KOP SURAT: logo (kiri), nama instansi + alamat (tengah), judul laporan, keterangan.
       Elemen spacer di kanan selebar logo supaya teks tetap tepat di tengah.
       subTeks (opsional, sudah di-escape) mengganti baris keterangan di bawah judul. */
    function htmlKop(d, cetak, subTeks) {
        var cLogo   = cetak ? 'kop-logo'   : 'spmgu-kop-logo';
        var cSpacer = cetak ? 'kop-spacer' : 'spmgu-kop-spacer';

        var logo = KOP.logo
            ? '<img src="' + esc(KOP.logo) + '" alt="Logo" class="' + cLogo + '" onerror="this.style.visibility=\'hidden\'">'
            : '';

        var spacer = KOP.logo ? '<div class="' + cSpacer + '"></div>' : '';

        var sub = (subTeks !== undefined)
            ? subTeks
            : 'Bagian ' + esc(d.bagian) + ' &nbsp;|&nbsp; Kode SPJ ' + esc(d.kode);

        return '<div class="' + (cetak ? 'kop' : 'spmgu-kop') + '">' +
            '<div class="' + (cetak ? 'kop-head' : 'spmgu-kop-head') + '">' +
                logo +
                '<div class="' + (cetak ? 'kop-teks' : 'spmgu-kop-teks') + '">' +
                    '<div class="' + (cetak ? 'instansi' : 'spmgu-kop-instansi') + '">' + esc(KOP.instansi) + '<br>' + esc(KOP.daerah) + '</div>' +
                    '<div class="' + (cetak ? 'alamat' : 'spmgu-kop-alamat') + '">' + esc(KOP.alamat) + '</div>' +
                '</div>' +
                spacer +
            '</div>' +
            '<div class="' + (cetak ? 'judul' : 'spmgu-kop-judul') + '">' + esc(KOP.judul) + '</div>' +
            '<div class="' + (cetak ? 'sub' : 'spmgu-kop-sub') + '">' + sub + '</div>' +
            '</div>';
    }

    /* info singkat SPJ di bawah kop (tanpa rincian dokumen) */
    function barisDetail(d) {
        return [
            ['Kode SPJ', d.kode],
            ['Bagian', d.bagian],
            ['Nama Kegiatan', d.kegiatan],
            ['Status', 'Tahap SPMGU'],
            ['GU (Ganti Uang)', d.gu || '-'],
            ['Tanggal Masuk SPMGU', d.masuk],
            ['Anggaran Diajukan', d.anggaran],
            ['Nominal Cair', d.nominal]
        ];
    }

    function htmlInfo(d, cetak) {
        return barisDetail(d).map(function (r) {
            return cetak
                ? '<div class="baris"><dt>' + esc(r[0]) + '</dt><dd>' + esc(r[1]) + '</dd></div>'
                : '<div class="spmgu-detail-row"><dt>' + esc(r[0]) + '</dt><dd>' + esc(r[1]) + '</dd></div>';
        }).join('');
    }

    /* TABEL RINCIAN BELANJA:
       Kode Rekening | Uraian | Anggaran | Realisasi SPJ Periode Ini |
       Akumulasi SPJ Sebelumnya | Sisa Anggaran
       Dikelompokkan per Kegiatan / Sub Kegiatan. */
    function htmlRincian(rincian, cetak) {
        var judulCls = cetak ? 'rinci-judul' : 'spmgu-rinci-judul';
        var judul = '<div class="' + judulCls + '">Rincian Belanja</div>';

        var adaBaris = rincian.some(function (g) { return g.rows && g.rows.length; });

        if (!adaBaris) {
            return judul + '<div class="' + (cetak ? 'kosong' : 'spmgu-rinci-kosong') + '">Belum ada rincian belanja pada SPJ ini.</div>';
        }

        var tAng = 0, tPer = 0, tAkm = 0, tSisa = 0;

        var h = '<table class="' + (cetak ? 'rinci' : 'spmgu-rinci') + '">' +
            '<thead><tr>' +
            '<th style="width:130px">Kode Rekening</th>' +
            '<th>Uraian</th>' +
            '<th style="width:120px">Anggaran (Rp)</th>' +
            '<th style="width:130px">Realisasi SPJ<br>Periode Ini (Rp)</th>' +
            '<th style="width:130px">Akumulasi SPJ<br>Sebelumnya (Rp)</th>' +
            '<th style="width:120px">Sisa Anggaran (Rp)</th>' +
            '</tr></thead><tbody>';

        rincian.forEach(function (g) {
            if (!g.rows || !g.rows.length) return;

            h += '<tr class="grup"><td colspan="6">' +
                'Kegiatan ' + esc(g.kode_kegiatan) + ' - ' + esc(g.nama_kegiatan) +
                ' &nbsp;|&nbsp; Sub Kegiatan ' + esc(g.kode_sub) + ' - ' + esc(g.nama_sub) +
                '</td></tr>';

            g.rows.forEach(function (r) {
                tAng  += Number(r.anggaran)  || 0;
                tPer  += Number(r.periode)   || 0;
                tAkm  += Number(r.akumulasi) || 0;
                tSisa += Number(r.sisa)      || 0;

                h += '<tr>' +
                    '<td class="kode">' + esc(r.kode) + '</td>' +
                    '<td>' + esc(r.uraian) + '</td>' +
                    '<td class="num">' + rp(r.anggaran) + '</td>' +
                    '<td class="num">' + rp(r.periode) + '</td>' +
                    '<td class="num">' + rp(r.akumulasi) + '</td>' +
                    '<td class="num">' + rp(r.sisa) + '</td>' +
                    '</tr>';
            });
        });

        h += '<tr class="total"><td colspan="2" style="text-align:right">Jumlah</td>' +
            '<td class="num">' + rp(tAng) + '</td>' +
            '<td class="num">' + rp(tPer) + '</td>' +
            '<td class="num">' + rp(tAkm) + '</td>' +
            '<td class="num">' + rp(tSisa) + '</td></tr>';

        h += '</tbody></table>';

        return judul + (cetak ? h : '<div class="spmgu-rinci-wrap">' + h + '</div>');
    }

    /* cetak satu SPJ (tombol printer di kolom Aksi) - detail lengkap */
    function cetakDetail(d) {
        cetakWindow('Detail SPJ ' + d.kode,
            htmlKop(d, true) +
            '<dl>' + htmlInfo(d, true) + '</dl>' +
            htmlRincian(bacaRincian(d), true));
    }

    /* modal detail (tanpa tombol cetak) */
    var modal     = document.getElementById('spmgu-modal');
    var modalBody = document.getElementById('spmgu-modal-body');

    function bukaModal(tr) {
        modalBody.innerHTML =
            htmlKop(tr.dataset, false) +
            '<dl style="margin:0">' + htmlInfo(tr.dataset, false) + '</dl>' +
            htmlRincian(bacaRincian(tr.dataset), false);
        modal.classList.add('is-open');
    }

    function tutupModal() {
        modal.classList.remove('is-open');
    }

    document.addEventListener('click', function (e) {
        var lihat = e.target.closest('.js-lihat');
        var cetak = e.target.closest('.js-cetak-row');

        if (lihat) { bukaModal(lihat.closest('tr')); return; }
        if (cetak) { cetakDetail(cetak.closest('tr').dataset); return; }
        if (e.target === modal) tutupModal();
    });

    document.getElementById('spmgu-modal-x').addEventListener('click', tutupModal);
    document.getElementById('spmgu-modal-tutup').addEventListener('click', tutupModal);

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (modal.classList.contains('is-open')) { tutupModal(); return; }
        if (aktif) {
            var w = aktif;
            tutupSemua();
            P[w].field.focus();
        }
    });


    /* =====================================================
       CETAK REKAP: DIALOG PILIH SPJ
       - Klik "Cetak Semua" (admin) atau "Cetak Bagian" -> dialog pilihan terbuka.
       - Di dialog semua SPJ tercentang secara default; hilangkan centang
         pada SPJ yang tidak mau dicetak.
       - Klik "Cetak" -> rekap dicetak dari SPJ yang tercentang.
       - SPJ yang tersembunyi oleh tab filter GU tidak ikut ditawarkan.
    ===================================================== */

    function semuaBaris() {
        return Array.prototype.slice.call(document.querySelectorAll('tr.spmgu-row[data-spj-id]'));
    }

    /* REKAP: satu kop + satu tabel ringkas, dikelompokkan per bagian.
       Kolom: No | Kode SPJ | Nama Kegiatan | Tgl Masuk SPMGU | Anggaran | Nominal Cair.
       Tiap bagian punya subtotal; kalau lebih dari satu bagian ada total keseluruhan. */
    function htmlRekap(daftarBaris, subJudul) {
        var grup = [], idx = {};

        daftarBaris.forEach(function (tr) {
            var b = tr.dataset.bagian;
            if (idx[b] === undefined) {
                idx[b] = grup.length;
                grup.push({ nama: b, baris: [] });
            }
            grup[idx[b]].baris.push(tr.dataset);
        });

        var no = 0, totAng = 0, totNom = 0;

        var h = '<table class="rekap"><thead><tr>' +
            '<th style="width:30px">No</th>' +
            '<th style="width:110px">Kode SPJ</th>' +
            '<th>Nama Kegiatan</th>' +
            '<th style="width:120px">Tgl Masuk SPMGU</th>' +
            '<th style="width:110px">Anggaran (Rp)</th>' +
            '<th style="width:110px">Nominal Cair (Rp)</th>' +
            '</tr></thead><tbody>';

        grup.forEach(function (g) {
            var subAng = 0, subNom = 0;

            h += '<tr class="grup"><td colspan="6">' + esc(g.nama) + '</td></tr>';

            g.baris.forEach(function (d) {
                var ang = Number(d.anggaranNum) || 0;
                var nom = Number(d.nominalNum) || 0;

                subAng += ang;
                subNom += nom;
                no++;

                h += '<tr>' +
                    '<td class="c">' + no + '</td>' +
                    '<td class="c">' + esc(d.kode) + '</td>' +
                    '<td>' + esc(d.kegiatan) + '</td>' +
                    '<td class="c">' + esc(d.masuk) + '</td>' +
                    '<td class="num">' + rp(ang) + '</td>' +
                    '<td class="num">' + rp(nom) + '</td>' +
                    '</tr>';
            });

            totAng += subAng;
            totNom += subNom;

            h += '<tr class="subtotal"><td colspan="4" style="text-align:right">Subtotal ' + esc(g.nama) + '</td>' +
                '<td class="num">' + rp(subAng) + '</td>' +
                '<td class="num">' + rp(subNom) + '</td></tr>';
        });

        if (grup.length > 1) {
            h += '<tr class="total"><td colspan="4" style="text-align:right">TOTAL (' + no + ' SPJ)</td>' +
                '<td class="num">' + rp(totAng) + '</td>' +
                '<td class="num">' + rp(totNom) + '</td></tr>';
        }

        h += '</tbody></table>';

        return htmlKop({}, true, esc(subJudul) + ' &nbsp;|&nbsp; Periode: ' + esc(PERIODE)) + h;
    }

    function cetakBanyak(daftarBaris, judul, subJudul) {
        if (!daftarBaris.length) {
            setHelp('Pilih minimal satu SPJ untuk dicetak.', true);
            return;
        }

        setHelp(HELP, false);

        cetakWindow(judul, htmlRekap(daftarBaris, subJudul));
    }

    var pilihModal = document.getElementById('spmgu-pilih-modal');
    var pilihJudul = document.getElementById('spmgu-pilih-judul');
    var pilihList  = document.getElementById('spmgu-pilih-list');
    var pilihInfo  = document.getElementById('spmgu-pilih-info');
    var pilihSemua = document.getElementById('spmgu-pilih-semua');
    var pilihCetak = document.getElementById('spmgu-pilih-cetak');

    var pilihScope = { grup: undefined, nama: '' };
    var pilihBaris = [];

    function itemPilih() {
        return Array.prototype.slice.call(pilihList.querySelectorAll('.js-pi'));
    }

    function sinkronPilih() {
        var cek = itemPilih();
        var n = cek.filter(function (c) { return c.checked; }).length;

        pilihInfo.textContent = n + ' dari ' + cek.length + ' SPJ dipilih';
        pilihCetak.disabled = n === 0;

        pilihSemua.checked = cek.length > 0 && n === cek.length;
        pilihSemua.indeterminate = n > 0 && n < cek.length;

        Array.prototype.forEach.call(pilihList.querySelectorAll('.js-pi-grup'), function (cb) {
            var anak = cek.filter(function (c) { return c.dataset.g === cb.dataset.g; });
            var on = anak.filter(function (c) { return c.checked; }).length;

            cb.checked = anak.length > 0 && on === anak.length;
            cb.indeterminate = on > 0 && on < anak.length;
        });
    }

    /* grup undefined = semua bagian (Cetak Semua), selain itu hanya bagian tersebut */
    function bukaPilih(grup, nama) {
        pilihScope = { grup: grup, nama: nama || '' };

        pilihBaris = semuaBaris().filter(function (tr) {
            return tr.style.display !== 'none' &&
                   (grup === undefined || tr.dataset.grup === String(grup));
        });

        var kelompok = [], idx = {};

        pilihBaris.forEach(function (tr, i) {
            var b = tr.dataset.bagian;
            if (idx[b] === undefined) {
                idx[b] = kelompok.length;
                kelompok.push({ nama: b, item: [] });
            }
            kelompok[idx[b]].item.push({ i: i, d: tr.dataset });
        });

        var banyakBagian = kelompok.length > 1;
        var h = '';

        kelompok.forEach(function (g, gi) {
            if (banyakBagian) {
                h += '<label class="spmgu-pilih-grup">' +
                    '<input type="checkbox" class="spmgu-cek js-pi-grup" data-g="' + gi + '" checked>' +
                    '<span>' + esc(g.nama) + '</span></label>';
            }

            g.item.forEach(function (x) {
                h += '<label class="spmgu-pilih-item">' +
                    '<input type="checkbox" class="spmgu-cek js-pi" data-i="' + x.i + '" data-g="' + gi + '" checked>' +
                    '<span class="spmgu-pilih-kode">' + esc(x.d.kode) + '</span>' +
                    '<span class="spmgu-pilih-nama">' + esc(x.d.kegiatan) + '</span>' +
                    '<span class="spmgu-pilih-ang">' + esc(x.d.anggaran) + '</span>' +
                    '</label>';
            });
        });

        pilihList.innerHTML = h;
        pilihJudul.textContent = grup === undefined ? 'Cetak Semua SPJ' : 'Cetak SPJ Bagian ' + nama;

        sinkronPilih();
        pilihModal.classList.add('is-open');
    }

    function tutupPilih() {
        pilihModal.classList.remove('is-open');
    }

    pilihList.addEventListener('change', function (e) {
        var t = e.target;

        if (t.classList.contains('js-pi-grup')) {
            itemPilih().forEach(function (c) {
                if (c.dataset.g === t.dataset.g) c.checked = t.checked;
            });
        }

        sinkronPilih();
    });

    pilihSemua.addEventListener('change', function () {
        var on = pilihSemua.checked;
        itemPilih().forEach(function (c) { c.checked = on; });
        sinkronPilih();
    });

    pilihCetak.addEventListener('click', function () {
        var dipilih = [];

        itemPilih().forEach(function (c) {
            if (c.checked) dipilih.push(pilihBaris[parseInt(c.dataset.i, 10)]);
        });

        if (!dipilih.length) return;

        var scope = pilihScope;
        tutupPilih();

        if (scope.grup === undefined) {
            cetakBanyak(dipilih, 'Rekap ' + dipilih.length + ' SPJ', 'Rekapitulasi SPJ Tahap SPMGU');
        } else {
            cetakBanyak(dipilih, 'Rekap SPJ Bagian ' + scope.nama, 'Rekapitulasi SPJ Tahap SPMGU Bagian ' + scope.nama);
        }
    });

    document.getElementById('spmgu-pilih-x').addEventListener('click', tutupPilih);
    document.getElementById('spmgu-pilih-batal').addEventListener('click', tutupPilih);

    pilihModal.addEventListener('click', function (e) {
        if (e.target === pilihModal) tutupPilih();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && pilihModal.classList.contains('is-open')) tutupPilih();
    });

    document.addEventListener('click', function (e) {
        var semua  = e.target.closest('.js-cetak-semua');
        var bagian = e.target.closest('.js-cetak-bagian');

        if (semua) {
            bukaPilih(undefined, '');
            return;
        }

        if (bagian) {
            bukaPilih(bagian.dataset.grup, bagian.dataset.nama || '');
        }
    });


    /* =====================================================
       TAB FILTER GU (semua pengguna)
       Semua / Belum masuk GU / GU n. Berjalan di browser, tanpa reload.
    ===================================================== */

    var hookFilter = null;   /* diisi di blok admin untuk mereset centang saat pindah tab */

    /* TOTAL KESELURUHAN: jumlah anggaran semua SPJ yang sedang tampil di tab aktif */
    function hitungTotal() {
        var nilai = document.getElementById('spmgu-total-nilai');
        var jml   = document.getElementById('spmgu-total-n');
        if (!nilai) return;

        var total = 0, n = 0;

        semuaBaris().forEach(function (tr) {
            if (tr.style.display === 'none') return;
            total += Number(tr.dataset.anggaranNum) || 0;
            n++;
        });

        nilai.textContent = 'Rp ' + rp(total);
        if (jml) jml.textContent = '(' + n + ' SPJ)';
    }

    function terapkanFilter(f) {
        document.querySelectorAll('.gu-tab').forEach(function (t) {
            t.classList.toggle('is-on', t.dataset.f === f);
        });

        var grupTampil = {};

        semuaBaris().forEach(function (tr) {
            var guId   = tr.dataset.guId || '';
            var tampil = f === 'semua' || (f === 'belum' && guId === '') || guId === f;

            tr.style.display = tampil ? '' : 'none';
            if (tampil) grupTampil[tr.dataset.grup] = true;
        });

        document.querySelectorAll('tr.spmgu-group').forEach(function (g) {
            var b = g.querySelector('.js-cetak-bagian');
            g.style.display = (b && grupTampil[b.dataset.grup]) ? '' : 'none';
        });

        /* subtotal per bagian hanya akurat untuk tampilan "Semua" */
        document.querySelectorAll('tr.spmgu-subtotal').forEach(function (s) {
            s.style.display = f === 'semua' ? '' : 'none';
        });

        document.querySelectorAll('.gu-banner').forEach(function (b) {
            b.hidden = b.dataset.banner !== f;
        });

        hitungTotal();

        if (hookFilter) hookFilter();
    }

    document.querySelectorAll('.gu-tab').forEach(function (t) {
        t.addEventListener('click', function () { terapkanFilter(t.dataset.f); });
    });

    hitungTotal();


    /* =====================================================
       GU (GANTI UANG) -- hanya aktif untuk admin
       - Centang SPJ yang belum punya GU -> bar bawah menampilkan ringkasan.
       - Tujuan: GU baru (nomor berikutnya) atau salah satu GU draft.
       - Aksi pada GU (banner tab): Ajukan, SP2D Cair (nomor + tanggal), Hapus (hanya draft).
       - Aksi pada SPJ (kolom Aksi): Keluarkan dari GU (hanya GU draft / diajukan).
       Semua dikirim sebagai form POST biasa (dengan _method untuk PATCH/DELETE),
       lalu halaman dimuat ulang oleh controller.
    ===================================================== */

    if (GUCFG.bolehGu) {

        var gkModal   = document.getElementById('spmgu-gk-modal');
        var gkJudul   = document.getElementById('spmgu-gk-judul');
        var gkTeks    = document.getElementById('spmgu-gk-teks');
        var gkTanggal = document.getElementById('spmgu-gk-tanggal');
        var gkSp2d    = document.getElementById('spmgu-gk-sp2d');
        var gkJumlah  = document.getElementById('spmgu-gk-jumlah');
        var gkTotal   = document.getElementById('spmgu-gk-total');
        var gkError   = document.getElementById('spmgu-gk-error');
        var gkOk      = document.getElementById('spmgu-gk-ok');

        var gkAksi = null;

        function urlGu(kunci, id) {
            return (GUCFG.url[kunci] || '').replace('__ID__', id === undefined ? '' : id);
        }

        /* kirim form POST (dengan spoofing method) ke server */
        function kirimForm(url, method, pasangan) {
            var f = document.createElement('form');
            f.method = 'POST';
            f.action = url;
            f.style.display = 'none';

            var tambah = function (nama, nilai) {
                var i = document.createElement('input');
                i.type = 'hidden';
                i.name = nama;
                i.value = nilai;
                f.appendChild(i);
            };

            tambah('_token', GUCFG.csrf);
            if (method !== 'POST') tambah('_method', method);

            pasangan.forEach(function (p) { tambah(p[0], p[1]); });

            document.body.appendChild(f);
            f.submit();
        }


        /* ---------- BAR BUNDEL ---------- */

        var barUtama  = document.getElementById('gu-bar-utama');
        var barSub    = document.getElementById('gu-bar-sub');
        var barAksi   = document.getElementById('gu-bar-aksi');
        var barTujuan = document.getElementById('gu-bar-tujuan');
        var barBuat   = document.getElementById('gu-bar-buat');
        var cekSemua  = document.getElementById('gu-cek-semua');

        var HINT  = 'Centang SPJ yang belum masuk GU untuk mulai membuat bundel.';
        var TAHUN = new Date().getFullYear();

        /* baris yang boleh dicentang = tampil di tab aktif dan belum punya GU */
        function barisBisaPilih() {
            return semuaBaris().filter(function (tr) {
                return !tr.dataset.guId && tr.style.display !== 'none';
            });
        }

        function cekDi(tr) {
            return tr.querySelector('.js-baris-cek');
        }

        function namaTujuan() {
            if (barTujuan.value === '') return 'GU ' + GUCFG.guBerikutnya;
            return barTujuan.options[barTujuan.selectedIndex].text.replace(' (draft)', '');
        }

        var SALDO_MINUS = Number(GUCFG.saldo) < 0;

        function segarkanBar() {

            /* saldo UP minus: SPJ tidak bisa dimasukkan ke GU sama sekali */
            if (SALDO_MINUS) {
                semuaBaris().forEach(function (tr) {
                    var c = cekDi(tr);
                    if (c && !tr.dataset.guId) { c.checked = false; c.disabled = true; }
                });

                if (cekSemua) { cekSemua.checked = false; cekSemua.indeterminate = false; cekSemua.disabled = true; }

                document.getElementById('gu-bar').classList.add('is-minus');
                barUtama.textContent = Number(GUCFG.modal) <= 0
                    ? 'Modal awal UP belum diisi, saldo UP minus (Rp ' + rp(GUCFG.saldo) + '). Isi modal awal UP dulu.'
                    : 'Saldo UP minus (Rp ' + rp(GUCFG.saldo) + '). SPJ belum bisa dimasukkan ke GU.';
                barUtama.classList.remove('is-hint');
                barSub.hidden = true;
                barAksi.hidden = true;
                return;
            }

            var bisa    = barisBisaPilih();
            var dipilih = bisa.filter(function (tr) { return cekDi(tr).checked; });
            var total   = 0;

            /* badge & sorotan baris */
            semuaBaris().forEach(function (tr) {
                if (tr.dataset.guId) return;

                var badge = tr.querySelector('.js-badge');
                var c = cekDi(tr);
                var on = !!(c && c.checked && tr.style.display !== 'none');

                tr.classList.toggle('is-dipilih', on);
                badge.textContent = on ? 'Akan masuk ' + namaTujuan() : badge.dataset.awal;
                badge.className = 'spmgu-gu-badge js-badge ' + (on ? 'is-akan' : 'is-belum');
            });

            dipilih.forEach(function (tr) { total += Number(tr.dataset.anggaranNum) || 0; });

            if (cekSemua) {
                cekSemua.checked = bisa.length > 0 && dipilih.length === bisa.length;
                cekSemua.indeterminate = dipilih.length > 0 && dipilih.length < bisa.length;
                cekSemua.disabled = bisa.length === 0;
            }

            if (!dipilih.length) {
                barUtama.textContent = HINT;
                barUtama.classList.add('is-hint');
                barSub.hidden = true;
                barAksi.hidden = true;
                return;
            }

            barUtama.textContent = dipilih.length + ' SPJ dipilih · Rp ' + rp(total);
            barUtama.classList.remove('is-hint');

            barSub.textContent = barTujuan.value === ''
                ? 'Akan dibundel sebagai GU ke-' + GUCFG.guBerikutnya + ' tahun ' + TAHUN
                : 'Akan ditambahkan ke ' + namaTujuan();

            /* peringatan: GU baru bisa diajukan kalau saldo UP mencukupi */
            if (total > Number(GUCFG.saldo)) {
                barSub.textContent += ' · Total melebihi saldo UP (Rp ' + rp(GUCFG.saldo) + '), belum bisa diajukan sampai saldo cukup';
            }

            barSub.hidden = false;

            barBuat.textContent = barTujuan.value === ''
                ? 'Buat GU ' + GUCFG.guBerikutnya + ' dari ' + dipilih.length + ' SPJ'
                : 'Masukkan ' + dipilih.length + ' SPJ ke ' + namaTujuan();

            barAksi.hidden = false;
        }

        /* pindah tab = hapus semua centang */
        hookFilter = function () {
            semuaBaris().forEach(function (tr) {
                var c = cekDi(tr);
                if (c && !c.disabled) c.checked = false;
            });
            segarkanBar();
        };

        document.addEventListener('change', function (e) {
            if (e.target.classList.contains('js-baris-cek')) segarkanBar();
        });

        if (cekSemua) {
            cekSemua.addEventListener('change', function () {
                barisBisaPilih().forEach(function (tr) { cekDi(tr).checked = cekSemua.checked; });
                segarkanBar();
            });
        }

        barTujuan.addEventListener('change', segarkanBar);

        barBuat.addEventListener('click', function () {
            var pasangan = [];

            barisBisaPilih().forEach(function (tr) {
                if (cekDi(tr).checked) pasangan.push([GUCFG.fields.spj + '[]', tr.dataset.spjId]);
            });

            if (!pasangan.length) return;

            if (barTujuan.value === '') kirimForm(urlGu('store'), 'POST', pasangan);
            else kirimForm(urlGu('tambah', barTujuan.value), 'POST', pasangan);
        });

        segarkanBar();


        /* ---------- KONFIRMASI AKSI GU ---------- */

        var TEKS_AKSI = {
            ajukan:    { judul: 'Ajukan GU',  isi: 'Ajukan {GU}? Saldo UP berkurang Rp {TOTAL}. Setelah diajukan, SPJ tidak bisa ditambah lagi, tapi masih bisa dikeluarkan.', method: 'PATCH',  tombol: 'Ajukan' },
            cairkan:   { judul: 'SP2D Cair',  isi: 'Tandai {GU} sudah SP2D cair. Isi nomor SP2D, jumlah SP2D, dan tanggal pencairan. Saldo UP bertambah sesuai jumlah SP2D yang diinput.', method: 'PATCH',  tombol: 'Tandai Cair' },
            destroy:   { judul: 'Hapus GU',   isi: 'Hapus {GU}? SPJ di dalamnya akan dilepas dari GU ini.',                    method: 'DELETE', tombol: 'Hapus' },
            keluarkan: { judul: 'Keluarkan SPJ dari GU', isi: '', method: 'DELETE', tombol: 'Keluarkan' }
        };

        function tampilError(pesan) {
            gkError.textContent = pesan;
            gkError.style.display = pesan ? 'block' : 'none';
        }

        function bukaKonfirmasi(act, id, label, total) {
            var t = TEKS_AKSI[act];
            if (!t) return;

            gkAksi = { act: act, id: id, total: Number(total) || 0 };

            gkJudul.textContent = t.judul;
            gkTeks.textContent  = t.isi.replace('{GU}', label).replace('{TOTAL}', rp(gkAksi.total));
            gkOk.textContent    = t.tombol;

            gkTanggal.style.display = (act === 'cairkan') ? 'block' : 'none';
            gkTanggal.value = (act === 'cairkan') ? isoHariIni : '';

            gkSp2d.style.display = (act === 'cairkan') ? 'block' : 'none';
            gkSp2d.value = '';

            /* jumlah SP2D: diisi awal dengan total SPJ di GU ini, boleh diubah sesuai SP2D asli */
            gkJumlah.style.display = (act === 'cairkan') ? 'block' : 'none';
            gkJumlah.value = (act === 'cairkan' && gkAksi.total > 0) ? Math.round(gkAksi.total) : '';

            gkTotal.style.display = (act === 'cairkan') ? 'block' : 'none';
            gkTotal.textContent = 'Total SPJ di GU ini: Rp ' + rp(gkAksi.total) + '. Jumlah SP2D tidak boleh lebih dari ini.';

            tampilError('');

            gkModal.classList.add('is-open');

            if (act === 'cairkan') gkSp2d.focus();
        }

        function tutupKonfirmasi() {
            gkModal.classList.remove('is-open');
            gkAksi = null;
        }

        gkSp2d.addEventListener('input', function () { tampilError(''); });
        gkJumlah.addEventListener('input', function () { tampilError(''); });

        gkOk.addEventListener('click', function () {
            if (!gkAksi) return;

            var t = TEKS_AKSI[gkAksi.act];
            var pasangan = [];

            /* mengajukan GU mengurangi saldo UP: tolak kalau saldo tidak cukup */
            if (gkAksi.act === 'ajukan' && gkAksi.total > Number(GUCFG.saldo)) {
                tampilError('Saldo UP tidak cukup (saldo Rp ' + rp(GUCFG.saldo) + ', total GU Rp ' + rp(gkAksi.total) + '). Input SP2D GU sebelumnya dulu atau kurangi SPJ di GU ini.');
                return;
            }

            if (gkAksi.act === 'cairkan') {

                /* nomor SP2D WAJIB diisi */
                if (gkSp2d.value.trim() === '') {
                    tampilError('Nomor SP2D wajib diisi.');
                    gkSp2d.focus();
                    return;
                }

                /* jumlah SP2D WAJIB diisi, > 0, dan tidak melebihi total SPJ di GU */
                var jumlahSp2d = Number(gkJumlah.value);

                if (!gkJumlah.value || !(jumlahSp2d > 0)) {
                    tampilError('Jumlah SP2D wajib diisi.');
                    gkJumlah.focus();
                    return;
                }

                if (gkAksi.total > 0 && jumlahSp2d > gkAksi.total) {
                    tampilError('Jumlah SP2D melebihi total SPJ di GU ini (Rp ' + rp(gkAksi.total) + ').');
                    gkJumlah.focus();
                    return;
                }

                if (!gkTanggal.value) {
                    tampilError('Tanggal SP2D cair wajib diisi.');
                    gkTanggal.focus();
                    return;
                }

                pasangan.push([GUCFG.fields.tanggal, gkTanggal.value]);
                pasangan.push([GUCFG.fields.sp2d, gkSp2d.value.trim()]);
                pasangan.push([GUCFG.fields.jumlah, String(Math.round(jumlahSp2d))]);
            }

            /* keluarkan SPJ dari GU: kirim id SPJ yang dipilih */
            if (gkAksi.act === 'keluarkan') {
                pasangan.push([GUCFG.fields.spj + '[]', gkAksi.spjId]);
            }

            kirimForm(urlGu(gkAksi.act, gkAksi.id), t.method, pasangan);
        });

        document.getElementById('spmgu-gk-x').addEventListener('click', tutupKonfirmasi);
        document.getElementById('spmgu-gk-batal').addEventListener('click', tutupKonfirmasi);

        gkModal.addEventListener('click', function (e) {
            if (e.target === gkModal) tutupKonfirmasi();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && gkModal.classList.contains('is-open')) tutupKonfirmasi();
        });

        /* tombol aksi GU di banner */
        document.addEventListener('click', function (e) {
            var aksi = e.target.closest('.js-gu-aksi');
            if (aksi) bukaKonfirmasi(aksi.dataset.act, aksi.dataset.id, aksi.dataset.label || '', aksi.dataset.total || 0);
        });

        /* tombol "Keluarkan dari GU" di kolom Aksi (per SPJ) */
        document.addEventListener('click', function (e) {
            var k = e.target.closest('.js-keluarkan');
            if (!k) return;

            bukaKonfirmasi('keluarkan', k.dataset.guId, k.dataset.label || '', 0);
            gkAksi.spjId = k.dataset.spjId;

            gkTeks.textContent = 'Keluarkan SPJ ' + k.dataset.kode + ' dari ' + k.dataset.label + '? ' +
                (k.dataset.status === 'diajukan'
                    ? 'Total GU berkurang dan saldo UP bertambah sebesar nominal SPJ ini.'
                    : 'SPJ kembali ke daftar "Belum masuk GU".');
        });


        /* ---------- ISI ULANG KAS UP (pop up) ----------
           Tombol Simpan baru aktif kalau nomor SP2D, jumlah (> 0), dan tanggal sudah terisi. */

        var iuModal   = document.getElementById('spmgu-iu-modal');
        var iuForm    = document.getElementById('spmgu-iu-form');
        var iuSp2d    = document.getElementById('spmgu-iu-sp2d');
        var iuJumlah  = document.getElementById('spmgu-iu-jumlah');
        var iuTanggal = document.getElementById('spmgu-iu-tanggal');
        var iuOk      = document.getElementById('spmgu-iu-ok');
        var iuError   = document.getElementById('spmgu-iu-error');

        function iuAngka() {
            return Number(iuJumlah.value.replace(/[^0-9]/g, '')) || 0;
        }

        function iuSiap() {
            var ok = iuSp2d.value.trim() !== '' && iuAngka() > 0 && iuTanggal.value !== '';
            iuOk.disabled = !ok;
            return ok;
        }

        function iuPesan(pesan) {
            iuError.textContent = pesan;
            iuError.style.display = pesan ? 'block' : 'none';
        }

        function bukaIsiUlang() {
            iuSp2d.value    = '';
            iuJumlah.value  = '';
            iuTanggal.value = isoHariIni;
            iuPesan('');
            iuSiap();
            iuModal.classList.add('is-open');
            iuSp2d.focus();
        }

        function tutupIsiUlang() {
            iuModal.classList.remove('is-open');
        }

        /* jumlah diformat 5.000.000 selagi diketik */
        iuJumlah.addEventListener('input', function () {
            var n = iuAngka();
            iuJumlah.value = n > 0 ? n.toLocaleString('id-ID') : '';
            iuPesan('');
            iuSiap();
        });

        iuSp2d.addEventListener('input', function () { iuPesan(''); iuSiap(); });
        iuTanggal.addEventListener('input', function () { iuPesan(''); iuSiap(); });

        iuForm.addEventListener('submit', function (e) {
            if (iuSp2d.value.trim() === '') {
                e.preventDefault();
                iuPesan('Nomor SP2D wajib diisi.');
                iuSp2d.focus();
                return;
            }

            if (iuAngka() <= 0) {
                e.preventDefault();
                iuPesan('Jumlah isi ulang wajib diisi.');
                iuJumlah.focus();
                return;
            }

            if (iuTanggal.value === '') {
                e.preventDefault();
                iuPesan('Tanggal SP2D wajib diisi.');
                iuTanggal.focus();
            }
        });

        document.addEventListener('click', function (e) {
            if (e.target.closest('.js-isi-ulang')) bukaIsiUlang();
        });

        document.getElementById('spmgu-iu-x').addEventListener('click', tutupIsiUlang);
        document.getElementById('spmgu-iu-batal').addEventListener('click', tutupIsiUlang);

        iuModal.addEventListener('click', function (e) {
            if (e.target === iuModal) tutupIsiUlang();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && iuModal.classList.contains('is-open')) tutupIsiUlang();
        });
    }

})();
</script>

@if ($bolehGu)
    @include('backend.spj.hapus', ['kembali' => 'spmgu'])
@endif

@endsection