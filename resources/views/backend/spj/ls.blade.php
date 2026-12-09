@extends('layouts.app')

@section('title', 'SPJ LS - SIPUR')

@section('content')

@php
    /* Data ($grouped, $totalNilai, $filter, dst.) disiapkan SpjLsController. */
    $namaBulanId = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

    $routeFilter = $routeFilter ?? route('admin.spj.ls');
    $bolehHapus  = $bolehHapus ?? false;

    /* Label status yang ditampilkan di halaman ini: "Cair" diganti "Verifikasi".
       Hanya mengubah tulisan di layar. Status asli di database tetap 'cair'. */
    $labelStatusTampil = function ($label) {
        return strcasecmp(trim((string) $label), 'Cair') === 0 ? 'Verifikasi' : $label;
    };

    /* KOP SURAT pada detail & cetak */
    $kopData = [
        'instansi' => 'SEKRETARIAT DAERAH',
        'daerah'   => 'KABUPATEN TEGAL',
        'alamat'   => 'Jl. Dr. Soetomo No. 1 Slawi, Kabupaten Tegal, Jawa Tengah, Kode Pos 52417',
        'judul'    => 'LAPORAN SPJ PEMBAYARAN LANGSUNG (LS)',
        'logo'     => asset('assets/images/logo_setda.png'),
    ];

    $filterDari   = $filter['dari'];
    $filterSampai = $filter['sampai'];

    $tglId = function ($c) use ($namaBulanId) {
        return $c->day . ' ' . $namaBulanId[$c->month - 1] . ' ' . $c->year;
    };

    /* Mode 'bulan' hanya kalau rentangnya utuh per bulan */
    $modeAktif = 'tanggal';

    if (request('mode') === 'bulan') {
        if ($filterAktif) {
            $cekDari   = \Carbon\Carbon::parse($filterDari);
            $cekSampai = \Carbon\Carbon::parse($filterSampai);

            if ($cekDari->day === 1 && $cekSampai->isSameDay($cekSampai->copy()->endOfMonth())) {
                $modeAktif = 'bulan';
            }
        } else {
            $modeAktif = 'bulan';
        }
    }

    $labelPeriode = 'Semua periode';
    $kataPeriode  = 'periode';

    if ($filterAktif) {
        $cDari   = \Carbon\Carbon::parse($filterDari);
        $cSampai = \Carbon\Carbon::parse($filterSampai);

        if ($modeAktif === 'bulan') {
            $a = $namaBulanId[$cDari->month - 1] . ' ' . $cDari->year;
            $b = $namaBulanId[$cSampai->month - 1] . ' ' . $cSampai->year;

            $labelPeriode = $a === $b ? $a : $a . ' s/d ' . $b;
            $kataPeriode  = $a === $b ? 'bulan' : 'periode';
        } elseif ($filterDari === $filterSampai) {
            $labelPeriode = $tglId($cDari);
            $kataPeriode  = 'tanggal';
        } else {
            $labelPeriode = $tglId($cDari) . ' s/d ' . $tglId($cSampai);
        }
    }

    $jumlahSpj = $grouped->sum(function ($items) { return $items->count(); });
@endphp

<style>

/* =========================================================
   GENERAL
========================================================= */

.spjls-wrapper {
    padding: 28px 30px;
    max-width: 1500px;
    margin: 0 auto;
}

.spjls-title {
    font-size: 24px;
    font-weight: 700;
    color: #212529;
    margin: 0;
}


/* =========================================================
   CARD TOTAL ANGGARAN
========================================================= */

.spjls-total-card {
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

.spjls-total-card::after {
    content: "";
    position: absolute;
    width: 100px;
    height: 100px;
    right: -26px;
    top: -34px;
    border-radius: 50%;
    background: rgba(255, 255, 255, .12);
}

.spjls-total-label {
    position: relative;
    z-index: 1;
    font-size: 12px;
    font-weight: 600;
    color: #b5d4f4;
    margin-bottom: 2px;
}

.spjls-total-value {
    position: relative;
    z-index: 1;
    font-size: 22px;
    font-weight: 700;
    line-height: 1.2;
}


/* =========================================================
   FILTER PERIODE (mode Per Tanggal / Per Bulan)
========================================================= */

.spjls-filter {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: 12px;
    margin-bottom: 18px;
}

.spjls-filter-group {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 7px;
}

.spjls-filter-top {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
}

.spjls-filter-label {
    font-size: 13px;
    font-weight: 600;
    color: #6b7280;
}

/* TOGGLE MODE */

.spjls-mode {
    display: inline-flex;
    gap: 2px;
    padding: 3px;
    border-radius: 10px;
    background: #f1f5f9;
}

.spjls-mode button {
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

.spjls-mode button:hover {
    color: #185fa5;
}

.spjls-mode button.is-on {
    background: #fff;
    color: #185fa5;
    box-shadow: 0 1px 3px rgba(15, 23, 42, .12);
}

.spjls-filter .btn-filter {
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

.spjls-filter .btn-filter:hover {
    background: #0c447c;
}

.spjls-filter .btn-reset {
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

.spjls-filter .btn-reset:hover {
    background: #f4f7fa;
}

.spjls-filter-help {
    margin: -8px 0 16px;
    font-size: 12px;
    color: #64748b;
}

.spjls-filter-help.is-error {
    color: #dc2626;
}

.spjls-filter-help:empty {
    display: none;
}


/* FIELD PERIODE */

.spjls-periode-row {
    display: flex;
    align-items: center;
    gap: 10px;
}

.spjls-periode-row[hidden] {
    display: none;
}

.spjls-periode-wrap {
    position: relative;
}

.spjls-periode-sep {
    width: 12px;
    text-align: center;
    font-size: 18px;
    color: #94a3b8;
}

.spjls-periode-field {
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

.spjls-periode-field:hover {
    border-color: #cbd5e1;
}

.spjls-periode-field:focus-visible,
.spjls-periode-field[aria-expanded="true"] {
    outline: none;
    background: #fff;
    border-color: #185fa5;
    box-shadow: 0 0 0 3px rgba(24, 95, 165, .12);
}

.spjls-periode-field i {
    color: #94a3b8;
    font-size: 14px;
}

.spjls-periode-text {
    flex: 1;
    white-space: nowrap;
}

.spjls-periode-text.is-placeholder {
    color: #94a3b8;
}


/* POPUP KALENDER TANGGAL */

.spjls-pop {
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

.spjls-pop.is-open {
    display: block;
}

.spjls-cal-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 30px;
    margin-bottom: 8px;
    font-size: 14px;
    font-weight: 700;
    color: #212529;
}

.spjls-cal-title {
    flex: 1;
    text-align: center;
}

.spjls-pop-nav {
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

.spjls-pop-nav:hover {
    background: #f1f5f9;
}

.spjls-cal-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 2px;
}

.spjls-cal-dow {
    height: 26px;
    line-height: 26px;
    text-align: center;
    font-size: 11px;
    font-weight: 600;
    color: #94a3b8;
}

.spjls-day {
    height: 34px;
    padding: 0;
    border: none;
    border-radius: 8px;
    background: transparent;
    color: #334155;
    font-size: 13px;
    cursor: pointer;
}

.spjls-day:hover {
    background: #f1f5f9;
}

.spjls-day.is-today {
    box-shadow: inset 0 0 0 1px #94a3b8;
}

.spjls-day.is-in {
    background: #e6f1fb;
    color: #185fa5;
    border-radius: 0;
}

.spjls-day.is-edge,
.spjls-day.is-edge:hover {
    background: #185fa5;
    color: #fff;
    border-radius: 8px;
}

.spjls-pop-clear {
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

.spjls-pop-clear:hover {
    background: #f1f5f9;
}


/* POPUP PILIH BULAN */

.spjls-month-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 6px;
}

.spjls-mon {
    height: 40px;
    padding: 0;
    border: none;
    border-radius: 8px;
    background: transparent;
    color: #334155;
    font-size: 13px;
    cursor: pointer;
}

.spjls-mon:hover {
    background: #f1f5f9;
}

.spjls-mon.is-today {
    box-shadow: inset 0 0 0 1px #94a3b8;
}

.spjls-mon.is-in {
    background: #e6f1fb;
    color: #185fa5;
}

.spjls-mon.is-edge,
.spjls-mon.is-edge:hover {
    background: #185fa5;
    color: #fff;
}


/* INFO HASIL PENCARIAN PERIODE */

.spjls-result {
    position: relative;
    margin-bottom: 18px;
    padding: 16px 20px 16px 24px;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 2px 10px rgba(15, 23, 42, .04);
    overflow: hidden;
}

.spjls-result::before {
    content: "";
    position: absolute;
    top: 0;
    bottom: 0;
    left: 0;
    width: 4px;
    background: #22c55e;
}

.spjls-result.is-empty::before {
    background: #f59e0b;
}

.spjls-result-head {
    display: flex;
    align-items: center;
    gap: 14px;
}

.spjls-result-icon {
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

.spjls-result.is-empty .spjls-result-icon {
    background: #fef3c7;
    color: #d97706;
}

.spjls-result-text {
    flex: 1;
    min-width: 0;
}

.spjls-result-title {
    font-size: 15px;
    font-weight: 700;
    line-height: 1.3;
    color: #0f172a;
}

.spjls-result-sub {
    margin-top: 2px;
    font-size: 13px;
    color: #64748b;
}

.spjls-result-sub strong {
    font-weight: 600;
    color: #334155;
}

.spjls-result-count {
    flex: none;
    min-width: 64px;
    padding: 6px 14px;
    border-radius: 10px;
    background: #f0fdf4;
    color: #166534;
    text-align: center;
    line-height: 1.2;
}

.spjls-result-count b {
    display: block;
    font-size: 20px;
    font-weight: 700;
}

.spjls-result-count span {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: #16a34a;
}

.spjls-bulan-detail {
    display: grid;
    grid-template-columns: max-content 1fr;
    align-items: center;
    gap: 12px 20px;
    margin-top: 14px;
    padding-top: 14px;
    border-top: 1px dashed #e2e8f0;
}

.spjls-bulan-lbl {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 600;
    color: #475569;
}

.spjls-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #22c55e;
}

.spjls-dot.is-kosong {
    background: #cbd5e1;
}

.spjls-bulan-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.spjls-chip {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 500;
    white-space: nowrap;
}

.spjls-chip.is-ada {
    padding-right: 4px;
    background: #f0fdf4;
    color: #166534;
}

.spjls-chip.is-kosong {
    background: #f1f5f9;
    color: #475569;
}

.spjls-chip-n {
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

.spjls-toolbar {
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

.spjls-toolbar-info {
    font-size: 13px;
    color: #64748b;
}

.spjls-toolbar-info strong {
    font-weight: 700;
    color: #185fa5;
}

.spjls-btn-cetak-semua {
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

.spjls-btn-cetak-semua:hover {
    background: #0c447c;
}

.spjls-btn-cetak-semua:disabled {
    opacity: .45;
    cursor: not-allowed;
}


.spjls-table tbody tr.spjls-total th {
    padding: 15px 12px;
    background: #0f2d52;
    color: #fff;
    font-size: 14px;
    font-weight: 700;
    border: none;
}

.spjls-table tbody tr.spjls-total th.spjls-subtotal-label {
    text-align: right;
}

.spjls-table tbody tr.spjls-total th.spjls-subtotal-value {
    text-align: right;
    white-space: nowrap;
    color: #fff;
}

.spjls-total-n {
    margin-left: 6px;
    font-size: 12px;
    font-weight: 400;
    color: #b5d4f4;
}


/* =========================================================
   CARD TABEL
========================================================= */

.spjls-card {
    background: #fff;
    border: 1px solid #edf0f3;
    border-radius: 14px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, .05);
    overflow: hidden;
}

.spjls-table-wrapper {
    overflow-x: auto;
}

.spjls-table {
    width: 100%;
    min-width: 1120px;
    border-collapse: collapse;
    font-size: 13px;
}


/* HEADER */

.spjls-table thead th {
    background: #185fa5;
    color: #fff;
    font-weight: 600;
    padding: 14px 12px;
    border: none;
    white-space: nowrap;
}


/* BARIS */

.spjls-table tbody td {
    padding: 13px 12px;
    border-bottom: 1px solid #edf0f3;
    color: #333;
    vertical-align: middle;
}

.spjls-table tbody tr.spjls-row {
    transition: .15s ease;
}

.spjls-table tbody tr.spjls-row:hover {
    background: #f6faff;
}

.spjls-table tbody tr.spjls-row.is-terkunci td {
    background: #f8fafc;
    color: #64748b;
}

.spjls-table tbody tr.spjls-row.is-terkunci .spjls-kode {
    color: #7c93ad;
}

.spjls-table tbody tr.spjls-row.is-dipilih td {
    background: #eaf2fc;
}

.spjls-no {
    width: 50px;
    text-align: center;
    color: #8a8f98;
}

.spjls-kode {
    width: 160px;
    font-weight: 700;
    color: #185fa5;
    white-space: nowrap;
}

.spjls-status {
    width: 140px;
    text-align: center;
}

.spjls-anggaran {
    width: 190px;
    text-align: right;
    font-weight: 600;
    white-space: nowrap;
}

.spjls-aksi {
    width: 150px;
    text-align: center;
    white-space: nowrap;
}


/* KOTAK CENTANG */

.spjls-cek-col {
    width: 44px;
    text-align: center;
}

.spjls-cek {
    width: 16px;
    height: 16px;
    margin: 0;
    cursor: pointer;
    accent-color: #185fa5;
    vertical-align: middle;
}

.spjls-cek:disabled {
    cursor: not-allowed;
}


/* NAMA BAGIAN (PRK, dll) */

.spjls-group td {
    background: #e6f1fb;
    color: #0c447c;
    font-weight: 700;
    padding: 11px 14px !important;
    border-left: 4px solid #185fa5;
}

.spjls-group-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}

.spjls-group-nama {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    margin: 0;
    cursor: pointer;
}

.spjls-btn-bagian {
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

.spjls-btn-bagian:hover {
    background: #185fa5;
    border-color: #185fa5;
    color: #fff;
}

.spjls-btn-bagian:disabled {
    opacity: .45;
    cursor: not-allowed;
}

.spjls-btn-bagian:disabled:hover {
    background: #fff;
    border-color: #b5d4f4;
    color: #185fa5;
}


/* SUBTOTAL */

.spjls-subtotal th {
    background: #f4f7fa;
    padding: 14px 12px;
    font-weight: 700;
    border-bottom: 1px solid #edf0f3;
}

.spjls-subtotal th.spjls-subtotal-label {
    text-align: right;
    color: #444;
}

.spjls-subtotal th.spjls-subtotal-value {
    text-align: right;
    color: #185fa5;
    white-space: nowrap;
}


/* TANGGAL MASUK SPMGU (ikon kalender + jam WIB) */

.spjls-tgl {
    width: 150px;
    text-align: center;
    color: #475569;
    white-space: nowrap;
}

.spjls-tgl-tanggal {
    font-weight: 600;
    color: #334155;
}

.spjls-tgl-tanggal i {
    margin-right: 4px;
    color: #94a3b8;
    font-size: 12px;
}

.spjls-tgl-jam {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    margin-top: 3px;
    font-size: 12px;
    color: #64748b;
}

.spjls-tgl-jam svg {
    width: 12px;
    height: 12px;
    stroke: #94a3b8;
}


/* AKSI */

.spjls-btn-aksi {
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

.spjls-btn-aksi:hover {
    background: #e6f1fb;
    border-color: #b5d4f4;
}


/* KOSONG */

.spjls-empty {
    text-align: center;
    padding: 45px 15px !important;
    color: #8a8f98 !important;
}

.spjls-empty i {
    display: block;
    font-size: 35px;
    margin-bottom: 10px;
}


/* =========================================================
   MODAL DETAIL SPJ
========================================================= */

.spjls-modal {
    position: fixed;
    inset: 0;
    z-index: 1050;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(15, 23, 42, .45);
}

.spjls-modal.is-open {
    display: flex;
}

.spjls-modal-box {
    width: 100%;
    max-width: 1020px;
    max-height: 92vh;
    overflow-y: auto;
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 20px 50px rgba(15, 23, 42, .25);
}

.spjls-modal-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px;
    border-bottom: 1px solid #edf0f3;
}

.spjls-modal-head h5 {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #212529;
}

.spjls-modal-x {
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

.spjls-modal-x:hover {
    background: #f1f5f9;
}

.spjls-modal-body {
    padding: 16px 22px 4px;
}

.spjls-detail-row {
    display: grid;
    grid-template-columns: 170px 1fr;
    gap: 12px;
    padding: 8px 0;
    border-bottom: 1px dashed #e2e8f0;
    font-size: 13px;
}

.spjls-detail-row:last-child {
    border-bottom: none;
}

.spjls-detail-row dt {
    font-weight: 600;
    color: #64748b;
}

.spjls-detail-row dd {
    margin: 0;
    color: #212529;
    word-break: break-word;
}

.spjls-modal-foot {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 14px 20px 18px;
}

.spjls-modal-foot button {
    height: 38px;
    padding: 0 18px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.spjls-modal-foot .btn-tutup {
    border: 1px solid #e2e8f0;
    background: #fff;
    color: #555;
}


/* KOP SURAT (di popup detail) */

.spjls-kop {
    padding-bottom: 10px;
    margin-bottom: 14px;
    border-bottom: 3px double #334155;
    text-align: center;
}

.spjls-kop-head {
    display: flex;
    align-items: center;
    gap: 14px;
}

.spjls-kop-logo {
    flex: none;
    width: 72px;
    height: 72px;
    object-fit: contain;
}

.spjls-kop-spacer {
    flex: none;
    width: 72px;
}

.spjls-kop-teks {
    flex: 1;
    min-width: 0;
    text-align: center;
}

.spjls-kop-instansi {
    font-size: 17px;
    font-weight: 700;
    letter-spacing: .02em;
    line-height: 1.25;
    color: #0f172a;
}

.spjls-kop-alamat {
    margin-top: 4px;
    font-size: 12px;
    color: #64748b;
}

.spjls-kop-judul {
    margin-top: 10px;
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
}

.spjls-kop-sub {
    margin-top: 2px;
    font-size: 12px;
    color: #475569;
}


/* TABEL RINCIAN BELANJA (di popup detail) */

.spjls-rinci-judul {
    margin: 16px 0 8px;
    font-size: 13px;
    font-weight: 700;
    color: #0c447c;
}

.spjls-rinci-wrap {
    overflow-x: auto;
    margin-bottom: 10px;
}

.spjls-rinci {
    width: 100%;
    min-width: 760px;
    border-collapse: collapse;
    font-size: 12px;
}

.spjls-rinci th {
    padding: 9px 8px;
    border: 1px solid #b5d4f4;
    background: #185fa5;
    color: #fff;
    font-weight: 600;
    text-align: center;
    vertical-align: middle;
}

.spjls-rinci td {
    padding: 8px;
    border: 1px solid #e2e8f0;
    color: #334155;
    vertical-align: top;
}

.spjls-rinci td.num {
    text-align: right;
    white-space: nowrap;
}

.spjls-rinci td.kode {
    white-space: nowrap;
    font-weight: 600;
    color: #185fa5;
}

.spjls-rinci tr.grup td {
    background: #e6f1fb;
    color: #0c447c;
    font-weight: 700;
}

.spjls-rinci tr.total td {
    background: #f4f7fa;
    font-weight: 700;
    color: #0f172a;
}

.spjls-rinci-kosong {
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

.spjls-pilih-box {
    max-width: 680px;
}

.spjls-pilih-bar {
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

.spjls-pilih-all {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin: 0;
    font-weight: 600;
    color: #334155;
    cursor: pointer;
}

.spjls-pilih-info {
    color: #64748b;
}

.spjls-pilih-list {
    max-height: 50vh;
    overflow-y: auto;
    padding: 6px 20px;
}

.spjls-pilih-grup {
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

.spjls-pilih-item {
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

.spjls-pilih-item:hover {
    background: #f6faff;
}

.spjls-pilih-kode {
    font-weight: 700;
    color: #185fa5;
    white-space: nowrap;
}

.spjls-pilih-nama {
    color: #334155;
}

.spjls-pilih-ang {
    font-weight: 600;
    color: #475569;
    white-space: nowrap;
}

.spjls-modal-foot .btn-cetak {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border: none;
    background: #185fa5;
    color: #fff;
}

.spjls-modal-foot .btn-cetak:hover {
    background: #0c447c;
}

.spjls-modal-foot .btn-cetak:disabled {
    opacity: .45;
    cursor: not-allowed;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 768px) {

    .spjls-wrapper {
        padding: 20px 15px;
    }

    .spjls-title {
        font-size: 20px;
    }

    .spjls-total-card {
        width: 100%;
    }

    .spjls-total-value {
        font-size: 20px;
    }

    .spjls-filter .btn-filter,
    .spjls-filter .btn-reset {
        width: 100%;
        justify-content: center;
        text-align: center;
        margin-left: 0;
    }

    .spjls-filter-group {
        width: 100%;
    }

    .spjls-periode-row {
        width: 100%;
    }

    .spjls-periode-wrap {
        flex: 1;
        min-width: 0;
    }

    .spjls-periode-field {
        width: 100%;
        padding: 0 10px;
    }

    .spjls-pop {
        width: min(280px, calc(100vw - 40px));
    }

    .spjls-periode-wrap--akhir .spjls-pop {
        left: auto;
        right: 0;
    }

    .spjls-result {
        padding: 14px 14px 14px 20px;
    }

    .spjls-bulan-detail {
        grid-template-columns: 1fr;
        gap: 8px;
    }

    .spjls-bulan-chips {
        margin-bottom: 6px;
    }

    .spjls-toolbar {
        padding: 12px 14px;
    }

    .spjls-btn-cetak-semua {
        width: 100%;
        justify-content: center;
    }

    .spjls-detail-row {
        grid-template-columns: 1fr;
        gap: 3px;
    }

    .spjls-pilih-item {
        grid-template-columns: 20px 1fr auto;
    }

    .spjls-pilih-kode {
        grid-column: 2 / 4;
    }

    .spjls-pilih-nama {
        grid-column: 2;
    }

    .spjls-kop-logo {
        width: 52px;
        height: 52px;
    }

    .spjls-kop-spacer {
        width: 52px;
    }

    .spjls-kop-instansi {
        font-size: 14px;
    }

}

</style>

<style>
.spjls-tabs{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}
.spjls-tab{height:32px;padding:0 14px;border:1px solid #e2e8f0;border-radius:20px;background:#fff;color:#334155;font-size:12px;cursor:pointer}
.spjls-tab:hover{border-color:#b5d4f4}
.spjls-tab.is-on{background:#185fa5;border-color:#185fa5;color:#fff;font-weight:600}
.spjls-badge{display:inline-flex;padding:3px 10px;border-radius:20px;background:#e6f1fb;color:#185fa5;font-size:11px;font-weight:600;white-space:nowrap}
.spjls-badge.is-cair{background:#e3f8ec;color:#18844a}
.spjls-badge.is-tunggu{background:#fef3c7;color:#b45309}
.spjls-badge.is-tolak{background:#fee2e2;color:#b91c1c}
.spjls-sub{display:block;margin-top:3px;font-size:11.5px;color:#64748b}
</style>


<div class="container-fluid spjls-wrapper">

    {{-- =====================================================
         HEADER + TOTAL ANGGARAN
    ====================================================== --}}

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">

        <h4 class="spjls-title">
            {{ $judul ?? 'SPJ Tahap SPM-LS' }}
        </h4>

        <div class="spjls-total-card">

            <div class="spjls-total-label">
                Total Nilai Diajukan
            </div>

            <div class="spjls-total-value">
                Rp {{ number_format($totalNilai, 0, ',', '.') }}
            </div>

        </div>

    </div>


    {{-- =====================================================
         FILTER PERIODE (berdasarkan tanggal SPM-LS)
         Dua pilihan:
         - Per Tanggal : tanggal awal - tanggal akhir
                         (satu hari: isi tanggal awal saja; rentang: isi keduanya)
         - Per Bulan   : bulan awal - bulan akhir
                         (satu bulan: isi bulan awal saja; rentang: isi keduanya)
                         otomatis tanggal 1 bulan awal s/d akhir bulan akhir
         Query string ke controller tetap: dari_tanggal, sampai_tanggal (Y-m-d)
         + mode (bulan / tanggal) hanya untuk mengingat tampilan.
    ====================================================== --}}

    <form method="GET" action="{{ $routeFilter }}" class="spjls-filter" id="spjls-filter-form" autocomplete="off">

        <div class="spjls-filter-group" id="spjls-filter-group">

            <div class="spjls-filter-top">

                <span class="spjls-filter-label">Periode</span>

                <div class="spjls-mode" role="tablist" aria-label="Cari berdasarkan">
                    <button type="button" id="spjls-mode-tanggal" data-mode="tanggal" role="tab"
                            class="{{ $modeAktif === 'tanggal' ? 'is-on' : '' }}"
                            aria-selected="{{ $modeAktif === 'tanggal' ? 'true' : 'false' }}">Per Tanggal</button>
                    <button type="button" id="spjls-mode-bulan" data-mode="bulan" role="tab"
                            class="{{ $modeAktif === 'bulan' ? 'is-on' : '' }}"
                            aria-selected="{{ $modeAktif === 'bulan' ? 'true' : 'false' }}">Per Bulan</button>
                </div>

            </div>

            {{-- MODE PER TANGGAL --}}
            <div class="spjls-periode-row" id="spjls-row-tanggal" {{ $modeAktif === 'tanggal' ? '' : 'hidden' }}>

                <div class="spjls-periode-wrap" id="spjls-wrap-awal">

                    <button type="button" class="spjls-periode-field" id="spjls-field-awal"
                            aria-haspopup="dialog" aria-expanded="false" aria-controls="spjls-pop-awal">
                        <i class="fa fa-calendar" aria-hidden="true"></i>
                        <span class="spjls-periode-text" id="spjls-text-awal"></span>
                        <i class="fa fa-chevron-down" aria-hidden="true"></i>
                    </button>

                    <div class="spjls-pop" id="spjls-pop-awal" role="dialog" aria-label="Pilih tanggal awal"></div>

                </div>

                <span class="spjls-periode-sep" aria-hidden="true">-</span>

                <div class="spjls-periode-wrap spjls-periode-wrap--akhir" id="spjls-wrap-akhir">

                    <button type="button" class="spjls-periode-field" id="spjls-field-akhir"
                            aria-haspopup="dialog" aria-expanded="false" aria-controls="spjls-pop-akhir">
                        <i class="fa fa-calendar" aria-hidden="true"></i>
                        <span class="spjls-periode-text" id="spjls-text-akhir"></span>
                        <i class="fa fa-chevron-down" aria-hidden="true"></i>
                    </button>

                    <div class="spjls-pop" id="spjls-pop-akhir" role="dialog" aria-label="Pilih tanggal akhir"></div>

                </div>

            </div>

            {{-- MODE PER BULAN (bulan awal - bulan akhir) --}}
            <div class="spjls-periode-row" id="spjls-row-bulan" {{ $modeAktif === 'bulan' ? '' : 'hidden' }}>

                <div class="spjls-periode-wrap" id="spjls-wrap-bulanAwal">

                    <button type="button" class="spjls-periode-field" id="spjls-field-bulanAwal"
                            aria-haspopup="dialog" aria-expanded="false" aria-controls="spjls-pop-bulanAwal">
                        <i class="fa fa-calendar" aria-hidden="true"></i>
                        <span class="spjls-periode-text" id="spjls-text-bulanAwal"></span>
                        <i class="fa fa-chevron-down" aria-hidden="true"></i>
                    </button>

                    <div class="spjls-pop" id="spjls-pop-bulanAwal" role="dialog" aria-label="Pilih bulan awal"></div>

                </div>

                <span class="spjls-periode-sep" aria-hidden="true">-</span>

                <div class="spjls-periode-wrap spjls-periode-wrap--akhir" id="spjls-wrap-bulanAkhir">

                    <button type="button" class="spjls-periode-field" id="spjls-field-bulanAkhir"
                            aria-haspopup="dialog" aria-expanded="false" aria-controls="spjls-pop-bulanAkhir">
                        <i class="fa fa-calendar" aria-hidden="true"></i>
                        <span class="spjls-periode-text" id="spjls-text-bulanAkhir"></span>
                        <i class="fa fa-chevron-down" aria-hidden="true"></i>
                    </button>

                    <div class="spjls-pop" id="spjls-pop-bulanAkhir" role="dialog" aria-label="Pilih bulan akhir"></div>

                </div>

            </div>

        </div>

        <input type="hidden" name="mode"           id="spjls-mode-input"     value="{{ $modeAktif }}">
        <input type="hidden" name="dari_tanggal"   id="spjls-dari-tanggal"   value="{{ $filterDari }}">
        <input type="hidden" name="sampai_tanggal" id="spjls-sampai-tanggal" value="{{ $filterSampai }}">

        <button type="submit" class="btn-filter">
            Filter
        </button>

        @if ($filterAktif)
            <a href="{{ $routeFilter }}" class="btn-reset">
                Reset
            </a>
        @endif

    </form>

    <div class="spjls-filter-help" id="spjls-help" role="alert"></div>

    @if ($filterAktif)
        <div class="spjls-result {{ $jumlahSpj ? 'is-found' : 'is-empty' }}" role="status">
            <div class="spjls-result-head">
                <div class="spjls-result-icon">
                    <i class="fa {{ $jumlahSpj ? 'fa-check' : 'fa-search' }}" aria-hidden="true"></i>
                </div>
                <div class="spjls-result-text">
                    <div class="spjls-result-title">{{ $jumlahSpj ? 'SPJ ditemukan' : 'SPJ tidak ditemukan' }}</div>
                    <div class="spjls-result-sub">
                        Dicairkan pada {{ $kataPeriode }} <strong>{{ $labelPeriode }}</strong>
                    </div>
                </div>
                @if ($jumlahSpj)
                    <div class="spjls-result-count">
                        <b>{{ $jumlahSpj }}</b>
                        <span>SPJ</span>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Pesan sukses "SPM-LS berhasil diturunkan ..." tidak ditampilkan di halaman ini.
         Pesan sukses lain (misalnya setelah hapus SPJ) tetap muncul. --}}
    @if (session('success') && ! \Illuminate\Support\Str::contains((string) session('success'), 'diturunkan'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    @unless ($kolomJenisAda)
        <div class="alert alert-warning">
            Kolom <strong>jenis_spj</strong> belum ada di tabel SPJ, sehingga data LS belum bisa ditampilkan.
        </div>
    @endunless

    @if ($jumlahSpj > 0)
        <div class="spjls-toolbar">
            <div class="spjls-toolbar-info">
                <strong>{{ $jumlahSpj }} SPJ</strong>
                &nbsp;&middot;&nbsp; {{ $bolehHapus ? 'Cetak rekap semua bagian.' : 'Cetak rekap SPJ bagian Anda.' }} SPJ yang dicetak bisa dipilih di dialog berikutnya.
            </div>
            <button type="button" class="spjls-btn-cetak-semua js-cetak-semua">
                <i class="fa fa-print" aria-hidden="true"></i>
                Cetak Semua
            </button>
        </div>
    @endif

    <div class="spjls-card">
        <div class="spjls-table-wrapper">
            <table class="spjls-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width:50px">No</th>
                        <th style="width:150px">Kode SPJ</th>
                        <th>Nama Kegiatan</th>
                        <th style="width:200px">Penerima</th>
                        <th class="text-center" style="width:140px">Status</th>
                        <th class="text-center" style="width:130px">Tgl SPM-LS</th>
                        <th class="text-end" style="width:170px">Nilai Diajukan</th>
                        <th class="text-center" style="width:140px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($grouped as $bagian => $items)

                        {{-- Baris judul bagian (nama bagian + tombol Cetak Bagian) dihapus.
                             $idGrup tetap dipakai untuk data-grup di tiap baris. --}}
                        @php $idGrup = $loop->index; @endphp

                        @foreach ($items as $item)
                            <tr class="spjls-row"
                                data-grup="{{ $idGrup }}"
                                data-spj-id="{{ $item['id'] }}"
                                data-status="{{ $item['status'] }}"
                                data-status-label="{{ $labelStatusTampil($item['status_label']) }}"
                                data-kode="{{ $item['kode'] }}"
                                data-bagian="{{ $bagian }}"
                                data-kegiatan="{{ $item['kegiatan'] }}"
                                data-penerima="{{ $item['penerima'] }}"
                                data-npwp="{{ $item['npwp'] }}"
                                data-rekening="{{ $item['rekening'] }}"
                                data-atas-nama="{{ $item['atas_nama'] }}"
                                data-tanggal="{{ $item['tanggal'] }}"
                                data-nilai="Rp {{ number_format($item['nilai'], 0, ',', '.') }}"
                                data-nilai-num="{{ $item['nilai'] }}"
                                data-nominal="Rp {{ number_format($item['nominal_cair'], 0, ',', '.') }}"
                                data-nominal-num="{{ $item['nominal_cair'] }}"
                                data-rincian="{{ json_encode($item['rincian']) }}">

                                <td class="spjls-no">{{ $loop->iteration }}</td>
                                <td class="spjls-kode">{{ $item['kode'] }}</td>
                                <td>{{ $item['kegiatan'] }}</td>
                                <td>
                                    {{ $item['penerima'] }}
                                    <span class="spjls-sub">{{ $item['rekening'] }}</span>
                                </td>
                                <td class="spjls-status">
                                    <span class="spjls-badge {{ $item['status_kelas'] }}">{{ $labelStatusTampil($item['status_label']) }}</span>
                                </td>
                                <td class="spjls-tgl">{{ $item['tanggal'] }}</td>
                                <td class="spjls-anggaran">Rp {{ number_format($item['nilai'], 0, ',', '.') }}</td>
                                <td class="spjls-aksi">
                                    <button type="button" class="spjls-btn-aksi js-lihat" title="Lihat detail" aria-label="Lihat detail">
                                        <i class="fa fa-eye" aria-hidden="true"></i>
                                    </button>
                                    <button type="button" class="spjls-btn-aksi js-cetak-row" title="Cetak" aria-label="Cetak">
                                        <i class="fa fa-print" aria-hidden="true"></i>
                                    </button>
                                    @if ($bolehHapus && ! empty($item['url_hapus']))
                                        <button type="button" class="spjls-btn-aksi spj-btn-hapus js-hapus-spj" title="Hapus SPJ" aria-label="Hapus SPJ"
                                                data-action="{{ $item['url_hapus'] }}" data-kode="{{ $item['kode'] }}" data-bagian="{{ $bagian }}">
                                            <i class="fa fa-trash" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach

                        <tr class="spjls-subtotal">
                            <th colspan="6" class="spjls-subtotal-label">Subtotal {{ $bagian }}</th>
                            <th class="spjls-subtotal-value">Rp {{ number_format($items->sum('nilai'), 0, ',', '.') }}</th>
                            <th></th>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="spjls-empty">
                                <i class="fa fa-folder-open"></i>
                                {{ $filterAktif ? 'SPJ LS tidak ditemukan pada periode yang dipilih.' : 'Belum ada SPJ LS yang SPM-LS-nya diturunkan.' }}
                            </td>
                        </tr>

                    @endforelse

                    @if ($jumlahSpj > 0)
                        <tr class="spjls-total">
                            <th colspan="6" class="spjls-subtotal-label">
                                Total Keseluruhan
                                <span class="spjls-total-n" id="spjls-total-n">({{ $jumlahSpj }} SPJ)</span>
                            </th>
                            <th class="spjls-subtotal-value" id="spjls-total-nilai">Rp {{ number_format($totalNilai, 0, ',', '.') }}</th>
                            <th></th>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

</div>

{{-- =====================================================
     MODAL DETAIL SPJ (hanya tombol Tutup, cetak lewat kolom Aksi)
====================================================== --}}

<div class="spjls-modal" id="spjls-modal" role="dialog" aria-modal="true" aria-labelledby="spjls-modal-judul">
    <div class="spjls-modal-box">

        <div class="spjls-modal-head">
            <h5 id="spjls-modal-judul">Detail SPJ</h5>
            <button type="button" class="spjls-modal-x" id="spjls-modal-x" aria-label="Tutup">&times;</button>
        </div>

        <div class="spjls-modal-body" id="spjls-modal-body"></div>

        <div class="spjls-modal-foot">
            <button type="button" class="btn-tutup" id="spjls-modal-tutup">Tutup</button>
        </div>

    </div>
</div>


{{-- =====================================================
     DIALOG PILIH SPJ UNTUK DICETAK
     Dibuka oleh tombol Cetak Semua / Cetak Bagian. Isinya diisi lewat JavaScript.
====================================================== --}}

<div class="spjls-modal" id="spjls-pilih-modal" role="dialog" aria-modal="true" aria-labelledby="spjls-pilih-judul">
    <div class="spjls-modal-box spjls-pilih-box">

        <div class="spjls-modal-head">
            <h5 id="spjls-pilih-judul">Cetak SPJ</h5>
            <button type="button" class="spjls-modal-x" id="spjls-pilih-x" aria-label="Tutup">&times;</button>
        </div>

        <div class="spjls-pilih-bar">
            <label class="spjls-pilih-all">
                <input type="checkbox" class="spjls-cek" id="spjls-pilih-semua" checked>
                Pilih semua
            </label>
            <span class="spjls-pilih-info" id="spjls-pilih-info"></span>
        </div>

        <div class="spjls-pilih-list" id="spjls-pilih-list"></div>

        <div class="spjls-modal-foot">
            <button type="button" class="btn-tutup" id="spjls-pilih-batal">Batal</button>
            <button type="button" class="btn-cetak" id="spjls-pilih-cetak">
                <i class="fa fa-print" aria-hidden="true"></i>
                Cetak
            </button>
        </div>

    </div>
</div>


<script>
(function () {

    var NAMA  = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    var SINGK = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    var HARI  = ['Sen','Sel','Rab','Kam','Jum','Sab','Min'];
    var HELP  = '';

    var KOP = @json($kopData);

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

    var form = document.getElementById('spjls-filter-form');
    var help = document.getElementById('spjls-help');

    function buatPicker(nama, kosong) {
        return {
            wrap:  document.getElementById('spjls-wrap-' + nama),
            field: document.getElementById('spjls-field-' + nama),
            pop:   document.getElementById('spjls-pop-' + nama),
            text:  document.getElementById('spjls-text-' + nama),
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

    var rowTanggal = document.getElementById('spjls-row-tanggal');
    var rowBulan   = document.getElementById('spjls-row-bulan');
    var modeInput  = document.getElementById('spjls-mode-input');
    var btnMode    = {
        tanggal: document.getElementById('spjls-mode-tanggal'),
        bulan:   document.getElementById('spjls-mode-bulan')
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
        document.getElementById('spjls-dari-tanggal').value   = awal;
        document.getElementById('spjls-sampai-tanggal').value = (akhir === null) ? awal : akhir;
    }

    /* mode bulan: dari = tanggal 1 bulan awal, sampai = tanggal terakhir bulan akhir
       (bulan akhir kosong = bulan awal, jadi satu bulan penuh) */
    function isiHiddenBulan() {
        if (bulanAwal === null) return;
        var ujung = bulanAkhir || bulanAwal;
        document.getElementById('spjls-dari-tanggal').value   = iso(bulanAwal.y, bulanAwal.m, 1);
        document.getElementById('spjls-sampai-tanggal').value = iso(ujung.y, ujung.m, hariTerakhir(ujung));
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

        h += '<div class="spjls-cal-head">' +
             '<button type="button" class="spjls-pop-nav" data-nav="-12" aria-label="Tahun sebelumnya"><i class="fa fa-angle-double-left" aria-hidden="true"></i></button>' +
             '<button type="button" class="spjls-pop-nav" data-nav="-1" aria-label="Bulan sebelumnya"><i class="fa fa-chevron-left" aria-hidden="true"></i></button>' +
             '<span class="spjls-cal-title">' + NAMA[v.m] + ' ' + v.y + '</span>' +
             '<button type="button" class="spjls-pop-nav" data-nav="1" aria-label="Bulan berikutnya"><i class="fa fa-chevron-right" aria-hidden="true"></i></button>' +
             '<button type="button" class="spjls-pop-nav" data-nav="12" aria-label="Tahun berikutnya"><i class="fa fa-angle-double-right" aria-hidden="true"></i></button>' +
             '</div>';

        h += '<div class="spjls-cal-grid">';

        HARI.forEach(function (n) { h += '<span class="spjls-cal-dow">' + n + '</span>'; });

        var offset = (new Date(v.y, v.m, 1).getDay() + 6) % 7;   /* Senin = kolom pertama */
        var jumlah = new Date(v.y, v.m + 1, 0).getDate();

        for (var i = 0; i < offset; i++) h += '<span></span>';

        for (var d = 1; d <= jumlah; d++) {
            var s = iso(v.y, v.m, d), cls = 'spjls-day';
            if (s === awal || s === akhir) cls += ' is-edge';
            else if (awal !== null && akhir !== null && s > awal && s < akhir) cls += ' is-in';
            if (s === isoHariIni) cls += ' is-today';
            h += '<button type="button" class="' + cls + '" data-d="' + s + '">' + d + '</button>';
        }

        h += '</div>';

        if (w === 'akhir' && akhir !== null) {
            h += '<button type="button" class="spjls-pop-clear" data-clear="1">Kosongkan tanggal akhir</button>';
        }

        P[w].pop.innerHTML = h;
    }

    /* popup pilih bulan: 12 bulan dalam grid 3 kolom, navigasi per tahun.
       Dipakai untuk bulan awal dan bulan akhir; rentang di antaranya diberi warna muda. */
    function gambarBulan(w) {
        var tahun = tahunView[w], h = '';

        h += '<div class="spjls-cal-head">' +
             '<button type="button" class="spjls-pop-nav" data-nav="-1" aria-label="Tahun sebelumnya"><i class="fa fa-chevron-left" aria-hidden="true"></i></button>' +
             '<span class="spjls-cal-title">' + tahun + '</span>' +
             '<button type="button" class="spjls-pop-nav" data-nav="1" aria-label="Tahun berikutnya"><i class="fa fa-chevron-right" aria-hidden="true"></i></button>' +
             '</div>';

        h += '<div class="spjls-month-grid">';

        for (var m = 0; m < 12; m++) {
            var cls = 'spjls-mon', u = tahun * 12 + m;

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
            h += '<button type="button" class="spjls-pop-clear" data-clear="1">Kosongkan bulan akhir</button>';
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
        var cLogo   = cetak ? 'kop-logo'   : 'spjls-kop-logo';
        var cSpacer = cetak ? 'kop-spacer' : 'spjls-kop-spacer';

        var logo = KOP.logo
            ? '<img src="' + esc(KOP.logo) + '" alt="Logo" class="' + cLogo + '" onerror="this.style.visibility=\'hidden\'">'
            : '';

        var spacer = KOP.logo ? '<div class="' + cSpacer + '"></div>' : '';

        var sub = (subTeks !== undefined)
            ? subTeks
            : 'Bagian ' + esc(d.bagian) + ' &nbsp;|&nbsp; Kode SPJ ' + esc(d.kode);

        return '<div class="' + (cetak ? 'kop' : 'spjls-kop') + '">' +
            '<div class="' + (cetak ? 'kop-head' : 'spjls-kop-head') + '">' +
                logo +
                '<div class="' + (cetak ? 'kop-teks' : 'spjls-kop-teks') + '">' +
                    '<div class="' + (cetak ? 'instansi' : 'spjls-kop-instansi') + '">' + esc(KOP.instansi) + '<br>' + esc(KOP.daerah) + '</div>' +
                    '<div class="' + (cetak ? 'alamat' : 'spjls-kop-alamat') + '">' + esc(KOP.alamat) + '</div>' +
                '</div>' +
                spacer +
            '</div>' +
            '<div class="' + (cetak ? 'judul' : 'spjls-kop-judul') + '">' + esc(KOP.judul) + '</div>' +
            '<div class="' + (cetak ? 'sub' : 'spjls-kop-sub') + '">' + sub + '</div>' +
            '</div>';
    }

    /* info singkat SPJ di bawah kop (tanpa rincian dokumen) */
    function barisDetail(d) {
        return [
            ['Kode SPJ', d.kode],
            ['Bagian', d.bagian],
            ['Nama Kegiatan', d.kegiatan],
            ['Jenis SPJ', 'LS (Langsung)'],
            ['Status', d.statusLabel],
            ['Tanggal SPM-LS', d.tanggal],
            ['Penerima', d.penerima],
            ['NPWP', d.npwp],
            ['Rekening Tujuan', d.rekening],
            ['Atas Nama', d.atasNama],
            ['Nilai Diajukan', d.nilai],
            ['Nominal Cair', d.nominal]
        ];
    }

    function htmlInfo(d, cetak) {
        return barisDetail(d).map(function (r) {
            return cetak
                ? '<div class="baris"><dt>' + esc(r[0]) + '</dt><dd>' + esc(r[1]) + '</dd></div>'
                : '<div class="spjls-detail-row"><dt>' + esc(r[0]) + '</dt><dd>' + esc(r[1]) + '</dd></div>';
        }).join('');
    }

    /* TABEL RINCIAN BELANJA:
       Kode Rekening | Uraian | Anggaran | Realisasi SPJ Periode Ini |
       Akumulasi SPJ Sebelumnya | Sisa Anggaran
       Dikelompokkan per Kegiatan / Sub Kegiatan. */
    function htmlRincian(rincian, cetak) {
        var judulCls = cetak ? 'rinci-judul' : 'spjls-rinci-judul';
        var judul = '<div class="' + judulCls + '">Rincian Belanja</div>';

        var adaBaris = rincian.some(function (g) { return g.rows && g.rows.length; });

        if (!adaBaris) {
            return judul + '<div class="' + (cetak ? 'kosong' : 'spjls-rinci-kosong') + '">Belum ada rincian belanja pada SPJ ini.</div>';
        }

        var tAng = 0, tPer = 0, tAkm = 0, tSisa = 0;

        var h = '<table class="' + (cetak ? 'rinci' : 'spjls-rinci') + '">' +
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

        return judul + (cetak ? h : '<div class="spjls-rinci-wrap">' + h + '</div>');
    }

    /* cetak satu SPJ (tombol printer di kolom Aksi) - detail lengkap */
    function cetakDetail(d) {
        cetakWindow('Detail SPJ ' + d.kode,
            htmlKop(d, true) +
            '<dl>' + htmlInfo(d, true) + '</dl>' +
            htmlRincian(bacaRincian(d), true));
    }

    /* modal detail (tanpa tombol cetak) */
    var modal     = document.getElementById('spjls-modal');
    var modalBody = document.getElementById('spjls-modal-body');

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

    document.getElementById('spjls-modal-x').addEventListener('click', tutupModal);
    document.getElementById('spjls-modal-tutup').addEventListener('click', tutupModal);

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
       - SPJ yang tersembunyi oleh tab status tidak ikut ditawarkan.
    ===================================================== */

    function semuaBaris() {
        return Array.prototype.slice.call(document.querySelectorAll('tr.spjls-row[data-spj-id]'));
    }

    /* REKAP: satu kop + satu tabel ringkas, dikelompokkan per bagian.
       Kolom: No | Kode SPJ | Kegiatan | Penerima | Tgl SPM-LS | Nilai | Nominal Cair.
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
            '<th style="width:110px">Penerima</th>' +
            '<th style="width:80px">Tgl SPM-LS</th>' +
            '<th style="width:90px">Nilai Diajukan (Rp)</th>' +
            '<th style="width:90px">Nominal Cair (Rp)</th>' +
            '</tr></thead><tbody>';

        grup.forEach(function (g) {
            var subAng = 0, subNom = 0;

            h += '<tr class="grup"><td colspan="7">' + esc(g.nama) + '</td></tr>';

            g.baris.forEach(function (d) {
                var ang = Number(d.nilaiNum) || 0;
                var nom = Number(d.nominalNum) || 0;

                subAng += ang;
                subNom += nom;
                no++;

                h += '<tr>' +
                    '<td class="c">' + no + '</td>' +
                    '<td class="c">' + esc(d.kode) + '</td>' +
                    '<td>' + esc(d.kegiatan) + '</td>' +
                    '<td>' + esc(d.penerima) + '</td>' +
                    '<td class="c">' + esc(d.tanggal) + '</td>' +
                    '<td class="num">' + rp(ang) + '</td>' +
                    '<td class="num">' + rp(nom) + '</td>' +
                    '</tr>';
            });

            totAng += subAng;
            totNom += subNom;

            h += '<tr class="subtotal"><td colspan="5" style="text-align:right">Subtotal ' + esc(g.nama) + '</td>' +
                '<td class="num">' + rp(subAng) + '</td>' +
                '<td class="num">' + rp(subNom) + '</td></tr>';
        });

        if (grup.length > 1) {
            h += '<tr class="total"><td colspan="5" style="text-align:right">TOTAL (' + no + ' SPJ)</td>' +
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

    var pilihModal = document.getElementById('spjls-pilih-modal');
    var pilihJudul = document.getElementById('spjls-pilih-judul');
    var pilihList  = document.getElementById('spjls-pilih-list');
    var pilihInfo  = document.getElementById('spjls-pilih-info');
    var pilihSemua = document.getElementById('spjls-pilih-semua');
    var pilihCetak = document.getElementById('spjls-pilih-cetak');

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
                h += '<label class="spjls-pilih-grup">' +
                    '<input type="checkbox" class="spjls-cek js-pi-grup" data-g="' + gi + '" checked>' +
                    '<span>' + esc(g.nama) + '</span></label>';
            }

            g.item.forEach(function (x) {
                h += '<label class="spjls-pilih-item">' +
                    '<input type="checkbox" class="spjls-cek js-pi" data-i="' + x.i + '" data-g="' + gi + '" checked>' +
                    '<span class="spjls-pilih-kode">' + esc(x.d.kode) + '</span>' +
                    '<span class="spjls-pilih-nama">' + esc(x.d.kegiatan) + '</span>' +
                    '<span class="spjls-pilih-ang">' + esc(x.d.nilai) + '</span>' +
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
            cetakBanyak(dipilih, 'Rekap ' + dipilih.length + ' SPJ', 'Rekapitulasi SPJ LS');
        } else {
            cetakBanyak(dipilih, 'Rekap SPJ Bagian ' + scope.nama, 'Rekapitulasi SPJ LS Bagian ' + scope.nama);
        }
    });

    document.getElementById('spjls-pilih-x').addEventListener('click', tutupPilih);
    document.getElementById('spjls-pilih-batal').addEventListener('click', tutupPilih);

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
       TAB STATUS (berjalan di browser, tanpa reload)
    ===================================================== */

    document.querySelectorAll('.spjls-tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            var f = tab.dataset.f, total = 0, n = 0, grupTampil = {};

            document.querySelectorAll('.spjls-tab').forEach(function (t) {
                t.classList.toggle('is-on', t === tab);
            });

            semuaBaris().forEach(function (tr) {
                var tampil = f === 'semua' || tr.dataset.status === f;
                tr.style.display = tampil ? '' : 'none';

                if (tampil) {
                    grupTampil[tr.dataset.grup] = true;
                    total += Number(tr.dataset.nilaiNum) || 0;
                    n++;
                }
            });

            document.querySelectorAll('tr.spjls-group').forEach(function (g) {
                g.style.display = grupTampil[g.dataset.grup] ? '' : 'none';
            });

            /* subtotal per bagian hanya akurat untuk tampilan "Semua" */
            document.querySelectorAll('tr.spjls-subtotal').forEach(function (s) {
                s.style.display = f === 'semua' ? '' : 'none';
            });

            var nilai = document.getElementById('spjls-total-nilai');
            if (nilai) {
                nilai.textContent = 'Rp ' + rp(total);
                document.getElementById('spjls-total-n').textContent = '(' + n + ' SPJ)';
            }
        });
    });

})();
</script>

@if ($bolehHapus)
    @include('backend.spj.hapus', ['kembali' => 'ls'])
@endif

@endsection