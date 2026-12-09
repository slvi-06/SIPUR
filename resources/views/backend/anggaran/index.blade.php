@extends('layouts.app')

@section('title', 'Kegiatan & Dokumen - SIPUR')

@section('content')

@php
    $user = auth()->user();

    $bagianUser = optional($user->bagian)->nama
        ?? (is_string($user->bagian) ? $user->bagian : '-');

    $isAdmin = in_array($user->role ?? '', ['admin', 'super_admin'], true);

    $indexRoute = $isAdmin
        ? 'admin.anggaran.index'
        : 'user.anggaran.index';

    $storeKegiatanRoute = $isAdmin
        ? 'admin.anggaran.storeKegiatan'
        : 'user.anggaran.storeKegiatan';

    $storeSubKegiatanRoute = $isAdmin
        ? 'admin.anggaran.storeSubKegiatan'
        : 'user.anggaran.storeSubKegiatan';

    /*
     * Route tombol "Buka Semester Baru".
     * GANTI nilai ini kalau nama route di routes/web.php berbeda.
     * Kalau route belum ada, tombolnya otomatis tidak ditampilkan
     * (tidak error).
     */
    $bukaSemesterRoute = 'admin.anggaran.bukaSemesterBaru';

    // Label semester berikutnya (dikirim controller), contoh: "Semester 2 - 2026"
    $semesterBerikutLabel = $semesterBerikutLabel ?? 'semester berikutnya';

    $bisaBukaSemester = $isAdmin && \Illuminate\Support\Facades\Route::has($bukaSemesterRoute);

    /*
     * Route ikon pensil "Edit Total Anggaran" (kartu Total Anggaran SETDA).
     * GANTI nilai ini kalau nama route di routes/web.php berbeda.
     * Kalau route belum ada, ikon pensilnya otomatis tidak ditampilkan
     * (tidak error).
     */
    $updateTotalRoute = 'admin.anggaran-master.updateTotal';

    $bisaEditTotal = $isAdmin && \Illuminate\Support\Facades\Route::has($updateTotalRoute);

    /*
     * BARU - Route "Import Master Anggaran" (file Excel SPD).
     * Menerima field `file` (xlsx/xls/csv) lewat POST multipart.
     * GANTI nilai ini kalau nama route di routes/web.php berbeda.
     * Kalau route belum ada, form impornya otomatis tidak ditampilkan
     * (kartu tetap tampil, tidak error).
     */
    $importMasterRoute = 'admin.anggaran.importMaster';

    $bisaImportMaster = $isAdmin && \Illuminate\Support\Facades\Route::has($importMasterRoute);

    /*
     * BARU - Info impor terakhir (dikirim controller, boleh null).
     * Bentuk: [
     *   'waktu' => '2026-11-21 14:05:00',   // string / Carbon
     *   'oleh'  => 'Admin SETDA',
     *   'file'  => 'master-anggaran-2026.xlsx',
     *   'naik'  => 2, 'turun' => 1, 'baru' => 4, 'tetap' => 12,
     * ]
     */
    $importTerakhir = $importTerakhir ?? null;

    /*
     * BARU - Penulisan tanggal dan jam ("21 Nov 2026, 14:05").
     * Dipakai untuk info impor terakhir, tanggal di tiap Sub Kegiatan,
     * dan tanggal di kartu Total Anggaran SETDA.
     */
    $formatWaktu = function ($waktu) {
        return $waktu
            ? \Carbon\Carbon::parse($waktu)->translatedFormat('d M Y, H:i')
            : null;
    };

    /*
     * BARU - Tanggal dan jam admin terakhir memasukkan / mengubah
     * Total Anggaran SETDA (tampil di kartu "Total Anggaran SETDA").
     * Dikirim controller:
     *   $totalAnggaranDiperbaruiAt   : waktu terakhir total diisi/diubah (Carbon / string, boleh null)
     *   $totalAnggaranDiperbaruiOleh : nama admin yang memasukkan (string, boleh null)
     * Kalau belum dikirim, bagian tanggalnya otomatis tidak ditampilkan.
     */
    $totalDiperbaruiAt = $formatWaktu($totalAnggaranDiperbaruiAt ?? null);
    $totalDiperbaruiOleh = $totalAnggaranDiperbaruiOleh ?? null;

    // Pagu per semester (dikirim controller). Kalau belum ada dianggap 0.
    $paguSemester1 = (float) ($paguSemester1 ?? 0);
    $paguSemester2 = (float) ($paguSemester2 ?? 0);

    // $bagians hanya dikirim controller admin; untuk user dibuat kosong supaya tidak error
    $bagians = $bagians ?? collect();

    // Tabel Sub Kegiatan: admin menerima paginator ($subKegiatanTabel),
    // user menerima koleksi biasa.
    $tabelSub = $subKegiatanTabel ?? $subKegiatans;

    $nomorAwal = method_exists($tabelSub, 'firstItem')
        ? ($tabelSub->firstItem() ?? 1)
        : 1;

    /*
     * Daftar Bagian per Kegiatan.
     * Bagian tersimpan di Sub Kegiatan, jadi dikumpulkan dari Sub Kegiatan
     * yang berada di bawah masing-masing Kegiatan (nama bagian unik).
     */
    $daftarSub = method_exists($subKegiatans, 'getCollection')
        ? $subKegiatans->getCollection()
        : collect($subKegiatans);

    $bagianPerKegiatan = $daftarSub
        ->groupBy('kegiatan_id')
        ->map(function ($group) {
            return $group
                ->map(function ($sub) {
                    return optional($sub->bagian)->nama;
                })
                ->filter()
                ->unique()
                ->values();
        });

    // Label periode pagu (dikirim controller), contoh: "Semester 2 - 2026"
    $semesterLabel = $semesterLabel ?? ('Tahun ' . now()->year);

    /*
     * Khusus admin: Sub Kegiatan dikelompokkan Bagian -> Kegiatan -> Sub Kegiatan.
     * Idealnya controller mengirim $subKegiatanPagu (SEMUA Sub Kegiatan sesuai
     * filter, tanpa paginasi) supaya "Simpan semua" mencakup semua baris.
     * Kalau belum ada, dipakai isi tabel yang sedang tampil.
     */
    $setdaTotal      = (float) ($totalAnggaranSetda ?? 0);
    $setdaTeralokasi = (float) ($totalPaguTeralokasi ?? 0);
    $setdaSisa       = (float) ($sisaAnggaranBisaDialokasikan ?? ($setdaTotal - $setdaTeralokasi));

    /*
     * Batas alokasi semester berjalan (dikirim controller):
     *  - plafon sudah diisi : Pagu Semester berjalan + sisa terbawa
     *                         (maksimal Total Anggaran SETDA).
     *  - plafon belum diisi : Total Anggaran SETDA (aturan lama).
     * Dana semester yang belum dibuka ($paguTerkunci) tidak ikut dihitung.
     */
    $batasAlokasi     = (float) ($batasAlokasi ?? $setdaTotal);
    $plafonAktif      = (bool) ($plafonAktif ?? false);
    $paguTerkunci     = (float) ($paguTerkunci ?? 0);
    $semesterBerjalan = (int) ($semesterBerjalan ?? 1);

    $adaSubPagu = isset($subKegiatanPagu);

    $semuaSubPagu = $adaSubPagu
        ? collect($subKegiatanPagu)
        : (method_exists($tabelSub, 'getCollection') ? $tabelSub->getCollection() : collect($tabelSub));

    $grupBagian = $semuaSubPagu
        ->groupBy(function ($s) {
            return optional($s->bagian)->nama ?? 'Tanpa Bagian';
        })
        ->sortKeys();

    $jumlahSub = $adaSubPagu
        ? $semuaSubPagu->count()
        : (method_exists($tabelSub, 'total') ? $tabelSub->total() : count($tabelSub));
@endphp


<style>

/* =========================================================
   GENERAL
========================================================= */

.agr-wrapper { padding: 28px 30px; max-width: 1500px; margin: 0 auto; }

.agr-page-title { font-size: 24px; font-weight: 700; color: #212529; margin-bottom: 4px; }

.agr-page-subtitle { font-size: 14px; color: #8a8f98; margin: 0; }


/* =========================================================
   SEARCH
========================================================= */

.agr-search-card {
    background: #fff; border: 1px solid #edf0f3; border-radius: 14px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, .05); padding: 16px 20px; margin-bottom: 22px;
}

.agr-search-form { display: flex; align-items: center; gap: 8px; max-width: 680px; }

.agr-search-box { position: relative; flex: 1; }

.agr-search-box i {
    position: absolute; left: 13px; top: 50%; transform: translateY(-50%);
    color: #8a8f98; pointer-events: none;
}

.agr-search-box input {
    width: 100%; height: 40px; border: 1px solid #d9dde2; border-radius: 8px;
    padding: 0 13px 0 38px; font-size: 13px; outline: none;
}

.agr-search-box input:focus { border-color: #185fa5; box-shadow: 0 0 0 3px rgba(24, 95, 165, .10); }

.agr-btn-cari {
    height: 40px; border: none; border-radius: 8px; padding: 0 20px;
    background: #185fa5; color: #fff; font-size: 13px; font-weight: 600;
}

.agr-btn-cari:hover { background: #0c447c; color: #fff; }

.agr-btn-reset {
    height: 40px; border: 1px solid #d9dde2; border-radius: 8px; padding: 0 16px;
    background: #fff; color: #555; font-size: 13px; font-weight: 600;
    text-decoration: none; display: inline-flex; align-items: center;
}

.agr-btn-reset:hover { background: #f7f7f7; color: #333; }


/* =========================================================
   INFO BAGIAN (USER)
========================================================= */

.agr-info {
    display: flex; align-items: center; gap: 10px; background: #e6f1fb; color: #0c447c;
    border-radius: 12px; padding: 12px 16px; font-size: 13px; margin-bottom: 22px;
}

.agr-info i { font-size: 16px; }


/* =========================================================
   CARD SECTION
========================================================= */

.agr-card {
    background: #fff; border: 1px solid #edf0f3; border-radius: 14px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, .05); overflow: hidden; margin-bottom: 24px;
}

.agr-card-header {
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
    flex-wrap: wrap; padding: 16px 20px; border-bottom: 1px solid #edf0f3;
}

.agr-card-title {
    display: flex; align-items: center; gap: 9px; font-size: 16px; font-weight: 700;
    color: #222; margin: 0;
}

.agr-count {
    font-size: 11px; font-weight: 600; color: #70757c; background: #f0f1f3;
    border-radius: 20px; padding: 3px 10px;
}

.agr-semester {
    font-size: 11px; font-weight: 600; color: #0c447c; background: #e6f1fb;
    border-radius: 20px; padding: 3px 10px;
}

.agr-btn-tambah {
    display: inline-flex; align-items: center; gap: 6px; border: none; border-radius: 8px;
    padding: 8px 15px; background: #185fa5; color: #fff; font-size: 12px; font-weight: 600;
    white-space: nowrap;
}

.agr-btn-tambah:hover { background: #0c447c; color: #fff; }

.agr-btn-tambah:disabled { opacity: .45; cursor: not-allowed; }

/* Kelompok tombol di header kartu Pagu Anggaran */
.agr-header-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

.agr-btn-semester {
    display: inline-flex; align-items: center; gap: 6px; border: 1px solid #185fa5;
    border-radius: 8px; padding: 7px 15px; background: #fff; color: #185fa5;
    font-size: 12px; font-weight: 600; white-space: nowrap;
}

.agr-btn-semester:hover { background: #e6f1fb; color: #0c447c; border-color: #0c447c; }


/* =========================================================
   TABLE
========================================================= */

.agr-table-wrapper { overflow-x: auto; }

.agr-table { width: 100%; min-width: 760px; border-collapse: collapse; font-size: 13px; }

.agr-table thead th {
    background: #185fa5; color: #fff; font-weight: 600; padding: 13px 14px;
    border: none; text-align: left; white-space: nowrap;
}

.agr-table tbody td {
    padding: 13px 14px; border-bottom: 1px solid #edf0f3; color: #333; vertical-align: middle;
}

.agr-table tbody tr { transition: .15s ease; }

.agr-table tbody tr:hover { background: #f6faff; }

.agr-table tbody tr:last-child td { border-bottom: none; }

.agr-center { text-align: center !important; }

.agr-num { text-align: right !important; font-variant-numeric: tabular-nums; }

.agr-no { text-align: center; color: #8a8f98; }

.agr-kode { font-weight: 700; color: #185fa5; white-space: nowrap; }

.agr-muted { color: #70757c; }


/* =========================================================
   PILL BAGIAN
========================================================= */

.agr-pill-wrap { display: flex; flex-wrap: wrap; gap: 6px; }

.agr-pill {
    display: inline-flex; align-items: center; justify-content: center; padding: 4px 12px;
    border-radius: 20px; font-size: 11px; font-weight: 600; white-space: nowrap;
}

.agr-pill-bagian { background: #e6f1fb; color: #0c447c; }

.agr-pill-umum { background: #fff3cd; color: #946c00; }


/* =========================================================
   TOMBOL EDIT PAGU (di sebelah kolom pagu)
========================================================= */

.agr-btn-edit {
    flex: 0 0 auto;
    display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px;
    border: none; border-radius: 8px; background: #e6f1fb; color: #185fa5; font-size: 14px;
    transition: .15s ease;
}

.agr-btn-edit:hover { background: #185fa5; color: #fff; }

/* Saat baris sedang diedit, tombol berubah jadi "batal" (X) */
.agr-btn-edit.is-aktif { background: #fcebeb; color: #a32d2d; }

.agr-btn-edit.is-aktif:hover { background: #a32d2d; color: #fff; }


/* =========================================================
   EMPTY
========================================================= */

.agr-empty { text-align: center; padding: 45px 15px !important; color: #8a8f98 !important; }

.agr-empty i { display: block; font-size: 38px; margin-bottom: 10px; }


/* =========================================================
   MODAL
========================================================= */

.agr-modal .modal-content { border: none; border-radius: 14px; overflow: hidden; }

.agr-modal .modal-header { background: #185fa5; color: #fff; border-bottom: none; padding: 15px 20px; }

.agr-modal .modal-title { font-size: 16px; font-weight: 700; }

.agr-modal .btn-close { filter: invert(1) grayscale(100%) brightness(200%); }

.agr-modal .modal-body { padding: 20px; }

.agr-modal .form-label { font-size: 13px; font-weight: 600; color: #444; }

.agr-modal .form-control:focus,
.agr-modal .form-select:focus { border-color: #185fa5; box-shadow: 0 0 0 3px rgba(24, 95, 165, .10); }

.agr-modal .modal-footer { border-top: 1px solid #edf0f3; padding: 14px 20px; }

.agr-modal .btn-simpan { background: #185fa5; border-color: #185fa5; color: #fff; font-weight: 600; }

.agr-modal .btn-simpan:hover { background: #0c447c; border-color: #0c447c; }


/* =========================================================
   FILTER ADMIN, PENANDA, PAGINATION
========================================================= */

.agr-search-form.has-filter { max-width: 100%; flex-wrap: wrap; }

.agr-search-form.has-filter .agr-search-box { flex: 1 1 280px; }

.agr-filter-select {
    height: 40px; border: 1px solid #d9dde2; border-radius: 8px; padding: 0 12px;
    font-size: 13px; background: #fff; color: #333; max-width: 220px;
}

.agr-filter-select:focus { border-color: #185fa5; box-shadow: 0 0 0 3px rgba(24, 95, 165, .10); outline: none; }

.agr-pill-belum {
    margin-left: 8px; padding: 2px 9px; background: #f0f1f3; color: #70757c;
    font-size: 10.5px; vertical-align: middle;
}

.agr-pill-kosong {
    margin-left: 8px; padding: 2px 9px; background: #fcebeb; color: #a32d2d;
    font-size: 10.5px; vertical-align: middle;
}

.agr-pagination { display: flex; justify-content: center; padding: 14px 20px 18px; border-top: 1px solid #edf0f3; }

.agr-pagination .pagination { margin: 0; }


/* =========================================================
   PAGU ANGGARAN (ADMIN)
========================================================= */

.agr-pagu-info { display: flex; flex-wrap: wrap; gap: 12px; padding: 16px 20px; }

.agr-pagu-stat {
    flex: 1 1 200px; background: #f6faff; border: 1px solid #dbe8f7;
    border-radius: 10px; padding: 10px 14px;
}

.agr-pagu-stat small { display: block; font-size: 11.5px; color: #70757c; margin-bottom: 2px; }

.agr-pagu-stat strong { font-size: 15px; color: #0c447c; font-variant-numeric: tabular-nums; }

.agr-pagu-stat.is-over { background: #fcebeb; border-color: #f1b9b9; }

.agr-pagu-stat.is-over strong { color: #a32d2d; }

/* Ikon pensil di kartu Total Anggaran SETDA */
.agr-pagu-stat.has-edit { position: relative; padding-right: 54px; }

.agr-stat-edit {
    position: absolute; top: 50%; right: 12px; transform: translateY(-50%);
    display: inline-flex; align-items: center; justify-content: center;
    width: 32px; height: 32px; border: none; border-radius: 8px;
    background: #e6f1fb; color: #185fa5; font-size: 14px; transition: .15s ease;
}

.agr-stat-edit:hover { background: #185fa5; color: #fff; }

/* BARU - Tanggal dan jam admin memasukkan Total Anggaran SETDA */
.agr-pagu-stat .agr-stat-tgl {
    display: block; margin-top: 4px; font-size: 11.5px; line-height: 1.5; color: #70757c;
}

.agr-pagu-stat .agr-stat-tgl strong {
    font-size: 11.5px; font-weight: 600; color: #444; font-variant-numeric: normal;
}

/* Kartu Pagu Semester 1 / 2 (Semester yang belum dibuka tampil terkunci) */
.agr-pagu-info.agr-pagu-sem { padding-top: 0; }

.agr-pagu-stat .agr-stat-head {
    display: flex; align-items: center; justify-content: space-between; gap: 8px;
}

.agr-pagu-stat .agr-stat-head small { margin-bottom: 2px; }

.agr-stat-badge {
    display: inline-flex; align-items: center; gap: 4px; padding: 2px 9px;
    border-radius: 20px; font-size: 10.5px; font-weight: 600; white-space: nowrap;
    background: #e6f1fb; color: #0c447c;
}

.agr-pagu-stat.is-aktif { background: #eef7ff; border-color: #b9d7f5; }

.agr-pagu-stat.is-aktif .agr-stat-badge { background: #185fa5; color: #fff; }

.agr-pagu-stat.is-selesai .agr-stat-badge { background: #f0f1f3; color: #70757c; }

/* Terkunci: pudar, abu-abu, kursor tidak boleh */
.agr-pagu-stat.is-terkunci {
    background: #f3f4f6; border-color: #e1e4e8; opacity: .62; cursor: not-allowed;
}

.agr-pagu-stat.is-terkunci strong { color: #8a8f98; }

.agr-pagu-stat.is-terkunci .agr-stat-badge { background: #e1e4e8; color: #70757c; }

/* Input Rupiah di dalam modal edit total */
.agr-rp-field { display: flex; align-items: stretch; width: 100%; }

.agr-rp-field .agr-pagu-prefix { font-size: 13px; }

.agr-rp-field .agr-pagu-input { max-width: none; flex: 1; height: 40px; text-align: left; font-size: 14px; }

.agr-edit-ringkas {
    display: flex; flex-wrap: wrap; gap: 10px; margin-top: 4px;
}

.agr-edit-ringkas .agr-pagu-stat { flex: 1 1 140px; padding: 8px 12px; }

.agr-edit-ringkas .agr-pagu-stat strong { font-size: 14px; }

.agr-pagu-note {
    margin: 0 20px 16px; padding: 10px 14px; border-radius: 10px; background: #fff3cd;
    color: #946c00; font-size: 12.5px; line-height: 1.55;
}

.agr-pagu-note.is-info { background: #e6f1fb; color: #0c447c; }

.agr-pagu-note.is-error { background: #fcebeb; color: #a32d2d; font-weight: 600; }

/* Input pagu + tombol pensil berdampingan */
.agr-pagu-wrap { display: flex; align-items: center; justify-content: flex-end; gap: 8px; }

.agr-pagu-group { display: flex; align-items: stretch; min-width: 210px; justify-content: flex-end; }

.agr-pagu-prefix {
    display: flex; align-items: center; padding: 0 10px; border: 1px solid #d9dde2;
    border-right: 0; border-radius: 8px 0 0 8px; background: #e6f1fb; color: #0c447c;
    font-size: 12px; font-weight: 700;
}

.agr-pagu-input {
    width: 100%; min-width: 0; max-width: 170px; height: 36px; border: 1px solid #d9dde2;
    border-radius: 0 8px 8px 0; padding: 0 10px; font-size: 13px; text-align: right;
    font-variant-numeric: tabular-nums; outline: none;
}

.agr-pagu-input:focus { border-color: #185fa5; box-shadow: 0 0 0 3px rgba(24, 95, 165, .10); }

.agr-pagu-input.is-kosong { border-color: #f1b9b9; background: #fff8f8; }

/* Terkunci sampai ikon edit diklik */
.agr-pagu-input[readonly] {
    background: #f6f8fa; color: #555; cursor: default; box-shadow: none; border-color: #d9dde2;
}


/* =========================================================
   BARU - IMPORT MASTER ANGGARAN (FILE SPD)
========================================================= */

.agr-import-body { display: flex; flex-wrap: wrap; gap: 18px; align-items: flex-start; padding: 16px 20px; }

.agr-import-info { flex: 1 1 340px; font-size: 13px; color: #444; line-height: 1.6; }

.agr-import-info strong { color: #222; }

.agr-import-kosong { color: #8a8f98; }

.agr-import-chips { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }

.agr-chip {
    font-size: 11px; font-weight: 600; padding: 3px 10px; border-radius: 20px;
    background: #f0f1f3; color: #70757c; white-space: nowrap;
}

.agr-chip.is-naik { background: #e8f8f1; color: #0b7a53; }

.agr-chip.is-turun { background: #fff4e8; color: #c2410c; }

.agr-chip.is-baru { background: #e6f1fb; color: #0c447c; }

.agr-import-form { flex: 1 1 340px; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }

.agr-import-file {
    flex: 1 1 240px; min-width: 0; height: 40px; border: 1px solid #d9dde2; border-radius: 8px;
    padding: 6px 10px; font-size: 13px; background: #fff;
}

.agr-import-file:focus { border-color: #185fa5; box-shadow: 0 0 0 3px rgba(24, 95, 165, .10); outline: none; }

.agr-import-hint { flex-basis: 100%; font-size: 12px; color: #70757c; line-height: 1.5; margin: 0; }


/* =========================================================
   BARU - TANGGAL ADMIN MEMASUKKAN PAGU (per Sub Kegiatan)
========================================================= */

.agr-sub-tgl { display: block; margin-top: 4px; font-size: 12px; color: #70757c; line-height: 1.5; }

.agr-sub-tgl strong { color: #444; font-weight: 600; }

.agr-sub-tgl .is-naik { color: #0b7a53; font-weight: 600; }

.agr-sub-tgl .is-turun { color: #c2410c; font-weight: 600; }


/* ---------- Pagu dikelompokkan per Bagian ---------- */

.agr-bagian-head {
    display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;
    background: #185fa5; color: #fff; padding: 12px 20px; font-size: 14px; font-weight: 700;
}

.agr-bagian-head span { font-size: 12.5px; font-weight: 600; font-variant-numeric: tabular-nums; }

.agr-pagu-table { min-width: 820px; }

.agr-pagu-table thead th { background: #f6f8fa; color: #555; font-size: 12px; }

.agr-pagu-table thead th.agr-num { text-align: right; }

.agr-keg-row td { background: #f6f8fa; font-weight: 700; font-size: 13px; color: #222; }

.agr-sub-cell { padding-left: 34px !important; }

.agr-pagu-table tbody tr.is-berubah td { background: #fffbe6; }

.agr-efektif { font-weight: 700; color: #222; }

.agr-sticky-save {
    position: sticky; bottom: 0; z-index: 20; display: flex; align-items: center;
    justify-content: space-between; gap: 10px; flex-wrap: wrap; background: #fff;
    border: 1px solid #edf0f3; border-radius: 14px; box-shadow: 0 -4px 20px rgba(0, 0, 0, .08);
    padding: 12px 18px; margin-bottom: 24px;
}

.agr-sticky-save .agr-info-simpan { font-size: 13px; color: #70757c; }

.agr-btn-batal {
    height: 38px; border: 1px solid #d9dde2; border-radius: 8px; padding: 0 16px;
    background: #fff; color: #555; font-size: 13px; font-weight: 600;
}

.agr-btn-simpan-semua {
    height: 38px; border: none; border-radius: 8px; padding: 0 20px;
    background: #185fa5; color: #fff; font-size: 13px; font-weight: 600;
}

.agr-btn-simpan-semua:hover { background: #0c447c; }

.agr-btn-simpan-semua:disabled { opacity: .45; cursor: not-allowed; }


/* ---------- Modal konfirmasi (Buka Semester Baru, Ubah Pagu, Import) ---------- */

.agr-confirm .modal-content { text-align: center; }

.agr-confirm .modal-body { padding: 26px 26px 10px; }

.agr-confirm-icon {
    width: 58px; height: 58px; margin: 0 auto 14px; border-radius: 50%;
    background: #e6f1fb; color: #185fa5; font-size: 26px;
    display: flex; align-items: center; justify-content: center;
}

.agr-confirm-title { font-size: 18px; font-weight: 700; color: #222; margin-bottom: 4px; }

.agr-confirm-sub { font-size: 13px; color: #70757c; margin-bottom: 14px; }

.agr-confirm-flow {
    display: flex; align-items: center; justify-content: center; gap: 10px;
    margin-bottom: 16px; color: #8a8f98;
}

.agr-semester-baru { background: #185fa5; color: #fff; }

.agr-confirm-list { list-style: none; padding: 0; margin: 0 0 14px; text-align: left; font-size: 13px; color: #444; }

.agr-confirm-list li { display: flex; gap: 9px; padding: 5px 0; line-height: 1.5; }

.agr-confirm-list i { color: #2e9d5b; margin-top: 2px; }

.agr-confirm-warn {
    display: flex; gap: 9px; text-align: left; background: #fff3cd; color: #946c00;
    border-radius: 10px; padding: 10px 14px; font-size: 12.5px; line-height: 1.55;
}

.agr-confirm-warn i { margin-top: 2px; }

.agr-confirm .modal-footer { justify-content: center; gap: 8px; border-top: none; padding: 14px 26px 22px; }

.agr-confirm .modal-footer .btn { min-width: 130px; }

/* Daftar perubahan pagu di dalam pop-up konfirmasi */
.agr-ubah-list {
    list-style: none; padding: 0; margin: 0 0 14px; text-align: left; font-size: 13px;
    max-height: 240px; overflow-y: auto; border: 1px solid #edf0f3; border-radius: 10px;
}

.agr-ubah-list li { padding: 9px 12px; border-bottom: 1px solid #edf0f3; line-height: 1.45; }

.agr-ubah-list li:last-child { border-bottom: none; }

.agr-ubah-nama { display: block; font-weight: 600; color: #222; }

.agr-ubah-nilai { display: block; color: #70757c; font-variant-numeric: tabular-nums; }

.agr-ubah-nilai strong { color: #0c447c; }


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 768px) {

    .agr-wrapper { padding: 20px 15px; }

    .agr-page-title { font-size: 20px; }

    .agr-search-form { flex-wrap: wrap; }

    .agr-search-box { flex-basis: 100%; }

    .agr-btn-cari,
    .agr-btn-reset { flex: 1; justify-content: center; }

    .agr-card-header { padding: 14px 15px; }

    .agr-import-body { padding: 14px 15px; }
}

</style>


<div class="container-fluid agr-wrapper">

    {{-- =========================================================
        HEADER
    ========================================================== --}}
    <div class="mb-4">

        <h4 class="agr-page-title">
            Kegiatan & Dokumen
        </h4>

        <p class="agr-page-subtitle">
            Daftar Kegiatan dan Sub Kegiatan
        </p>

    </div>


    {{-- =========================================================
        PESAN SUKSES / ERROR
        (hapus blok ini kalau layouts.app sudah menampilkan pesan
        session('success') / session('error') sendiri, supaya tidak dobel)
    ========================================================== --}}
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $pesanError)
                    <li>{{ $pesanError }}</li>
                @endforeach
            </ul>
        </div>
    @endif


    {{-- =========================================================
        PAGU ANGGARAN (ADMIN)
        Angka berubah langsung saat admin mengetik di tabel pagu.
    ========================================================== --}}
    @if($isAdmin)

        <div class="agr-card">

            <div class="agr-card-header">

                <h6 class="agr-card-title">
                    Penyediaan Dana
                    <span class="agr-semester">{{ $semesterLabel }}</span>
                </h6>

                <div class="agr-header-actions">

                    {{-- Buka Semester Baru: pagu semester lalu disalin otomatis --}}
                    @if($bisaBukaSemester)

                        <form
                            action="{{ route($bukaSemesterRoute) }}"
                            method="POST"
                            class="d-inline"
                            id="form-buka-semester"
                        >

                            @csrf

                            <button
                                type="button"
                                class="agr-btn-semester"
                                data-bs-toggle="modal"
                                data-bs-target="#modalBukaSemester"
                                title="Buka semester berikutnya dan salin pagu semester ini"
                            >
                                <i class="bi bi-calendar-plus"></i>
                                Buka Semester Baru
                            </button>

                        </form>

                    @endif

                    <button
                        type="button"
                        class="agr-btn-tambah"
                        data-bs-toggle="modal"
                        data-bs-target="#modalTambahAnggaran"
                    >
                        <i class="bi bi-plus-lg"></i>
                        Tambah Total Anggaran
                    </button>

                </div>

            </div>

            <div class="agr-pagu-info">

                <div class="agr-pagu-stat {{ $bisaEditTotal ? 'has-edit' : '' }}">
                    <small>Total Anggaran SETDA</small>
                    <strong id="pagu-total">Rp {{ number_format($setdaTotal, 0, ',', '.') }}</strong>

                    {{-- BARU - Tanggal dan jam admin memasukkan / mengubah Total Anggaran SETDA --}}
                    @if($totalDiperbaruiAt)
                        <span class="agr-stat-tgl">
                            Dimasukkan admin: <strong>{{ $totalDiperbaruiAt }}</strong>
                            @if($totalDiperbaruiOleh)
                                oleh <strong>{{ $totalDiperbaruiOleh }}</strong>
                            @endif
                        </span>
                    @endif

                    {{-- Ikon pensil: edit Total Anggaran + pagu Semester 1 & 2 --}}
                    @if($bisaEditTotal)
                        <button
                            type="button"
                            class="agr-stat-edit"
                            data-bs-toggle="modal"
                            data-bs-target="#modalEditTotal"
                            title="Edit total anggaran dan pagu semester"
                        >
                            <i class="bi bi-pencil-square"></i>
                        </button>
                    @endif
                </div>

                <div class="agr-pagu-stat">
                    <small>Penyediaan Dana sudah dibagikan (dasar + sisa terbawa)</small>
                    <strong id="pagu-alokasi">Rp {{ number_format($setdaTeralokasi, 0, ',', '.') }}</strong>
                </div>

                <div class="agr-pagu-stat" id="pagu-sisa-box">
                    <small>Sisa yang bisa dialokasikan</small>
                    <strong id="pagu-sisa">Rp {{ number_format($setdaSisa, 0, ',', '.') }}</strong>
                </div>

            </div>

            {{-- Kartu Pagu Semester 1 & 2: semester yang belum dibuka terkunci --}}
            @if(($paguSemester1 + $paguSemester2) > 0)

                @php
                    // aktif = sedang berjalan | selesai = sudah ditutup | terkunci = belum dibuka
                    $statusSem1 = $semesterBerjalan === 1 ? 'aktif' : 'selesai';
                    $statusSem2 = $semesterBerjalan === 1 ? 'terkunci' : 'aktif';
                @endphp

                <div class="agr-pagu-info agr-pagu-sem">

                    <div class="agr-pagu-stat is-{{ $statusSem1 }}">
                        <div class="agr-stat-head">
                            <small>Penyediaan Dana Semester 1</small>
                            <span class="agr-stat-badge">
                                @if($statusSem1 === 'aktif')
                                    Aktif
                                @else
                                    Selesai
                                @endif
                            </span>
                        </div>
                        <strong>Rp {{ number_format($paguSemester1, 0, ',', '.') }}</strong>
                    </div>

                    <div
                        class="agr-pagu-stat is-{{ $statusSem2 }}"
                        @if($statusSem2 === 'terkunci')
                            title="Terkunci. Baru bisa dipakai setelah Semester 2 dibuka lewat Buka Semester Baru."
                        @endif
                    >
                        <div class="agr-stat-head">
                            <small>Penyediaan Dana Semester 2</small>
                            <span class="agr-stat-badge">
                                @if($statusSem2 === 'terkunci')
                                    <i class="bi bi-lock-fill"></i> Terkunci
                                @else
                                    Aktif
                                @endif
                            </span>
                        </div>
                        <strong>Rp {{ number_format($paguSemester2, 0, ',', '.') }}</strong>
                    </div>

                </div>

            @endif

            @if($setdaTotal <= 0)
                <div class="agr-pagu-note">
                    Total Anggaran SETDA belum diisi. Selama belum ada, pagu Sub Kegiatan
                    tidak bisa disimpan. Klik <strong>Tambah Total Anggaran</strong> di atas.
                </div>
            @endif

            <div class="agr-pagu-note is-info">
                Pagu Sub Kegiatan bisa diisi otomatis lewat <strong>Import Master Anggaran</strong> (file SPD)
                dan tetap bisa diubah: klik ikon pensil di sebelah kolom pagu, lalu klik <strong>Simpan semua</strong>.
                <strong>Pagu efektif = pagu dasar + sisa terbawa</strong>. Sisa terbawa dihitung otomatis
                dari semester sebelumnya dan tidak bisa diedit.
            </div>

            {{-- Dana semester yang belum dibuka terkunci --}}
            @if($paguTerkunci > 0)
                <div class="agr-pagu-note">
                    <i class="bi bi-lock-fill"></i>
                    Penyediaan Dana Semester 2 sebesar <strong>Rp {{ number_format($paguTerkunci, 0, ',', '.') }}</strong>
                    terkunci dan belum bisa dibagikan di Semester 1. Dana ini baru terbuka setelah
                    Semester 2 dibuka lewat <strong>Buka Semester Baru</strong>.
                </div>
            @elseif(!$plafonAktif && $setdaTotal > 0)
                <div class="agr-pagu-note">
                    Penyediaan Dana Semester 1 dan Semester 2 belum diisi, jadi batas alokasi masih mengikuti
                    Total Anggaran SETDA. Klik ikon pensil di kartu Total Anggaran untuk mengisinya.
                </div>
            @endif

            <div class="agr-pagu-note is-error" id="pagu-pesan-lebih" style="display:none;">
                @if($plafonAktif)
                    Total pagu melebihi batas alokasi Semester {{ $semesterBerjalan }}
                    (Pagu Semester {{ $semesterBerjalan }} + sisa terbawa). Kurangi dulu sebelum menyimpan.
                @else
                    Total pagu melebihi Total Anggaran SETDA. Kurangi dulu sebelum menyimpan.
                @endif
            </div>

        </div>


        {{-- =========================================================
            BARU - IMPORT MASTER ANGGARAN (FILE SPD)
            Admin mengunggah Excel SPD. Server membaca nominal tiap Sub
            Kegiatan (dicocokkan lewat kode) dan mengisinya ke pagu dasar.
            Setelah itu pagu tetap bisa diedit lewat ikon pensil.
        ========================================================== --}}
        <div class="agr-card">

            <div class="agr-card-header">

                <h6 class="agr-card-title">
                    Import Master Anggaran
                </h6>

            </div>

            <div class="agr-import-body">

                <div class="agr-import-info">

                    @if($importTerakhir)

                        @php
                            $impWaktu = $formatWaktu(data_get($importTerakhir, 'waktu'));
                        @endphp

                        Terakhir diimpor
                        <strong>{{ $impWaktu ?? '-' }}</strong>
                        oleh <strong>{{ data_get($importTerakhir, 'oleh', '-') }}</strong>
                        dari <strong>{{ data_get($importTerakhir, 'file', '-') }}</strong>

                        <div class="agr-import-chips">

                            <span class="agr-chip is-naik">{{ (int) data_get($importTerakhir, 'naik', 0) }} pagu naik</span>

                            <span class="agr-chip is-turun">{{ (int) data_get($importTerakhir, 'turun', 0) }} pagu turun</span>

                            <span class="agr-chip is-baru">{{ (int) data_get($importTerakhir, 'baru', 0) }} uraian baru</span>

                            <span class="agr-chip">{{ (int) data_get($importTerakhir, 'tetap', 0) }} tidak berubah</span>

                        </div>

                    @else

                        <span class="agr-import-kosong">
                            Belum ada impor. Unggah file Excel SPD untuk mengisi pagu Sub Kegiatan
                            dan uraian belanja secara otomatis.
                        </span>

                    @endif

                </div>

                @if($bisaImportMaster)

                    <form
                        action="{{ route($importMasterRoute) }}"
                        method="POST"
                        enctype="multipart/form-data"
                        class="agr-import-form"
                        id="form-import-master"
                    >

                        @csrf

                        <input
                            type="file"
                            name="file"
                            id="import-master-file"
                            class="agr-import-file"
                            accept=".xlsx,.xls,.csv"
                            required
                        >

                        <button
                            type="button"
                            class="agr-btn-tambah"
                            id="btn-import-master"
                            disabled
                        >
                            <i class="bi bi-file-earmark-arrow-up"></i>
                            Import Excel Master
                        </button>

                        <p class="agr-import-hint">
                            Format: .xlsx, .xls, atau .csv. Setiap Sub Kegiatan dicocokkan lewat kode.
                            Baris yang kodenya tidak ditemukan tidak diimpor.
                        </p>

                    </form>

                @endif

            </div>

        </div>

    @endif


    {{-- =========================================================
        SEARCH
    ========================================================== --}}
    <div class="agr-search-card">

        <form
            action="{{ route($indexRoute) }}"
            method="GET"
            class="agr-search-form {{ $isAdmin ? 'has-filter' : '' }}"
        >

            <div class="agr-search-box">

                <i class="bi bi-search"></i>

                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari kode atau nama kegiatan / sub kegiatan..."
                >

            </div>

            @if($isAdmin)

                {{-- Filter Bagian dan status pagu (admin) --}}
                <select
                    name="bagian_id"
                    class="agr-filter-select"
                    title="Filter Bagian"
                >
                    <option value="">Semua Bagian</option>

                    @foreach($bagians as $bagianOpsi)
                        <option
                            value="{{ $bagianOpsi->id }}"
                            {{ (string) request('bagian_id') === (string) $bagianOpsi->id ? 'selected' : '' }}
                        >
                            {{ $bagianOpsi->nama }}
                        </option>
                    @endforeach
                </select>

                <select
                    name="status_pagu"
                    class="agr-filter-select"
                    title="Filter pagu"
                >
                    <option value="">Semua pagu</option>
                    <option value="kosong" {{ request('status_pagu') === 'kosong' ? 'selected' : '' }}>
                        Pagu belum diisi
                    </option>
                    <option value="terisi" {{ request('status_pagu') === 'terisi' ? 'selected' : '' }}>
                        Pagu sudah diisi
                    </option>
                </select>

            @elseif(request()->filled('bagian_id'))
                <input
                    type="hidden"
                    name="bagian_id"
                    value="{{ request('bagian_id') }}"
                >
            @endif

            <button
                type="submit"
                class="agr-btn-cari"
            >
                Cari
            </button>

            @if(request()->filled('search') || request()->filled('bagian_id') || request()->filled('status_pagu'))
                <a
                    href="{{ route($indexRoute) }}"
                    class="agr-btn-reset"
                >
                    Reset
                </a>
            @endif

        </form>

    </div>


    {{-- =========================================================
        INFO BAGIAN
    ========================================================== --}}
    @if(!$isAdmin)
        <div class="agr-info">

            <i class="bi bi-info-circle"></i>

            <span>
                Bagian:
                <strong>{{ $bagianUser }}</strong>
            </span>

        </div>
    @endif


    {{-- =========================================================
        SECTION 1: KEGIATAN
    ========================================================== --}}
    <div class="agr-card">

        <div class="agr-card-header">

            <h6 class="agr-card-title">

                Kegiatan

                <span class="agr-count">
                    {{ count($anggarans) }} data
                </span>

            </h6>

            <button
                type="button"
                class="agr-btn-tambah"
                data-bs-toggle="modal"
                data-bs-target="#modalTambahKegiatan"
            >
                <i class="bi bi-plus-lg"></i>
                Tambah Kegiatan
            </button>

        </div>

        <div class="agr-table-wrapper">

            <table class="agr-table">

                <thead>

                    <tr>
                        <th class="agr-center" style="width:70px">No</th>
                        <th style="width:200px">Kode</th>
                        <th>Nama Kegiatan</th>
                        <th style="width:220px">Bagian</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse($anggarans as $index => $kegiatan)

                        @php
                            $bagianKegiatan = $bagianPerKegiatan->get($kegiatan->id, collect());
                        @endphp

                        <tr>

                            <td class="agr-no">
                                {{ $index + 1 }}
                            </td>

                            <td class="agr-kode">
                                {{ $kegiatan->kode_rekening }}
                            </td>

                            <td>
                                {{ $kegiatan->nama_kegiatan }}
                            </td>

                            {{-- BAGIAN PEMILIK KEGIATAN (dari Sub Kegiatan di bawahnya) --}}
                            <td>

                                @if($bagianKegiatan->isNotEmpty())

                                    <div class="agr-pill-wrap">

                                        @foreach($bagianKegiatan as $namaBagianKegiatan)

                                            <span class="agr-pill {{ strtolower($namaBagianKegiatan) === 'umum' ? 'agr-pill-umum' : 'agr-pill-bagian' }}">
                                                {{ $namaBagianKegiatan }}
                                            </span>

                                        @endforeach

                                    </div>

                                @else

                                    <span class="agr-muted">-</span>

                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="4" class="agr-empty">

                                <i class="bi bi-inbox"></i>

                                <div>
                                    Data kegiatan belum tersedia.
                                </div>

                                @if(request()->filled('search'))
                                    <small>
                                        Tidak ditemukan data untuk pencarian:
                                        <strong>{{ request('search') }}</strong>
                                    </small>
                                @endif

                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>


    {{-- =========================================================
        SECTION 2: SUB KEGIATAN
    ========================================================== --}}

    @if($isAdmin)

        {{-- ---------------------------------------------------------
            ADMIN: Sub Kegiatan dikelompokkan Bagian -> Kegiatan -> Sub,
            pagu terkunci sampai ikon pensil (di sebelah kolom pagu)
            diklik, satu tombol "Simpan semua" dengan pop-up konfirmasi.
            Di bawah nama tiap Sub Kegiatan tampil tanggal dan jam pagu
            terakhir dimasukkan/diubah admin (tanpa batas hari).
        ---------------------------------------------------------- --}}

        <div class="agr-card">

            <div class="agr-card-header">

                <h6 class="agr-card-title">

                    Sub Kegiatan & Pagu

                    <span class="agr-count">
                        {{ $jumlahSub }} data
                    </span>

                </h6>

                <button
                    type="button"
                    class="agr-btn-tambah"
                    data-bs-toggle="modal"
                    data-bs-target="#modalTambahSubKegiatan"
                >
                    <i class="bi bi-plus-lg"></i>
                    Tambah Sub Kegiatan
                </button>

            </div>

        </div>

        <form
            id="form-pagu-semua"
            action="{{ route('admin.anggaran.updatePaguSemua') }}"
            method="POST"
            data-total="{{ $batasAlokasi }}"
            data-alokasi="{{ $setdaTeralokasi }}"
        >

            @csrf
            @method('PATCH')

            {{-- Jaga filter, pencarian, dan halaman setelah simpan --}}
            @foreach(['bagian_id', 'search', 'status_pagu', 'page'] as $kolomFilter)
                @if(request()->filled($kolomFilter))
                    <input type="hidden" name="{{ $kolomFilter }}" value="{{ request($kolomFilter) }}">
                @endif
            @endforeach


            @forelse($grupBagian as $namaGrup => $subDiGrup)

                @php
                    $kodeGrup = 'g' . $loop->index;
                    $perKegiatan = $subDiGrup->groupBy('kegiatan_id');
                @endphp

                <div class="agr-card">

                    <div class="agr-bagian-head">
                        {{ $namaGrup }}
                        <span>
                            Subtotal pagu efektif:
                            <strong data-subtotal="{{ $kodeGrup }}">Rp 0</strong>
                        </span>
                    </div>

                    <div class="agr-table-wrapper">

                        <table class="agr-table agr-pagu-table">

                            <thead>

                                <tr>
                                    <th>Kegiatan / Sub Kegiatan</th>
                                    <th class="agr-num" style="width:310px">Pagu dasar</th>
                                    <th class="agr-num" style="width:170px">Sisa terbawa</th>
                                    <th class="agr-num" style="width:170px">Pagu efektif</th>
                                </tr>

                            </thead>

                            <tbody>

                                @foreach($perKegiatan as $kegiatanId => $subDiKegiatan)

                                    @php
                                        $kegInduk = optional($subDiKegiatan->first()->kegiatan);
                                    @endphp

                                    <tr class="agr-keg-row">
                                        <td colspan="4">
                                            <span class="agr-kode">{{ $kegInduk->kode_rekening ?? '-' }}</span>
                                            {{ $kegInduk->nama_kegiatan ?? 'Tanpa Kegiatan' }}
                                        </td>
                                    </tr>

                                    @foreach($subDiKegiatan as $sub)

                                        @php
                                            $paguSub = (int) round((float) ($sub->pagu_anggaran ?? 0));
                                            $terbawa = (int) round((float) ($sub->sisa_terbawa ?? 0));
                                            $paguKosong = $paguSub <= 0;

                                            /*
                                             * BARU - Tanggal admin memasukkan/mengubah pagu.
                                             * Kolom yang dibaca dari model SubKegiatan:
                                             *   pagu_diperbarui_at : waktu pagu terakhir diisi (impor / edit)
                                             *   pagu_sebelumnya    : nilai pagu sebelum perubahan terakhir
                                             * Keduanya boleh null (data lama): barisnya tetap tampil normal.
                                             */
                                            $tglPagu = $formatWaktu($sub->pagu_diperbarui_at ?? null);

                                            $paguLama = isset($sub->pagu_sebelumnya)
                                                ? (int) round((float) $sub->pagu_sebelumnya)
                                                : null;

                                            $selisihPagu = $paguLama !== null ? ($paguSub - $paguLama) : 0;
                                        @endphp

                                        <tr
                                            class="pagu-row"
                                            data-grup="{{ $kodeGrup }}"
                                            data-asli="{{ $paguSub }}"
                                            data-terbawa="{{ $terbawa }}"
                                            data-nama="{{ $sub->kode }} - {{ $sub->nama }}"
                                        >

                                            <td class="agr-sub-cell">

                                                <span class="agr-kode">{{ $sub->kode }}</span>
                                                {{ $sub->nama }}

                                                @if(!$sub->diajukan)
                                                    <span class="agr-pill agr-pill-belum">Belum diajukan</span>
                                                @endif

                                                <span class="agr-pill agr-pill-kosong pagu-badge-kosong" style="{{ $paguKosong ? '' : 'display:none;' }}">
                                                    Belum ada pagu
                                                </span>

                                                {{-- Tanggal admin memasukkan pagu + selisih dari pagu sebelumnya --}}
                                                @if($tglPagu)
                                                    <span class="agr-sub-tgl">
                                                        Dimasukkan admin: <strong>{{ $tglPagu }}</strong>

                                                        @if($paguLama !== null && $selisihPagu !== 0)
                                                            &middot;
                                                            <span class="{{ $selisihPagu > 0 ? 'is-naik' : 'is-turun' }}">
                                                                {{ $selisihPagu > 0 ? 'naik' : 'turun' }}
                                                                Rp {{ number_format(abs($selisihPagu), 0, ',', '.') }}
                                                            </span>
                                                            dari Rp {{ number_format($paguLama, 0, ',', '.') }}
                                                        @endif
                                                    </span>
                                                @endif

                                            </td>

                                            <td class="agr-num">

                                                <div class="agr-pagu-wrap">

                                                    <div class="agr-pagu-group">

                                                        <span class="agr-pagu-prefix">Rp</span>

                                                        {{-- Terkunci (readonly) sampai ikon pensil diklik --}}
                                                        <input
                                                            type="text"
                                                            inputmode="numeric"
                                                            autocomplete="off"
                                                            readonly
                                                            class="agr-pagu-input pagu-view {{ $paguKosong ? 'is-kosong' : '' }}"
                                                            value="{{ $paguKosong ? '' : number_format($paguSub, 0, ',', '.') }}"
                                                            placeholder="0"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            class="pagu-raw"
                                                            name="pagu[{{ $sub->id }}]"
                                                            value="{{ $paguSub }}"
                                                        >

                                                    </div>

                                                    {{-- Ikon pensil di sebelah kolom pagu --}}
                                                    <button
                                                        type="button"
                                                        class="agr-btn-edit pagu-edit"
                                                        title="Edit pagu"
                                                    >
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>

                                                </div>

                                            </td>

                                            <td class="agr-num agr-muted" title="Dihitung otomatis dari sisa semester sebelumnya">
                                                + Rp {{ number_format($terbawa, 0, ',', '.') }}
                                            </td>

                                            <td class="agr-num agr-efektif pagu-efektif">
                                                Rp {{ number_format($paguSub + $terbawa, 0, ',', '.') }}
                                            </td>

                                        </tr>

                                    @endforeach

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                </div>

            @empty

                <div class="agr-card">
                    <div class="agr-empty">

                        <i class="bi bi-inbox"></i>

                        <div>
                            Data sub kegiatan belum tersedia.
                        </div>

                    </div>
                </div>

            @endforelse


            {{-- Bar simpan: tetap terlihat saat scroll --}}
            <div class="agr-sticky-save">

                <span class="agr-info-simpan" id="pagu-info-ubah">Belum ada perubahan</span>

                <span class="d-flex gap-2">

                    <button type="button" class="agr-btn-batal" id="pagu-batal">
                        Batalkan perubahan
                    </button>

                    {{-- type="button": simpan baru jalan setelah pop-up konfirmasi disetujui --}}
                    <button type="button" class="agr-btn-simpan-semua" id="pagu-simpan" disabled>
                        Simpan semua
                    </button>

                </span>

            </div>

        </form>

        @if(!$adaSubPagu && method_exists($tabelSub, 'hasPages') && $tabelSub->hasPages())
            <div class="agr-pagination">
                {{ $tabelSub->links('pagination::bootstrap-5') }}
            </div>
        @endif

    @else

        {{-- ---------------------------------------------------------
            USER: tabel Sub Kegiatan seperti biasa (tanpa pagu)
        ---------------------------------------------------------- --}}

        <div class="agr-card">

            <div class="agr-card-header">

                <h6 class="agr-card-title">

                    Sub Kegiatan

                    <span class="agr-count">
                        {{ method_exists($tabelSub, 'total') ? $tabelSub->total() : count($tabelSub) }} data
                    </span>

                </h6>

                <button
                    type="button"
                    class="agr-btn-tambah"
                    data-bs-toggle="modal"
                    data-bs-target="#modalTambahSubKegiatan"
                >
                    <i class="bi bi-plus-lg"></i>
                    Tambah Sub Kegiatan
                </button>

            </div>

            <div class="agr-table-wrapper">

                <table class="agr-table">

                    <thead>

                        <tr>
                            <th class="agr-center" style="width:60px">No</th>
                            <th style="width:190px">Kode Sub Kegiatan</th>
                            <th>Nama Sub Kegiatan</th>
                            <th style="width:150px">Kegiatan</th>
                        </tr>

                    </thead>

                    <tbody>

                        @forelse($tabelSub as $index => $sub)

                            <tr>

                                <td class="agr-no">
                                    {{ $nomorAwal + $loop->index }}
                                </td>

                                <td class="agr-kode">
                                    {{ $sub->kode }}
                                </td>

                                <td>
                                    {{ $sub->nama }}
                                </td>

                                {{-- Kode kegiatan saja; nama lengkap muncul saat kursor diarahkan --}}
                                <td
                                    class="agr-muted"
                                    title="{{ optional($sub->kegiatan)->kode_rekening }} - {{ optional($sub->kegiatan)->nama_kegiatan }}"
                                >
                                    {{ optional($sub->kegiatan)->kode_rekening ?? '-' }}
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="4" class="agr-empty">

                                    <i class="bi bi-inbox"></i>

                                    <div>
                                        Data sub kegiatan belum tersedia.
                                    </div>

                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            @if(method_exists($tabelSub, 'hasPages') && $tabelSub->hasPages())
                <div class="agr-pagination">
                    {{ $tabelSub->links('pagination::bootstrap-5') }}
                </div>
            @endif

        </div>

    @endif

</div>


{{-- =============================================================
    MODAL: TAMBAH KEGIATAN
============================================================= --}}
<div class="modal fade agr-modal" id="modalTambahKegiatan" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <form action="{{ route($storeKegiatanRoute) }}" method="POST">
                @csrf

                <div class="modal-header">
                    <h5 class="modal-title">Tambah Kegiatan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <div class="mb-3">
                        <label class="form-label">Kode Rekening</label>
                        <input type="text" name="kode_rekening" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nama Kegiatan</label>
                        <input type="text" name="nama_kegiatan" class="form-control" required>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-simpan">Simpan</button>
                </div>

            </form>

        </div>
    </div>
</div>


{{-- =============================================================
    MODAL: TAMBAH SUB KEGIATAN
============================================================= --}}
<div class="modal fade agr-modal" id="modalTambahSubKegiatan" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <form action="{{ route($storeSubKegiatanRoute) }}" method="POST">
                @csrf

                <div class="modal-header">
                    <h5 class="modal-title">Tambah Sub Kegiatan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <div class="mb-3">
                        <label class="form-label">Kegiatan</label>
                        <select name="kegiatan_id" class="form-select" required>
                            <option value="">-- Pilih Kegiatan --</option>
                            @foreach($kegiatanOptions as $opsi)
                                <option value="{{ $opsi->id }}">
                                    {{ $opsi->kode_rekening }} - {{ $opsi->nama_kegiatan }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if($isAdmin)
                        <div class="mb-3">
                            <label class="form-label">Bagian</label>
                            <select name="bagian_id" class="form-select" required>
                                <option value="">-- Pilih Bagian --</option>
                                @foreach($bagians as $b)
                                    <option value="{{ $b->id }}">{{ $b->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <div class="mb-3">
                            <label class="form-label">Bagian</label>
                            <input type="text" class="form-control" value="{{ $bagianUser }}" disabled>
                            <div class="form-text">Sub Kegiatan akan diajukan atas nama Bagian Anda.</div>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label">Kode Sub Kegiatan</label>
                        <input type="text" name="kode" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nama Sub Kegiatan</label>
                        <input type="text" name="nama" class="form-control" required>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-simpan">Simpan & Ajukan</button>
                </div>

            </form>

        </div>
    </div>
</div>


@if($isAdmin)

{{-- =============================================================
    MODAL: KONFIRMASI UBAH PAGU
    Muncul setelah klik "Simpan semua".
============================================================= --}}
<div class="modal fade agr-modal agr-confirm" id="modalKonfirmasiPagu" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-body">

                <div class="agr-confirm-icon">
                    <i class="bi bi-question-circle"></i>
                </div>

                <h5 class="agr-confirm-title">Apakah Anda yakin ingin mengubah pagu?</h5>

                <p class="agr-confirm-sub" id="konfirmasi-pagu-ringkas">
                    Perubahan berikut akan disimpan.
                </p>

                <ul class="agr-ubah-list" id="konfirmasi-pagu-daftar"></ul>

                <div class="agr-confirm-warn">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>
                        Pagu yang diubah akan langsung berlaku untuk pengajuan SPJ berikutnya.
                    </span>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-simpan" id="btn-konfirmasi-pagu">
                    Ya, Simpan
                </button>
            </div>

        </div>
    </div>
</div>


@if($bisaImportMaster)

{{-- =============================================================
    BARU - MODAL: KONFIRMASI IMPORT MASTER ANGGARAN
    Muncul setelah klik "Import Excel Master".
============================================================= --}}
<div class="modal fade agr-modal agr-confirm" id="modalKonfirmasiImport" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-body">

                <div class="agr-confirm-icon">
                    <i class="bi bi-file-earmark-arrow-up"></i>
                </div>

                <h5 class="agr-confirm-title">Import master anggaran?</h5>

                <p class="agr-confirm-sub">
                    File: <strong id="konfirmasi-import-nama">-</strong>
                </p>

                <ul class="agr-confirm-list">
                    <li>
                        <i class="bi bi-check-circle-fill"></i>
                        <span>Nominal tiap Sub Kegiatan diisi ke pagu dasar, dicocokkan lewat kode.</span>
                    </li>
                    <li>
                        <i class="bi bi-check-circle-fill"></i>
                        <span>Tanggal dan jam impor tercatat di tiap Sub Kegiatan yang berubah.</span>
                    </li>
                    <li>
                        <i class="bi bi-check-circle-fill"></i>
                        <span>Pagu masih bisa diedit lewat ikon pensil setelah impor.</span>
                    </li>
                </ul>

                <div class="agr-confirm-warn">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>
                        Pagu yang sudah diisi atau diedit manual akan diganti dengan angka dari file.
                        Pagu baru langsung berlaku untuk pengajuan SPJ berikutnya.
                    </span>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-simpan" id="btn-konfirmasi-import">
                    Ya, Import
                </button>
            </div>

        </div>
    </div>
</div>

@endif


@if($bisaBukaSemester)

{{-- =============================================================
    MODAL: KONFIRMASI BUKA SEMESTER BARU
    (menggantikan popup confirm() bawaan browser)
============================================================= --}}
<div class="modal fade agr-modal agr-confirm" id="modalBukaSemester" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-body">

                <div class="agr-confirm-icon">
                    <i class="bi bi-calendar-plus"></i>
                </div>

                <h5 class="agr-confirm-title">Buka {{ $semesterBerikutLabel }}?</h5>

                <p class="agr-confirm-sub">
                    Semester berjalan ditutup dan semester baru dibuka.
                </p>

                <div class="agr-confirm-flow">
                    <span class="agr-semester">{{ $semesterLabel }}</span>
                    <i class="bi bi-arrow-right"></i>
                    <span class="agr-semester agr-semester-baru">{{ $semesterBerikutLabel }}</span>
                </div>

                <ul class="agr-confirm-list">
                    <li>
                        <i class="bi bi-check-circle-fill"></i>
                        <span>Pagu semester ini disalin otomatis sebagai nilai awal.</span>
                    </li>
                    <li>
                        <i class="bi bi-check-circle-fill"></i>
                        <span>Sisa terbawa dihitung otomatis dari semester ini.</span>
                    </li>
                    <li>
                        <i class="bi bi-check-circle-fill"></i>
                        <span>Pagu dasar masih bisa diedit setelah semester dibuka.</span>
                    </li>
                </ul>

                <div class="agr-confirm-warn">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>
                        Pastikan pagu dan realisasi semester ini sudah benar.
                        Tindakan ini tidak bisa dibatalkan dari halaman ini.
                    </span>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button
                    type="submit"
                    form="form-buka-semester"
                    class="btn btn-simpan"
                    id="btn-konfirmasi-semester"
                >
                    Ya, Buka Semester
                </button>
            </div>

        </div>
    </div>
</div>

@endif


@if($bisaEditTotal)

{{-- =============================================================
    MODAL: EDIT TOTAL ANGGARAN SETDA + PAGU SEMESTER 1 & 2
    Dibuka dari ikon pensil di kartu "Total Anggaran SETDA".
    Beda dengan "Tambah Total Anggaran": di sini nilainya DIGANTI,
    bukan ditambahkan.
============================================================= --}}
@php
    $editTotal = (int) round((float) old('total_anggaran', $setdaTotal));
    $editSem1  = (int) round((float) old('pagu_semester_1', $paguSemester1));
    $editSem2  = (int) round((float) old('pagu_semester_2', $paguSemester2));
@endphp

<div class="modal fade agr-modal" id="modalEditTotal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <form
                action="{{ route($updateTotalRoute) }}"
                method="POST"
                id="form-edit-total"
                data-alokasi="{{ $setdaTeralokasi }}"
            >
                @csrf
                @method('PATCH')

                <div class="modal-header">
                    <h5 class="modal-title">Edit Total Anggaran SETDA</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <p class="text-muted small">
                        Nilai di bawah <strong>menggantikan</strong> nilai yang sekarang
                        (tidak ditambahkan). Pagu Semester 1 dan Semester 2 tidak boleh
                        melebihi Total Anggaran. Dana semester yang belum dibuka
                        <strong>terkunci</strong>: baru bisa dibagikan ke Sub Kegiatan
                        setelah semesternya dibuka.
                    </p>

                    {{-- TOTAL ANGGARAN --}}
                    <div class="mb-3">

                        <label class="form-label">
                            Total Anggaran SETDA <span class="text-danger">*</span>
                        </label>

                        <div class="agr-rp-field" data-rp="total" data-awal="{{ (int) round($setdaTotal) }}">
                            <span class="agr-pagu-prefix">Rp</span>
                            <input
                                type="text"
                                inputmode="numeric"
                                autocomplete="off"
                                class="agr-pagu-input rp-view"
                                value="{{ $editTotal > 0 ? number_format($editTotal, 0, ',', '.') : '' }}"
                                placeholder="0"
                            >
                            <input type="hidden" class="rp-raw" name="total_anggaran" value="{{ $editTotal }}">
                        </div>

                        @error('total_anggaran')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror

                    </div>

                    <hr class="my-3">

                    {{-- PAGU SEMESTER 1 --}}
                    <div class="mb-3">

                        <label class="form-label">Penyediaan Dana Semester 1</label>

                        <div class="agr-rp-field" data-rp="s1" data-awal="{{ (int) round($paguSemester1) }}">
                            <span class="agr-pagu-prefix">Rp</span>
                            <input
                                type="text"
                                inputmode="numeric"
                                autocomplete="off"
                                class="agr-pagu-input rp-view"
                                value="{{ $editSem1 > 0 ? number_format($editSem1, 0, ',', '.') : '' }}"
                                placeholder="0"
                            >
                            <input type="hidden" class="rp-raw" name="pagu_semester_1" value="{{ $editSem1 }}">
                        </div>

                        @error('pagu_semester_1')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- PAGU SEMESTER 2 --}}
                    <div class="mb-3">

                        <label class="form-label">Penyediaan Dana Semester 2</label>

                        <div class="agr-rp-field" data-rp="s2" data-awal="{{ (int) round($paguSemester2) }}">
                            <span class="agr-pagu-prefix">Rp</span>
                            <input
                                type="text"
                                inputmode="numeric"
                                autocomplete="off"
                                class="agr-pagu-input rp-view"
                                value="{{ $editSem2 > 0 ? number_format($editSem2, 0, ',', '.') : '' }}"
                                placeholder="0"
                            >
                            <input type="hidden" class="rp-raw" name="pagu_semester_2" value="{{ $editSem2 }}">
                        </div>

                        @if($semesterBerjalan === 1)
                            <div class="form-text">Terkunci sampai Semester 2 dibuka.</div>
                        @endif

                        @error('pagu_semester_2')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror

                    </div>

                    {{-- Ringkasan langsung --}}
                    <div class="agr-edit-ringkas">

                        <div class="agr-pagu-stat">
                            <small>Semester 1 + 2</small>
                            <strong id="et-jumlah">Rp 0</strong>
                        </div>

                        <div class="agr-pagu-stat" id="et-sisa-box">
                            <small>Sisa belum dibagi</small>
                            <strong id="et-sisa">Rp 0</strong>
                        </div>

                    </div>

                    <div class="agr-pagu-note is-error mx-0 mt-3 mb-0" id="et-pesan" style="display:none;"></div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-simpan" id="et-simpan">Simpan Perubahan</button>
                </div>

            </form>

        </div>
    </div>
</div>

@if($errors->hasAny(['total_anggaran', 'pagu_semester_1', 'pagu_semester_2']))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const el = document.getElementById('modalEditTotal');
            if (el && window.bootstrap) {
                new bootstrap.Modal(el).show();
            }
        });
    </script>
@endif

@endif


{{-- =============================================================
    MODAL: TAMBAH TOTAL ANGGARAN SETDA (dipindah dari Dashboard)
============================================================= --}}
<div class="modal fade agr-modal" id="modalTambahAnggaran" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <form action="{{ route('admin.anggaran-master.store') }}" method="POST">
                @csrf

                <div class="modal-header">
                    <h5 class="modal-title">Tambah Total Anggaran SETDA</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <p class="text-muted small">
                        Nominal ini akan ditambahkan ke Total Anggaran SETDA.
                        Total Anggaran saat ini:
                        <strong>Rp {{ number_format($setdaTotal, 0, ',', '.') }}</strong>
                    </p>

                    <div class="mb-3">
                        <label class="form-label">
                            Nominal Anggaran <span class="text-danger">*</span>
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            name="jumlah"
                            class="form-control @error('jumlah') is-invalid @enderror"
                            value="{{ old('jumlah') }}"
                            placeholder="Contoh: 5000000000"
                            required
                        >
                        @error('jumlah')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-1">
                        <label class="form-label">Keterangan</label>
                        <textarea
                            name="keterangan"
                            class="form-control"
                            rows="3"
                            placeholder="Contoh: Alokasi anggaran APBD Tahun 2026"
                        >{{ old('keterangan') }}</textarea>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-simpan">Simpan</button>
                </div>

            </form>

        </div>
    </div>
</div>

@if($errors->has('jumlah'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const el = document.getElementById('modalTambahAnggaran');
            if (el && window.bootstrap) {
                new bootstrap.Modal(el).show();
            }
        });
    </script>
@endif

@endif


{{-- =============================================================
    JAVASCRIPT
============================================================= --}}
<script>

/*
|--------------------------------------------------------------------------
| Konfirmasi Buka Semester Baru
|--------------------------------------------------------------------------
|
| Pagu semester ini disalin ke semester berikutnya dan sisa terbawa
| dihitung otomatis, jadi admin diminta memastikan dulu.
|
*/

(function () {

    const form = document.getElementById('form-buka-semester');
    const tombol = document.getElementById('btn-konfirmasi-semester');

    if (!form || !tombol) {
        return;
    }

    // Cegah klik ganda saat proses buka semester berjalan.
    form.addEventListener('submit', function () {
        tombol.disabled = true;
        tombol.innerHTML =
            '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';
    });

})();


/*
|--------------------------------------------------------------------------
| BARU - Import Master Anggaran (file SPD)
|--------------------------------------------------------------------------
|
| - Tombol "Import Excel Master" baru aktif setelah file dipilih.
| - Klik tombol -> pop-up konfirmasi berisi nama file.
| - Data baru dikirim setelah admin klik "Ya, Import".
| - Cegah klik ganda saat proses import berjalan.
|
*/

(function () {

    const form = document.getElementById('form-import-master');

    if (!form) {
        return;
    }

    const inputFile = document.getElementById('import-master-file');
    const btnImport = document.getElementById('btn-import-master');
    const modalEl = document.getElementById('modalKonfirmasiImport');
    const elNamaFile = document.getElementById('konfirmasi-import-nama');
    const btnKonfirmasi = document.getElementById('btn-konfirmasi-import');

    inputFile.addEventListener('change', function () {
        btnImport.disabled = !(inputFile.files && inputFile.files.length > 0);
    });

    btnImport.addEventListener('click', function () {

        if (!inputFile.files || inputFile.files.length === 0) {
            return;
        }

        const nama = inputFile.files[0].name;

        if (elNamaFile) {
            elNamaFile.textContent = nama;
        }

        if (modalEl && window.bootstrap) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
            return;
        }

        // Cadangan kalau Bootstrap JS tidak termuat.
        if (confirm('Import master anggaran dari file "' + nama + '"? Pagu yang sudah ada akan diganti.')) {
            form.submit();
        }

    });

    if (btnKonfirmasi) {

        btnKonfirmasi.addEventListener('click', function () {

            btnKonfirmasi.disabled = true;
            btnKonfirmasi.innerHTML =
                '<span class="spinner-border spinner-border-sm me-2"></span>Mengimpor...';

            form.submit();

        });

    }

})();


/*
|--------------------------------------------------------------------------
| Input Pagu per Sub Kegiatan (admin)
|--------------------------------------------------------------------------
|
| - Kolom pagu terkunci. Klik ikon pensil (di sebelah kolom pagu) untuk
|   mengedit, klik X untuk membatalkan edit baris itu.
| - Format Rupiah otomatis saat mengetik (1.500.000).
| - Pagu efektif, subtotal Bagian, dan ringkasan di atas berubah langsung.
| - Sisa dihitung dari angka server + selisih yang diketik, jadi tetap
|   benar walaupun ada filter (tidak semua baris tampil).
| - Tombol simpan terkunci kalau total melebihi Total Anggaran SETDA.
| - "Simpan semua" membuka pop-up konfirmasi berisi daftar perubahan;
|   data baru dikirim setelah admin klik "Ya, Simpan".
| - Hanya baris yang berubah yang dikirim ke server.
|
*/

(function () {

    const form = document.getElementById('form-pagu-semua');

    if (!form) {
        return;
    }

    const TOTAL = Number(form.dataset.total) || 0;
    const ALOKASI_AWAL = Number(form.dataset.alokasi) || 0;

    const rows = Array.prototype.slice.call(form.querySelectorAll('.pagu-row'));

    const elAlokasi = document.getElementById('pagu-alokasi');
    const elSisa = document.getElementById('pagu-sisa');
    const boxSisa = document.getElementById('pagu-sisa-box');
    const elLebih = document.getElementById('pagu-pesan-lebih');
    const elInfo = document.getElementById('pagu-info-ubah');
    const btnSimpan = document.getElementById('pagu-simpan');
    const btnBatal = document.getElementById('pagu-batal');

    const modalEl = document.getElementById('modalKonfirmasiPagu');
    const elDaftarUbah = document.getElementById('konfirmasi-pagu-daftar');
    const elRingkasUbah = document.getElementById('konfirmasi-pagu-ringkas');
    const btnKonfirmasi = document.getElementById('btn-konfirmasi-pagu');

    function rp(n) {
        return (n < 0 ? '-' : '') + 'Rp ' + Math.abs(Math.round(n)).toLocaleString('id-ID');
    }

    function angka(v) {
        return parseInt(String(v).replace(/\D/g, ''), 10) || 0;
    }

    function hitung() {

        let selisih = 0;
        let berubah = 0;
        const subtotal = {};

        rows.forEach(function (tr) {

            const asli = Number(tr.dataset.asli) || 0;
            const terbawa = Number(tr.dataset.terbawa) || 0;
            const nilai = angka(tr.querySelector('.pagu-raw').value);

            selisih += nilai - asli;

            if (nilai !== asli) {
                berubah++;
            }

            const g = tr.dataset.grup;
            subtotal[g] = (subtotal[g] || 0) + nilai + terbawa;

            tr.classList.toggle('is-berubah', nilai !== asli);
            tr.querySelector('.pagu-efektif').textContent = rp(nilai + terbawa);

            const view = tr.querySelector('.pagu-view');
            view.classList.toggle('is-kosong', nilai <= 0);

            const lencana = tr.querySelector('.pagu-badge-kosong');
            if (lencana) {
                lencana.style.display = nilai <= 0 ? '' : 'none';
            }

        });

        Object.keys(subtotal).forEach(function (g) {
            const el = form.querySelector('[data-subtotal="' + g + '"]');
            if (el) {
                el.textContent = rp(subtotal[g]);
            }
        });

        const alokasi = ALOKASI_AWAL + selisih;
        const sisa = TOTAL - alokasi;
        const lebih = sisa < 0;

        if (elAlokasi) elAlokasi.textContent = rp(alokasi);
        if (elSisa) elSisa.textContent = rp(sisa);
        if (boxSisa) boxSisa.classList.toggle('is-over', lebih);
        if (elLebih) elLebih.style.display = lebih ? 'block' : 'none';

        elInfo.textContent = berubah > 0
            ? berubah + ' Sub Kegiatan diubah'
            : 'Belum ada perubahan';

        btnSimpan.disabled = lebih || berubah === 0;

    }

    /* ---------- Mode edit per baris (ikon pensil / X) ---------- */

    function bukaEdit(tr) {

        const view = tr.querySelector('.pagu-view');
        const btn = tr.querySelector('.pagu-edit');

        view.readOnly = false;

        btn.classList.add('is-aktif');
        btn.title = 'Batalkan edit';
        btn.innerHTML = '<i class="bi bi-x-lg"></i>';

        view.focus();
        view.select();

    }

    function tutupEdit(tr, kembalikanNilai) {

        const view = tr.querySelector('.pagu-view');
        const raw = tr.querySelector('.pagu-raw');
        const btn = tr.querySelector('.pagu-edit');

        if (kembalikanNilai) {
            const asli = Number(tr.dataset.asli) || 0;

            raw.value = asli;
            view.value = asli > 0 ? asli.toLocaleString('id-ID') : '';
        }

        view.readOnly = true;

        btn.classList.remove('is-aktif');
        btn.title = 'Edit pagu';
        btn.innerHTML = '<i class="bi bi-pencil-square"></i>';

    }

    rows.forEach(function (tr) {

        const view = tr.querySelector('.pagu-view');
        const raw = tr.querySelector('.pagu-raw');
        const btn = tr.querySelector('.pagu-edit');

        btn.addEventListener('click', function () {

            if (view.readOnly) {
                bukaEdit(tr);
            } else {
                // Klik X: batalkan edit baris ini dan kembalikan nilai awal.
                tutupEdit(tr, true);
                hitung();
            }

        });

        view.addEventListener('input', function () {

            if (view.readOnly) {
                return;
            }

            const n = angka(view.value);

            view.value = n > 0 ? n.toLocaleString('id-ID') : '';
            raw.value = n;

            hitung();

        });

        // Enter di kolom pagu tidak boleh mengirim form langsung.
        view.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
            }
        });

    });

    btnBatal.addEventListener('click', function () {

        rows.forEach(function (tr) {
            tutupEdit(tr, true);
        });

        hitung();

    });

    /* ---------- Pop-up konfirmasi sebelum simpan ---------- */

    function isiDaftarPerubahan() {

        elDaftarUbah.innerHTML = '';

        let jumlah = 0;

        rows.forEach(function (tr) {

            const asli = Number(tr.dataset.asli) || 0;
            const nilai = angka(tr.querySelector('.pagu-raw').value);

            if (nilai === asli) {
                return;
            }

            jumlah++;

            const li = document.createElement('li');

            const nama = document.createElement('span');
            nama.className = 'agr-ubah-nama';
            nama.textContent = tr.dataset.nama || 'Sub Kegiatan';

            const nilaiEl = document.createElement('span');
            nilaiEl.className = 'agr-ubah-nilai';
            nilaiEl.appendChild(document.createTextNode(rp(asli) + ' \u2192 '));

            const baru = document.createElement('strong');
            baru.textContent = rp(nilai);
            nilaiEl.appendChild(baru);

            li.appendChild(nama);
            li.appendChild(nilaiEl);
            elDaftarUbah.appendChild(li);

        });

        elRingkasUbah.textContent = jumlah + ' Sub Kegiatan akan diubah pagunya.';

        return jumlah;

    }

    btnSimpan.addEventListener('click', function () {

        const jumlah = isiDaftarPerubahan();

        if (jumlah === 0) {
            return;
        }

        if (modalEl && window.bootstrap) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
            return;
        }

        // Cadangan kalau Bootstrap JS tidak termuat.
        if (confirm('Apakah Anda yakin ingin mengubah pagu ' + jumlah + ' Sub Kegiatan?')) {
            form.requestSubmit();
        }

    });

    if (btnKonfirmasi) {

        btnKonfirmasi.addEventListener('click', function () {

            // Cegah klik ganda saat proses simpan berjalan.
            btnKonfirmasi.disabled = true;
            btnKonfirmasi.innerHTML =
                '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...';

            form.requestSubmit();

        });

    }

    form.addEventListener('submit', function (e) {

        let berubah = 0;

        rows.forEach(function (tr) {

            const asli = Number(tr.dataset.asli) || 0;
            const raw = tr.querySelector('.pagu-raw');
            const sama = angka(raw.value) === asli;

            // Baris yang tidak berubah tidak dikirim.
            raw.disabled = sama;

            if (!sama) {
                berubah++;
            }

        });

        if (berubah === 0) {
            e.preventDefault();
        }

    });

    hitung();

})();


/*
|--------------------------------------------------------------------------
| Edit Total Anggaran + Pagu Semester 1 & 2 (admin)
|--------------------------------------------------------------------------
|
| - Format Rupiah otomatis saat mengetik (1.500.000).
| - Ringkasan "Semester 1 + 2" dan "Sisa belum dibagi" berubah langsung.
| - Tombol simpan terkunci kalau:
|     * Semester 1 + 2 melebihi Total Anggaran, atau
|     * Total Anggaran lebih kecil dari pagu yang sudah dibagikan ke
|       Sub Kegiatan.
| - Modal ditutup tanpa simpan -> isian kembali ke nilai dari server.
|
*/

(function () {

    const form = document.getElementById('form-edit-total');

    if (!form) {
        return;
    }

    const modalEl = document.getElementById('modalEditTotal');
    const ALOKASI = Number(form.dataset.alokasi) || 0;

    const elJumlah = document.getElementById('et-jumlah');
    const elSisa = document.getElementById('et-sisa');
    const boxSisa = document.getElementById('et-sisa-box');
    const elPesan = document.getElementById('et-pesan');
    const btnSimpan = document.getElementById('et-simpan');

    function rp(n) {
        return (n < 0 ? '-' : '') + 'Rp ' + Math.abs(Math.round(n)).toLocaleString('id-ID');
    }

    function angka(v) {
        return parseInt(String(v).replace(/\D/g, ''), 10) || 0;
    }

    function field(key) {
        return form.querySelector('[data-rp="' + key + '"]');
    }

    function nilai(key) {
        return angka(field(key).querySelector('.rp-raw').value);
    }

    function isi(key, n) {
        const wrap = field(key);

        wrap.querySelector('.rp-raw').value = n;
        wrap.querySelector('.rp-view').value = n > 0 ? n.toLocaleString('id-ID') : '';
    }

    function hitung() {

        const total = nilai('total');
        const jumlah = nilai('s1') + nilai('s2');
        const sisa = total - jumlah;

        let pesan = '';

        if (total <= 0) {
            pesan = 'Total Anggaran harus diisi.';
        } else if (sisa < 0) {
            pesan = 'Pagu Semester 1 + 2 melebihi Total Anggaran. Kurangi dulu sebelum menyimpan.';
        } else if (total < ALOKASI) {
            pesan = 'Total Anggaran tidak boleh lebih kecil dari pagu yang sudah dibagikan ke Sub Kegiatan ('
                + rp(ALOKASI) + ').';
        }

        elJumlah.textContent = rp(jumlah);
        elSisa.textContent = rp(sisa);

        boxSisa.classList.toggle('is-over', sisa < 0);

        elPesan.textContent = pesan;
        elPesan.style.display = pesan ? 'block' : 'none';

        btnSimpan.disabled = pesan !== '';

    }

    ['total', 's1', 's2'].forEach(function (key) {

        const wrap = field(key);
        const view = wrap.querySelector('.rp-view');
        const raw = wrap.querySelector('.rp-raw');

        view.addEventListener('input', function () {

            const n = angka(view.value);

            view.value = n > 0 ? n.toLocaleString('id-ID') : '';
            raw.value = n;

            hitung();

        });

    });

    // Tutup tanpa simpan -> kembalikan ke nilai dari server.
    if (modalEl) {

        modalEl.addEventListener('hidden.bs.modal', function () {

            ['total', 's1', 's2'].forEach(function (key) {
                isi(key, Number(field(key).dataset.awal) || 0);
            });

            btnSimpan.disabled = false;
            btnSimpan.innerHTML = 'Simpan Perubahan';

            hitung();

        });

    }

    // Cegah klik ganda saat proses simpan berjalan.
    form.addEventListener('submit', function () {

        btnSimpan.disabled = true;
        btnSimpan.innerHTML =
            '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...';

    });

    hitung();

})();

</script>

@endsection