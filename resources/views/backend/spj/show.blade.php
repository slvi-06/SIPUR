@extends('layouts.app')

@section('title', 'Verifikasi SPJ - SIPUR')

@section('content')

<style>
    .spj-detail-wrapper {
        padding: 28px 30px;
    }

    .spj-detail-title {
        font-size: 24px;
        font-weight: 700;
        color: #212529;
        margin-bottom: 4px;
    }

    .spj-detail-subtitle {
        color: #8a8f98;
        font-size: 13px;
    }

    .spj-detail-card {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,.06);
        border: none;
        overflow: hidden;
    }

    .spj-detail-body {
        padding: 24px;
    }

    .spj-alert-success {
        background: #edf9f3;
        color: #19734d;
        border: 1px solid #d4f0e1;
        border-radius: 10px;
    }

    .spj-alert-danger {
        background: #fff0ed;
        color: #b52e16;
        border: 1px solid #f3cfc6;
        border-radius: 10px;
    }

    /* =========================================================
       TIMELINE
    ========================================================= */

    .spj-timeline {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        position: relative;
        margin: 8px 15px 30px;
    }

    .spj-timeline::before {
        content: "";
        position: absolute;
        left: 7%;
        right: 7%;
        top: 15px;
        height: 2px;
        background: #d7d7d7;
    }

    .spj-step {
        position: relative;
        z-index: 2;
        text-align: center;
        width: 25%;
        font-size: 11px;
        font-weight: 600;
        color: #777;
    }

    .spj-step-circle {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        margin: 0 auto 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #777;
        color: #fff;
        font-weight: 700;
    }

    .spj-step.done .spj-step-circle {
        background: #73bd12;
    }

    .spj-step.active .spj-step-circle {
        background: #e5a400;
    }

    .spj-step.revision .spj-step-circle {
        background: #e63b12;
    }

    /* =========================================================
       SECTION
    ========================================================= */

    .spj-section-title {
        font-size: 15px;
        font-weight: 700;
        color: #212529;
        border-bottom: 2px solid #0d9fe8;
        padding-bottom: 8px;
        margin: 26px 0 15px;
    }

    .spj-section-title:first-child {
        margin-top: 0;
    }

    /* =========================================================
       INFORMASI SPJ
    ========================================================= */

    .spj-info-table {
        width: 100%;
        font-size: 13px;
    }

    .spj-info-table td {
        padding: 5px 0;
        vertical-align: top;
    }

    .spj-info-label {
        width: 180px;
        font-weight: 600;
    }

    .spj-info-input {
        width: 240px;
        max-width: 100%;
        display: inline-block;
        height: 32px;
        font-size: 13px;
    }

    /* =========================================================
       JENIS SPJ + PENERIMA (LS)
    ========================================================= */

    .spj-jenis {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
    }

    .spj-jenis.is-gu {
        background: #e6f4fd;
        color: #0b6fa4;
    }

    .spj-jenis.is-ls {
        background: #fff3d6;
        color: #8a5a00;
    }

    .spj-penerima {
        margin-top: 16px;
        padding: 14px 16px;
        border: 1px solid #f5e2ae;
        border-radius: 10px;
        background: #fffcf3;
    }

    .spj-penerima-title {
        font-size: 13px;
        font-weight: 700;
        color: #212529;
    }

    .spj-penerima-hint {
        margin-bottom: 8px;
        font-size: 11.5px;
        color: #8a7429;
    }

    /* =========================================================
       SUMMARY
    ========================================================= */

    .spj-summary-box {
        border: 1px solid #e2e6ea;
        border-radius: 10px;
        padding: 15px;
        height: 100%;
        background: #fafcfd;
    }

    .spj-summary-label {
        font-size: 11px;
        color: #8a8f98;
        margin-bottom: 5px;
    }

    .spj-summary-value {
        font-size: 17px;
        font-weight: 700;
        color: #212529;
    }

    /* =========================================================
       TABLE
    ========================================================= */

    .spj-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }

    .spj-table th {
        background: #f5f7f9;
        font-weight: 700;
        text-align: center;
    }

    .spj-table th,
    .spj-table td {
        border: 1px solid #c9cdd1;
        padding: 8px;
        vertical-align: middle;
    }

    .spj-table .text-right {
        text-align: right;
    }

    .spj-table .text-center {
        text-align: center;
    }

    /* =========================================================
       STATUS DOKUMEN
    ========================================================= */

    .spj-doc-status {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        border-radius: 12px;
        padding: 4px 9px;
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;
    }

    .doc-lengkap {
        background: #eaf8ee;
        color: #188653;
    }

    .doc-belum {
        background: #fff1ee;
        color: #c63d22;
    }

    .doc-opsional {
        background: #f1f3f5;
        color: #777;
    }

    /* Status "Menunggu Diterima": dokumen sudah dikonfirmasi/dikirim
       ulang oleh bendahara, tapi admin belum cek fisiknya. Dipakai
       di KEDUA sisi (admin & pengaju). */
    .doc-menunggu {
        background: #fff9ec;
        color: #8a6d0a;
    }

    .doc-check {
        width: 18px;
        height: 18px;
        cursor: pointer;
        accent-color: #73bd12;
    }

    .doc-check:disabled {
        cursor: wait;
        opacity: .6;
    }

    .doc-verify-cell {
        min-width: 100px;
    }

    /* Catatan per dokumen (BUKAN Catatan Verifikator). Bisa diketik
       langsung oleh admin dan tersimpan otomatis saat blur. */
    .dokumen-catatan-input {
        width: 100%;
        min-width: 140px;
        border: 1px solid transparent;
        border-radius: 6px;
        padding: 5px 7px;
        font-size: 12px;
        color: #333;
        background: transparent;
        outline: none;
        pointer-events: auto !important;
        position: relative;
        z-index: 3;
    }

    .dokumen-catatan-input:hover {
        border-color: #d9dde2;
        background: #fff;
    }

    .dokumen-catatan-input:focus {
        border-color: #0d9fe8;
        background: #fff;
        box-shadow: 0 0 0 3px rgba(13,159,232,.09);
    }

    .dokumen-catatan-input.saving {
        opacity: .6;
    }

    .doc-row-verified {
        background: #f5fbf7;
    }

    /* doc-row-revisi: khusus pengaju (dokumen yang masih perlu diperbaiki).
       doc-row-menunggu: KEDUA sisi (baru dikonfirmasi pengaju, belum dicek admin). */
    .doc-row-revisi {
        background: #fff5f3;
    }

    .doc-row-menunggu {
        background: #fffbef;
    }

    /* =========================================================
       KEGIATAN
    ========================================================= */

    .kegiatan-group {
        border: 1px solid #e3e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        margin-bottom: 14px;
        background: #fbfcff;
    }

    .kegiatan-group:last-child {
        margin-bottom: 0;
    }

    .kegiatan-group-title {
        font-size: 13px;
        font-weight: 700;
        color: #212529;
        margin-bottom: 3px;
    }

    .kegiatan-group-kode {
        font-size: 11.5px;
        color: #8a94a6;
        margin-bottom: 10px;
    }

    /* =========================================================
       SEARCH DOKUMEN
    ========================================================= */

    .doc-search-wrap {
        position: relative;
        width: 320px;
        max-width: 100%;
        margin-bottom: 12px;
    }

    .doc-search-wrap input {
        width: 100%;
        height: 40px;
        border: 1px solid #d9dde2;
        border-radius: 9px;
        padding: 0 40px 0 13px;
        font-size: 12px;
        color: #333;
        outline: none;
        transition: .2s ease;
    }

    .doc-search-wrap input:focus {
        border-color: #0d9fe8;
        box-shadow: 0 0 0 3px rgba(13,159,232,.09);
    }

    .doc-search-icon {
        position: absolute;
        right: 13px;
        top: 50%;
        transform: translateY(-50%);
        color: #8d959e;
        pointer-events: none;
        font-size: 12px;
    }

    .doc-search-empty {
        text-align: center;
        padding: 25px 15px;
        color: #999;
        font-size: 12px;
    }

    .doc-catatan-hint {
        display: block;
        font-size: 10.5px;
        color: #8a8f98;
        margin-top: 3px;
        font-weight: 400;
    }

    /* =========================================================
       NOTE
    ========================================================= */

    .spj-note {
        background: #f7f7f7;
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 12px;
        min-height: 80px;
        font-size: 13px;
    }

    /* =========================================================
       CATATAN VERIFIKATOR (EDITABLE - PER URAIAN BELANJA)
    ========================================================= */

    .catatan-verifikator-group {
        border-top: 1px dashed #e3e8f0;
        padding-top: 12px;
        margin-top: 12px;
    }

    .catatan-verifikator-group-head {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 8px;
    }

    .catatan-verifikator-group-title {
        font-size: 12px;
        font-weight: 700;
        color: #59636e;
        text-transform: uppercase;
        letter-spacing: .02em;
    }

    .catatan-verifikator-group-kode {
        font-size: 11.5px;
        color: #8a94a6;
    }

    .catatan-verifikator-textarea {
        display: block;
        width: 100%;
        min-height: 70px;
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 12px;
        font-size: 13px;
        font-family: inherit;
        color: #333;
        background: #f7f7f7;
        resize: vertical;
        outline: none;
        pointer-events: auto !important;
    }

    .catatan-verifikator-textarea:focus {
        border-color: #0d9fe8;
        background: #fff;
        box-shadow: 0 0 0 3px rgba(13,159,232,.09);
    }

    .catatan-verifikator-textarea.saving {
        opacity: .6;
    }

    /* =========================================================
       ACTION
    ========================================================= */

    .spj-action-row {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 25px;
    }

    .btn-spj-revisi {
        background: #e63b12;
        color: #fff;
        border: none;
        border-radius: 8px;
        padding: 10px 18px;
        font-size: 13px;
        font-weight: 600;
    }

    .btn-spj-setujui {
        background: #73bd12;
        color: #fff;
        border: none;
        border-radius: 8px;
        padding: 10px 18px;
        font-size: 13px;
        font-weight: 600;
    }

    .btn-spj-revisi:hover,
    .btn-spj-setujui:hover {
        color: #fff;
        opacity: .9;
    }

    .btn-spj-setujui:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    /* Tombol "Revisi" di SPJ yang sudah disetujui: membuka kembali SPJ
       (status turun ke Revisi) tanpa langsung dikirim ke pengaju. */
    .btn-spj-buka-revisi {
        background: #e5a400;
        color: #fff;
        border: none;
        border-radius: 8px;
        padding: 10px 18px;
        font-size: 13px;
        font-weight: 600;
    }

    .btn-spj-buka-revisi:hover {
        color: #fff;
        opacity: .9;
    }

    .btn-spj-buka-revisi:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    .spj-spj-actions form,
    .spj-action-row form {
        margin: 0;
    }

    /* =========================================================
       RIWAYAT
    ========================================================= */

    .spj-history-item {
        border-left: 3px solid #0d9fe8;
        padding: 8px 0 8px 14px;
        margin-bottom: 10px;
    }

    .spj-history-status {
        font-weight: 700;
        font-size: 12px;
    }

    .spj-history-meta {
        color: #8a8f98;
        font-size: 11px;
    }

    /* =========================================================
       INFO VERIFIKASI
    ========================================================= */

    .spj-verification-info {
        background: #f7fbfe;
        border: 1px solid #dceff8;
        border-radius: 8px;
        padding: 10px 12px;
        font-size: 12px;
        color: #59636e;
        margin-bottom: 12px;
    }

    .spj-verification-info i {
        color: #0d9fe8;
    }

    /* =========================================================
       KELENGKAPAN DOKUMEN PER URAIAN BELANJA
    ========================================================= */

    .uraian-dokumen-group {
        border: 1px solid #e3e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        margin-bottom: 14px;
        background: #fbfcff;
    }

    .uraian-dokumen-group:last-child {
        margin-bottom: 0;
    }

    .uraian-dokumen-group-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 10px;
    }

    .uraian-dokumen-group-title {
        font-size: 13px;
        font-weight: 700;
        color: #212529;
    }

    .uraian-dokumen-group-kode {
        font-size: 11.5px;
        color: #8a94a6;
        margin-left: 8px;
    }

    /* =========================================================
       TAMBAH DOKUMEN (PENGAJU, SAAT REVISI)
    ========================================================= */

    .tambah-dokumen-box {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        margin-top: 12px;
        padding: 10px 12px;
        border: 1px dashed #b9dff4;
        border-radius: 10px;
        background: #f7fbfe;
    }

    .tambah-dokumen-label {
        font-size: 12px;
        font-weight: 700;
        color: #59636e;
        white-space: nowrap;
    }

    .tambah-dokumen-select {
        flex: 1 1 220px;
        min-width: 200px;
        height: 34px;
        font-size: 12px;
    }

    .tambah-dokumen-jumlah {
        width: 80px;
        height: 34px;
        font-size: 12px;
    }

    .tambah-dokumen-catatan {
        flex: 1 1 180px;
        min-width: 160px;
        height: 34px;
        font-size: 12px;
    }

    .btn-tambah-dokumen {
        background: #0d9fe8;
        color: #fff;
        border: none;
        border-radius: 8px;
        padding: 7px 14px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .btn-tambah-dokumen:hover {
        color: #fff;
        opacity: .9;
    }

    .btn-tambah-dokumen:disabled {
        opacity: .6;
        cursor: wait;
    }

    /* =========================================================
       INPUT URAIAN BELANJA (EDITABLE - ADMIN)

       pointer-events: auto !important + position/z-index supaya
       input pasti bisa diklik & diketik di dalam tabel.
    ========================================================= */

    .uraian-edit-input {
        font-size: 13px;
        font-weight: 700;
        color: #212529;
        border: 1px solid transparent;
        border-radius: 6px;
        padding: 3px 6px;
        background: transparent;
        min-width: 260px;
        max-width: 100%;
        pointer-events: auto !important;
        position: relative;
        z-index: 3;
    }

    .uraian-edit-input:hover {
        border-color: #d9dde2;
        background: #fff;
    }

    .uraian-edit-input:focus {
        border-color: #0d9fe8;
        background: #fff;
        outline: none;
        box-shadow: 0 0 0 3px rgba(13,159,232,.09);
    }

    .uraian-edit-input.saving {
        opacity: .6;
    }

    td .uraian-edit-input {
        min-width: 200px;
        width: 100%;
        font-size: 12px;
    }

    /* =========================================================
       INPUT ANGGARAN / REALISASI / SISA ANGGARAN (EDITABLE - ADMIN)

       Sisa Anggaran dihitung OTOMATIS di JS
       (Anggaran - Realisasi Sebelumnya - Realisasi Periode Ini).
    ========================================================= */

    .rab-edit-input {
        width: 100%;
        min-width: 110px;
        border: 1px solid #d9dde2;
        border-radius: 6px;
        padding: 5px 8px;
        font-size: 12px;
        text-align: right;
        color: #333;
        background: #fff;
        outline: none;
        pointer-events: auto !important;
        position: relative;
        z-index: 3;
    }

    .rab-edit-input:focus {
        border-color: #0d9fe8;
        box-shadow: 0 0 0 3px rgba(13,159,232,.09);
    }

    .rab-edit-input.saving {
        opacity: .6;
    }

    .rab-edit-input.sisa-anggaran {
        font-weight: 700;
    }

    .rab-edit-input.sisa-anggaran[readonly] {
        background: #f8fafc;
        color: #475569;
        cursor: not-allowed;
    }

    /* =========================================================
       INFO SPJ
    ========================================================= */

    .spj-spj-wrapper {
        margin-top: 22px;
        margin-bottom: 24px;
    }

    .spj-spj-info {
        background: #fff9ec;
        border: 1px solid #f5e2ae;
        border-radius: 10px;
        padding: 14px 16px;
        font-size: 13px;
        color: #6b5410;
    }

    .spj-spj-info-title {
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 4px;
    }

    .spj-spj-info-title i {
        color: #e5a400;
        font-size: 16px;
    }

    .spj-spj-info-meta {
        font-size: 12px;
        color: #8a7429;
    }

    /* Petunjuk untuk admin lain (BARU): kalau SPJ sudah disetujui admin
       tapi admin berikutnya menemukan kekurangan, SPJ masih bisa
       dikembalikan ke pengaju. */
    .spj-spj-hint {
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px dashed #ecd89a;
        font-size: 12px;
        line-height: 1.55;
        color: #6b5410;
    }

    .spj-spj-hint i {
        color: #e5a400;
    }

    .spj-spj-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 12px;
    }

    /* Penanda di Bagian D (BARU) saat SPJ sudah disetujui. */
    .spj-verification-info.is-approved {
        background: #fff9ec;
        border-color: #f5e2ae;
        color: #6b5410;
    }

    .spj-verification-info.is-approved i {
        color: #e5a400;
    }

    /* =========================================================
       MOBILE
    ========================================================= */

    @media (max-width: 768px) {

        .spj-detail-wrapper {
            padding: 20px 15px;
        }

        .spj-detail-body {
            padding: 16px;
        }

        .spj-timeline {
            margin-left: 0;
            margin-right: 0;
        }

        .spj-step {
            font-size: 9px;
        }

        .spj-info-label {
            width: 130px;
        }

        .spj-info-input {
            width: 100%;
        }

        .spj-action-row,
        .spj-spj-actions {
            flex-direction: column;
        }

        .btn-spj-revisi,
        .btn-spj-setujui,
        .btn-spj-buka-revisi {
            width: 100%;
        }

        .doc-search-wrap {
            width: 100%;
        }

        .uraian-edit-input {
            min-width: 100%;
        }

        .rab-edit-input {
            min-width: 90px;
        }

        .tambah-dokumen-box {
            flex-direction: column;
            align-items: stretch;
        }

        .tambah-dokumen-jumlah {
            width: 100%;
        }

        .btn-tambah-dokumen {
            width: 100%;
        }
    }
</style>


<div class="container-fluid spj-detail-wrapper">

    {{-- =====================================================
         HEADER
    ====================================================== --}}

    <div class="mb-4">

        <h4 class="spj-detail-title">
            Verifikasi SPJ
        </h4>

        <p class="spj-detail-subtitle">
            Pemeriksaan dan verifikasi Surat Pertanggungjawaban
        </p>

    </div>


    {{-- FLASH SUCCESS --}}

    @if(session('success'))

        <div class="alert spj-alert-success">

            <i class="bi bi-check-circle-fill me-2"></i>

            {{ session('success') }}

        </div>

    @endif


    {{-- FLASH ERROR --}}

    @if(session('error'))

        <div class="alert spj-alert-danger">

            <i class="bi bi-exclamation-circle-fill me-2"></i>

            {{ session('error') }}

        </div>

    @endif


    <div class="spj-detail-card">

        <div class="spj-detail-body">


            {{-- =====================================================
                 DATA BANTUAN
            ====================================================== --}}

            @php

                // Data dokumen sudah disiapkan oleh SpjController::show().
                $dokumenByType =
                    $dokumenByType ?? collect();

                $checklistItemsByType =
                    $checklistItemsByType ?? collect();

                $dokumenLainnyaItem =
                    $dokumenLainnyaItem ?? null;

                /*
                 * TOTAL PENGAJUAN SPJ
                 */
                $paguDiajukan =
                    $totalDiajukan ?? 0;

                /*
                 * Hanya dokumen yang benar-benar dicentang pengaju
                 * (ada = true) yang ditampilkan pada tabel verifikasi.
                 */
                $documentTypesTercentang =
                    $documentTypes
                        ->filter(function ($type) use ($checklistItemsByType) {
                            $item = $checklistItemsByType->get($type->id);

                            return $item && (bool) $item->ada;
                        })
                        ->values();

                $kegiatanGroups =
                    $spj->spjSubKegiatans
                        ->groupBy(function ($psk) {

                            return optional(
                                optional(
                                    $psk->subKegiatan
                                )->kegiatan
                            )->id ?? 0;

                        });

                /*
                 * ID SPJ BISA DIISI MANUAL OLEH ADMIN
                 * (hanya saat status menunggu / revisi).
                 */
                $kodeSpjBisaDiedit =
                    in_array(
                        $spj->status,
                        ['menunggu', 'revisi']
                    )
                    &&
                    auth()->user()->isAdminOrAbove();

                /*
                 * URAIAN BELANJA, NOMINAL RAB, CATATAN DOKUMEN, dan
                 * CATATAN VERIFIKATOR hanya bisa diketik oleh admin ke atas.
                 *
                 * Catatan: ini TIDAK dibatasi oleh status SPJ. Jadi saat
                 * SPJ sudah "disetujui" oleh admin lain, admin berikutnya
                 * tetap bisa membuka/menghapus centang verifikasi dan
                 * menulis catatan, lalu mengembalikan SPJ ke pengaju.
                 */
                $bisaEditUraianCatatan =
                    auth()->user()->isAdminOrAbove();

                /*
                 * SPJ SUDAH DISETUJUI (menunggu SPMGU) + yang melihat admin.
                 * Dipakai untuk menampilkan petunjuk "masih bisa
                 * dikembalikan ke pengaju" dan tombolnya.
                 */
                $spjDisetujuiDilihatAdmin =
                    $spj->status === 'disetujui'
                    &&
                    auth()->user()->isAdminOrAbove();

                /*
                 * KONFIRMASI PERBAIKAN DOKUMEN OLEH BENDAHARA
                 *
                 * $isPengajuSpj: user login adalah pemilik/pengaju SPJ ini.
                 * $spjBisaDirevisiPengaju: status revisi DAN yang melihat
                 * adalah pengajunya. Menentukan tampilnya checkbox
                 * konfirmasi, tombol "Kirim Semua Perbaikan", dan kotak
                 * "Tambah Dokumen".
                 */
                $isPengajuSpj =
                    (int) $spj->user_id === (int) auth()->id();

                $spjBisaDirevisiPengaju =
                    $spj->status === 'revisi'
                    &&
                    $isPengajuSpj;

            @endphp


            {{-- =====================================================
                 TIMELINE
            ====================================================== --}}

            @php

                $status =
                    strtolower(
                        (string) $spj->status
                    );

                $statusOrder = [
                    'menunggu',
                    'revisi',
                    'disetujui',
                    'spmgu'
                ];

                /*
                 * FIX TIMELINE STATUS "CAIR": status "cair" dipetakan
                 * ke step "spmgu" HANYA untuk posisi stepper.
                 * $spj->status asli tidak diubah.
                 */
                $statusUntukTimeline =
                    $status === 'cair' ? 'spmgu' : $status;

                $currentIndex =
                    array_search(
                        $statusUntukTimeline,
                        $statusOrder
                    );

                $currentIndex =
                    $currentIndex === false
                        ? 0
                        : $currentIndex;

                $statusLabels = [
                    'menunggu'  => 'Menunggu',
                    'revisi'    => 'Revisi',
                    'disetujui' => 'SPJ Disetujui',
                    'spmgu'      => $spj->labelTahap(),
                ];

            @endphp


            <div class="spj-timeline">

                @foreach($statusOrder as $index => $item)

                    <div class="spj-step
                        {{ $index < $currentIndex ? 'done' : '' }}
                        {{ $index === $currentIndex
                            ? ($item === 'revisi'
                                ? 'revision'
                                : 'active')
                            : '' }}
                    ">

                        <div class="spj-step-circle">

                            @if($index < $currentIndex)

                                <i class="bi bi-check"></i>

                            @else

                                {{ $index + 1 }}

                            @endif

                        </div>

                        {{ $statusLabels[$item] ?? ucfirst($item) }}

                    </div>

                @endforeach

            </div>


            {{-- =====================================================
                 A. INFORMASI SPJ
            ====================================================== --}}

            <div class="spj-section-title">
                A. Informasi SPJ
            </div>


            <table class="spj-info-table">

                <tr>

                    <td class="spj-info-label">
                        ID SPJ
                    </td>

                    <td>

                        @if($kodeSpjBisaDiedit)

                            :
                            <input
                                type="text"
                                id="inputKodeSpj"
                                class="form-control form-control-sm spj-info-input"
                                value="{{ old('kode_spj', $spj->kode_spj) }}"
                                placeholder="Isi ID SPJ"
                                maxlength="255"
                                autocomplete="off"
                            >

                            <span class="doc-catatan-hint">

                                Isian ini akan otomatis tersimpan
                                saat Anda klik "Revisi" atau
                                "Setujui SPJ".

                            </span>

                        @else

                            : {{ $spj->kode_spj ?? '-' }}

                        @endif

                    </td>

                </tr>


                <tr>

                    <td class="spj-info-label">
                        Jenis SPJ
                    </td>

                    <td>
                        :
                        <span class="spj-jenis {{ $spj->isLs() ? 'is-ls' : 'is-gu' }}">
                            {{ $spj->labelJenis() }}
                        </span>
                    </td>

                </tr>


                <tr>

                    <td class="spj-info-label">
                        Tanggal Pengajuan
                    </td>

                    <td>
                        :
                        {{ optional($spj->tanggal_pengajuan)->format('d-m-Y') ?? '-' }}
                    </td>

                </tr>


                <tr>

                    <td class="spj-info-label">
                        Pengaju
                    </td>

                    <td>
                        :
                        {{ optional($spj->user)->name ?? '-' }}
                    </td>

                </tr>


                <tr>

                    <td class="spj-info-label">
                        Bagian
                    </td>

                    <td>
                        :
                        {{ $spj->bagian ?? '-' }}
                    </td>

                </tr>

            </table>


            {{-- PENERIMA PEMBAYARAN (khusus SPJ LS) --}}

            @if($spj->isLs())

                <div class="spj-penerima">

                    <div class="spj-penerima-title">
                        <i class="bi bi-bank me-1"></i>
                        Penerima Pembayaran
                    </div>

                    <div class="spj-penerima-hint">
                        Dana ditransfer langsung ke rekening di bawah ini.
                        Cocokkan dengan dokumen sebelum menyetujui SPJ.
                    </div>

                    <table class="spj-info-table">
                        @foreach([
                            'Nama Penerima'      => $spj->penerima_nama,
                            'NPWP'               => $spj->penerima_npwp,
                            'Bank'               => $spj->penerima_bank,
                            'No. Rekening'       => $spj->penerima_rekening,
                            'Atas Nama Rekening' => $spj->penerima_atas_nama,
                        ] as $labelPenerima => $nilaiPenerima)
                            <tr>
                                <td class="spj-info-label">{{ $labelPenerima }}</td>
                                <td>: {{ $nilaiPenerima ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </table>

                </div>

            @endif


            {{-- =====================================================
                 INFO + BUTTON SPJ

                 Saat SPJ sudah disetujui (menunggu SPMGU), admin mana
                 pun tetap bisa:
                   - mengembalikan SPJ ke pengaju (status Revisi) kalau
                     ternyata ada dokumen/uraian yang kurang, atau
                   - melanjutkan ke SPMGU kalau sudah beres.
            ====================================================== --}}

            @if($spjDisetujuiDilihatAdmin)

                @php

                    $riwayatDisetujui =
                        $spj->riwayats
                            ->where(
                                'status_sesudah',
                                'disetujui'
                            )
                            ->sortByDesc(
                                'created_at'
                            )
                            ->first();

                @endphp


                <div class="spj-spj-wrapper">

                    <div class="spj-spj-info">

                        <div class="spj-spj-info-title">

                            <i class="bi bi-hourglass-split"></i>

                            SPJ ini sudah disetujui dan sedang
                            menunggu {{ $spj->labelTahap() }}.

                        </div>


                        <div class="spj-spj-info-meta">

                            Disetujui oleh

                            {{
                                optional(
                                    optional(
                                        $riwayatDisetujui
                                    )->user
                                )->name
                                ?? '-'
                            }}

                            pada

                            {{
                                optional(
                                    $riwayatDisetujui
                                )->created_at
                                    ? optional(
                                        $riwayatDisetujui
                                    )->created_at->format(
                                        'd-m-Y'
                                    )
                                    : '-'
                            }}

                        </div>


                        <div class="spj-spj-hint">

                            <i class="bi bi-info-circle me-1"></i>

                            Ternyata ada dokumen atau uraian yang kurang?
                            Hapus centang verifikasi dokumen yang
                            bermasalah dan/atau tulis Catatan Verifikator
                            di Bagian D, lalu klik <strong>Revisi</strong>.
                            Status SPJ otomatis kembali ke Revisi dan
                            pengaju diminta memperbaikinya.

                        </div>

                    </div>


                    <div class="spj-spj-actions">

                        {{-- REVISI (SPJ yang sudah disetujui dikembalikan otomatis ke status Revisi + pengaju diberi notifikasi) --}}

                        <form
                            action="{{ route('admin.spj.bukaRevisi', $spj->id) }}"
                            method="POST"
                            onsubmit="return confirm('Kembalikan SPJ ini ke status Revisi? Pengaju akan diminta memperbaikinya.');"
                        >

                            @csrf
                            @method('PATCH')

                            <button
                                type="submit"
                                class="btn-spj-buka-revisi"
                            >

                                <i class="bi bi-pencil-square me-1"></i>

                                Revisi

                            </button>

                        </form>


                        {{-- SPJ SPMGU --}}

                        <button
                            type="button"
                            class="btn-spj-setujui"
                            data-bs-toggle="modal"
                            data-bs-target="#modalCairkan"
                        >

                            <i class="bi bi-cash-coin me-1"></i>

                            {{ $spj->isLs() ? 'Transfer Langsung (SPM-LS)' : 'SPJ SPMGU' }}

                        </button>

                    </div>

                </div>

            @endif


            {{-- =====================================================
                 B. INFORMASI ANGGARAN
            ====================================================== --}}

            <div class="spj-section-title">
                B. Informasi Anggaran
            </div>


            <div class="row g-3">

                {{-- TOTAL PAGU DIAJUKAN --}}

                <div class="col-md-6">

                    <div class="spj-summary-box">

                        <div class="spj-summary-label">
                            Total Pagu Diajukan
                        </div>

                        <div class="spj-summary-value">

                            Rp
                            {{ number_format(
                                (float) $paguDiajukan,
                                0,
                                ',',
                                '.'
                            ) }}

                        </div>

                    </div>

                </div>


                {{-- SISA ANGGARAN --}}

                <div class="col-md-6">

                    <div class="spj-summary-box">

                        <div class="spj-summary-label">
                            Sisa Anggaran
                        </div>

                        <div class="spj-summary-value">

                            Rp
                            {{ number_format(
                                (float) ($sisaAnggaran ?? 0),
                                0,
                                ',',
                                '.'
                            ) }}

                        </div>

                    </div>

                </div>

            </div>


            {{-- =====================================================
                 C. KEGIATAN & SUB KEGIATAN
            ====================================================== --}}

            <div class="spj-section-title">
                C. Kegiatan &amp; Sub Kegiatan yang Diajukan
            </div>


            @forelse($kegiatanGroups as $rows)

                @php

                    $kegiatanContoh =
                        optional(
                            $rows->first()->subKegiatan
                        )->kegiatan;

                @endphp


                <div class="kegiatan-group">

                    <div class="kegiatan-group-title">

                        {{
                            optional(
                                $kegiatanContoh
                            )->nama_kegiatan
                            ?? '-'
                        }}

                    </div>


                    <div class="kegiatan-group-kode">

                        Kode Rekening:

                        {{
                            optional(
                                $kegiatanContoh
                            )->kode_rekening
                            ?? '-'
                        }}

                    </div>


                    <div class="table-responsive">

                        <table class="spj-table">

                            <thead>

                                <tr>

                                    <th width="45">
                                        No
                                    </th>

                                    <th>
                                        Kode Sub Kegiatan
                                    </th>

                                    <th>
                                        Nama Sub Kegiatan
                                    </th>

                                    <th width="170">
                                        Pagu Diajukan
                                    </th>

                                </tr>

                            </thead>


                            <tbody>

                                @foreach($rows as $psk)

                                    @php

                                        $subKegiatanRow =
                                            $psk->subKegiatan;

                                    @endphp


                                    <tr>

                                        <td class="text-center">

                                            {{ $loop->iteration }}

                                        </td>


                                        <td>

                                            {{
                                                optional(
                                                    $subKegiatanRow
                                                )->kode_sub_kegiatan
                                                ??
                                                optional(
                                                    $subKegiatanRow
                                                )->kode
                                                ??
                                                '-'
                                            }}

                                        </td>


                                        <td>

                                            {{
                                                optional(
                                                    $subKegiatanRow
                                                )->nama_sub_kegiatan
                                                ??
                                                optional(
                                                    $subKegiatanRow
                                                )->nama
                                                ??
                                                '-'
                                            }}

                                        </td>


                                        <td class="text-right">

                                            Rp

                                            {{
                                                number_format(
                                                    (float)
                                                    (
                                                        $psk->anggaran_diajukan
                                                        ?? 0
                                                    ),
                                                    0,
                                                    ',',
                                                    '.'
                                                )
                                            }}

                                        </td>

                                    </tr>

                                    {{-- RINCIAN URAIAN BELANJA DARI PENGAJUAN --}}
                                    @php
                                        $rabsUntukSub =
                                            $rabsBySubKegiatan->get(
                                                optional($subKegiatanRow)->id
                                            ) ?? collect();

                                        $rabDetailsUntukSub =
                                            $rabsUntukSub->flatMap(function ($rab) {
                                                return $rab->details ?? collect();
                                            });
                                    @endphp

                                    @if($rabDetailsUntukSub->isNotEmpty())
                                        <tr>
                                            <td colspan="4" style="padding:0 0 12px 0; border-top:0;">
                                                <div class="table-responsive" style="margin:0 12px;">
                                                    <table class="spj-table" style="margin-bottom:0;">
                                                        <thead>
                                                            <tr>
                                                                <th>Kode Rekening</th>
                                                                <th>Uraian</th>
                                                                <th class="text-end">Anggaran</th>
                                                                <th class="text-end">Realisasi SPJ Sebelumnya</th>
                                                                <th class="text-end">Realisasi SPJ Periode Ini</th>
                                                                <th class="text-end">Sisa Anggaran</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($rabDetailsUntukSub as $detail)
                                                                <tr>
                                                                    <td>{{ $detail->kode_rekening ?? '-' }}</td>

                                                                    {{-- URAIAN --}}
                                                                    <td>
                                                                        @if($bisaEditUraianCatatan)

                                                                            <input
                                                                                type="text"
                                                                                class="uraian-edit-input"
                                                                                data-rab-detail-id="{{ $detail->id }}"
                                                                                value="{{ $detail->uraian ?? '' }}"
                                                                                placeholder="Tulis uraian belanja..."
                                                                            >

                                                                        @else

                                                                            {{ $detail->uraian ?? '-' }}

                                                                        @endif
                                                                    </td>

                                                                    {{-- ANGGARAN --}}
                                                                    <td class="text-end">
                                                                        @if($bisaEditUraianCatatan)

                                                                            <input
                                                                                type="text"
                                                                                inputmode="numeric"
                                                                                class="rab-edit-input"
                                                                                data-rab-detail-id="{{ $detail->id }}"
                                                                                data-field="anggaran"
                                                                                value="{{ (int) ($detail->anggaran ?? $detail->jumlah ?? 0) }}"
                                                                            >

                                                                        @else

                                                                            Rp {{ number_format((float) ($detail->anggaran ?? $detail->jumlah ?? 0), 0, ',', '.') }}

                                                                        @endif
                                                                    </td>

                                                                    {{-- REALISASI SPJ SEBELUMNYA --}}
                                                                    <td class="text-end">
                                                                        @if($bisaEditUraianCatatan)

                                                                            <input
                                                                                type="text"
                                                                                inputmode="numeric"
                                                                                class="rab-edit-input"
                                                                                data-rab-detail-id="{{ $detail->id }}"
                                                                                data-field="akumulasi_spj_sebelumnya"
                                                                                value="{{ (int) ($detail->akumulasi_spj_sebelumnya ?? 0) }}"
                                                                            >

                                                                        @else

                                                                            Rp {{ number_format((float) ($detail->akumulasi_spj_sebelumnya ?? 0), 0, ',', '.') }}

                                                                        @endif
                                                                    </td>

                                                                    {{-- REALISASI SPJ PERIODE INI --}}
                                                                    <td class="text-end">
                                                                        @if($bisaEditUraianCatatan)

                                                                            <input
                                                                                type="text"
                                                                                inputmode="numeric"
                                                                                class="rab-edit-input"
                                                                                data-rab-detail-id="{{ $detail->id }}"
                                                                                data-field="jumlah_spj_periode_ini"
                                                                                value="{{ (int) ($detail->jumlah_spj_periode_ini ?? 0) }}"
                                                                            >

                                                                        @else

                                                                            Rp {{ number_format((float) ($detail->jumlah_spj_periode_ini ?? 0), 0, ',', '.') }}

                                                                        @endif
                                                                    </td>

                                                                    {{-- SISA ANGGARAN (OTOMATIS, TIDAK BISA DIKETIK) --}}
                                                                    <td class="text-end">
                                                                        @if($bisaEditUraianCatatan)

                                                                            <input
                                                                                type="text"
                                                                                inputmode="numeric"
                                                                                class="rab-edit-input sisa-anggaran"
                                                                                data-rab-detail-id="{{ $detail->id }}"
                                                                                data-field="sisa_anggaran"
                                                                                value="{{ (int) ($detail->sisa_anggaran ?? 0) }}"
                                                                                readonly
                                                                                tabindex="-1"
                                                                            >

                                                                        @else

                                                                            Rp {{ number_format((float) ($detail->sisa_anggaran ?? 0), 0, ',', '.') }}

                                                                        @endif
                                                                    </td>

                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </td>
                                        </tr>
                                    @endif

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                </div>

            @empty

                <div class="spj-note">

                    Belum ada Kegiatan/Sub Kegiatan pada SPJ ini.

                </div>

            @endforelse


            {{-- =====================================================
                 D. KELENGKAPAN DOKUMEN & CATATAN VERIFIKATOR

                 Satu loop uraian belanja untuk tabel dokumen,
                 kotak "Tambah Dokumen" (pengaju saat revisi), dan
                 "Catatan Verifikator" (disimpan ke
                 rab_details.correction_note).

                 Status dokumen 3-warna (untuk admin & pengaju):
                   - Belum Diverifikasi (merah)
                   - Menunggu Diterima / Baru Dikonfirmasi (kuning)
                   - Terverifikasi (hijau)
            ====================================================== --}}

            <div class="spj-section-title">
                D. Kelengkapan Dokumen &amp; Catatan Verifikator
            </div>


            {{-- PETUNJUK SAAT SPJ SUDAH DISETUJUI (hanya admin) --}}

            @if($spjDisetujuiDilihatAdmin)

                <div class="spj-verification-info is-approved">

                    <i class="bi bi-exclamation-triangle me-1"></i>

                    SPJ ini sudah berstatus <strong>Disetujui</strong>.
                    Kalau pemeriksaan Anda menemukan dokumen yang
                    kurang, hapus centang verifikasinya dan/atau isi
                    Catatan Verifikator, lalu klik tombol
                    <strong>Revisi</strong> di bagian atas atau bawah
                    halaman ini. Status SPJ otomatis kembali ke Revisi.

                </div>

            @endif


            {{-- SEARCH --}}

            <div class="doc-search-wrap">

                <input
                    type="text"
                    id="searchDokumen"
                    placeholder="Cari uraian belanja atau nama dokumen..."
                    autocomplete="off"
                >

                <span class="doc-search-icon">

                    <i class="bi bi-search"></i>

                </span>

            </div>


            <div id="dokumenUraianGroups">

                @php
                    $adaBarisUraianDokumen = false;
                @endphp

                @foreach($kegiatanGroups as $rowsDok)

                    @foreach($rowsDok as $pskDok)

                        @php
                            $subKegiatanRowDok = $pskDok->subKegiatan;

                            $rabsUntukSubDok =
                                $rabsBySubKegiatan->get(
                                    optional($subKegiatanRowDok)->id
                                ) ?? collect();

                            $rabDetailsUntukSubDok =
                                $rabsUntukSubDok->flatMap(function ($rab) {
                                    return $rab->details ?? collect();
                                });
                        @endphp

                        @foreach($rabDetailsUntukSubDok as $detailDok)

                            @php
                                $adaBarisUraianDokumen = true;

                                $dokumenItemsRow =
                                    $detailDok->dokumenItems ?? collect();

                                /*
                                 * Hanya dokumen yang benar-benar dicentang
                                 * (ada = true) oleh pengaju yang ditampilkan.
                                 */
                                $dokumenItemsAdaRow =
                                    $dokumenItemsRow
                                        ->where('ada', true)
                                        ->values();

                                $lengkapCountRow =
                                    $dokumenItemsAdaRow->count();

                                $totalCountRow =
                                    $dokumenItemsRow->count();

                                /*
                                 * Jenis dokumen master yang BELUM "Ada" pada
                                 * uraian ini (untuk kotak "Tambah Dokumen").
                                 */
                                $idDokumenSudahAdaRow =
                                    $dokumenItemsAdaRow
                                        ->pluck('master_dokumen_id')
                                        ->all();

                                $opsiTambahDokumenRow =
                                    $documentTypes
                                        ->reject(function ($type) use ($idDokumenSudahAdaRow) {
                                            return in_array($type->id, $idDokumenSudahAdaRow);
                                        })
                                        ->values();
                            @endphp

                            <div
                                class="uraian-dokumen-group"
                                data-uraian="{{ strtolower($detailDok->uraian ?? '') }}"
                            >

                                <div class="uraian-dokumen-group-head">

                                    <div>

                                        @if($bisaEditUraianCatatan)

                                            <input
                                                type="text"
                                                class="uraian-edit-input"
                                                data-rab-detail-id="{{ $detailDok->id }}"
                                                value="{{ $detailDok->uraian ?? '' }}"
                                                placeholder="Tulis uraian belanja..."
                                            >

                                        @else

                                            <span class="uraian-dokumen-group-title">
                                                {{ $detailDok->uraian ?? '-' }}
                                            </span>

                                        @endif

                                        @if($detailDok->kode_rekening)

                                            <span class="uraian-dokumen-group-kode">
                                                {{ $detailDok->kode_rekening }}
                                            </span>

                                        @endif

                                    </div>

                                    <span class="spj-doc-status
                                        {{
                                            $totalCountRow > 0 && $lengkapCountRow === $totalCountRow
                                                ? 'doc-lengkap'
                                                : ($lengkapCountRow > 0 ? 'doc-opsional' : 'doc-belum')
                                        }}"
                                    >
                                        {{ $lengkapCountRow }}/{{ $totalCountRow }} Lengkap
                                    </span>

                                </div>

                                @if($dokumenItemsAdaRow->isNotEmpty())

                                    <div class="table-responsive">

                                        <table class="spj-table mb-0">

                                            <thead>
                                                <tr>
                                                    <th width="45">No</th>
                                                    <th>Dokumen</th>
                                                    <th width="150">Status</th>
                                                    <th>Catatan</th>
                                                    <th width="170" class="text-center">Verifikasi Admin</th>
                                                </tr>
                                            </thead>

                                            <tbody>

                                                @foreach($dokumenItemsAdaRow as $di)

                                                    @php
                                                        /*
                                                         * Status 3-warna, dihitung untuk SEMUA role.
                                                         */
                                                        $statusDokumenBendahara =
                                                            $di->diverifikasi
                                                                ? 'green'
                                                                : (
                                                                    !empty($di->dikonfirmasi_pengaju_at)
                                                                        ? 'yellow'
                                                                        : 'red'
                                                                );

                                                        $bisaKonfirmasiDokumenIni =
                                                            $spjBisaDirevisiPengaju
                                                            &&
                                                            !$di->diverifikasi;
                                                    @endphp

                                                    <tr
                                                        class="document-row
                                                            {{ $di->diverifikasi ? 'doc-row-verified' : '' }}
                                                            {{
                                                                $statusDokumenBendahara === 'yellow'
                                                                    ? 'doc-row-menunggu'
                                                                    : ''
                                                            }}
                                                            {{
                                                                $spjBisaDirevisiPengaju
                                                                && !$di->diverifikasi
                                                                && $statusDokumenBendahara !== 'yellow'
                                                                    ? 'doc-row-revisi'
                                                                    : ''
                                                            }}
                                                        "
                                                        data-nama-dokumen="{{
                                                            strtolower(optional($di->masterDokumen)->nama ?? '')
                                                        }}"
                                                    >

                                                        <td class="text-center">
                                                            {{ $loop->iteration }}
                                                        </td>

                                                        <td>

                                                            {{ optional($di->masterDokumen)->nama ?? '-' }}

                                                            @if((int) $di->jumlah > 1)

                                                                <span class="text-muted">
                                                                    (x{{ $di->jumlah }})
                                                                </span>

                                                            @endif

                                                        </td>

                                                        <td class="text-center">

                                                            <span class="spj-doc-status doc-lengkap">
                                                                <i class="bi bi-check-circle-fill"></i>
                                                                Ada
                                                            </span>

                                                        </td>

                                                        <td>

                                                            @if($bisaEditUraianCatatan)

                                                                <input
                                                                    type="text"
                                                                    class="dokumen-catatan-input"
                                                                    data-dokumen-item-id="{{ $di->id }}"
                                                                    value="{{ $di->catatan ?? '' }}"
                                                                    placeholder="Catatan untuk dokumen ini..."
                                                                >

                                                            @else

                                                                {{ $di->catatan ?? '-' }}

                                                            @endif

                                                        </td>

                                                        @if($bisaEditUraianCatatan)

                                                            {{-- VERIFIKASI ADMIN --}}

                                                            <td class="text-center doc-verify-cell">

                                                                <label
                                                                    class="d-inline-flex align-items-center gap-2 mb-0"
                                                                    style="cursor:pointer;"
                                                                >

                                                                    <input
                                                                        type="checkbox"
                                                                        class="doc-check"
                                                                        data-master-dokumen-id="{{ $di->master_dokumen_id }}"
                                                                        data-dokumen-item-id="{{ $di->id }}"
                                                                        {{ $di->diverifikasi ? 'checked' : '' }}
                                                                    >

                                                                    <span
                                                                        class="spj-doc-status document-status
                                                                            {{
                                                                                $di->diverifikasi
                                                                                    ? 'doc-lengkap'
                                                                                    : ($statusDokumenBendahara === 'yellow' ? 'doc-menunggu' : 'doc-belum')
                                                                            }}"
                                                                    >
                                                                        <i class="bi bi-{{
                                                                            $di->diverifikasi
                                                                                ? 'check-circle-fill'
                                                                                : ($statusDokumenBendahara === 'yellow' ? 'arrow-repeat' : 'x-circle-fill')
                                                                        }}"></i>
                                                                        {{
                                                                            $di->diverifikasi
                                                                                ? 'Terverifikasi'
                                                                                : ($statusDokumenBendahara === 'yellow' ? 'Baru Dikonfirmasi Pengaju' : 'Belum Diverifikasi')
                                                                        }}
                                                                    </span>

                                                                </label>

                                                                @if($statusDokumenBendahara === 'yellow' && $di->dikonfirmasi_pengaju_at)

                                                                    <span class="doc-catatan-hint">
                                                                        Dikonfirmasi
                                                                        {{ $di->dikonfirmasi_pengaju_at->format('d-m-Y') }}
                                                                    </span>

                                                                @endif

                                                            </td>

                                                        @else

                                                            {{-- USER / ROLE LAIN (BENDAHARA / PENGAJU) --}}

                                                            <td class="text-center doc-verify-cell">

                                                                @if($statusDokumenBendahara === 'green')

                                                                    <span class="spj-doc-status doc-lengkap">
                                                                        <i class="bi bi-check-circle-fill"></i>
                                                                        Terverifikasi
                                                                    </span>

                                                                    @if($di->diverifikasi_at)
                                                                        <span class="doc-catatan-hint">
                                                                            {{ $di->diverifikasi_at->format('d-m-Y') }}
                                                                        </span>
                                                                    @endif

                                                                @elseif($statusDokumenBendahara === 'yellow')

                                                                    <span class="spj-doc-status doc-menunggu">
                                                                        <i class="bi bi-hourglass-split"></i>
                                                                        Menunggu Diterima
                                                                    </span>

                                                                @else

                                                                    <span class="spj-doc-status doc-belum">
                                                                        <i class="bi bi-x-circle-fill"></i>
                                                                        Belum Diverifikasi
                                                                    </span>

                                                                @endif

                                                                @if($bisaKonfirmasiDokumenIni)

                                                                    <label
                                                                        class="d-flex align-items-center justify-content-center gap-2 mt-1 mb-0"
                                                                        style="cursor:pointer; font-size:11px;"
                                                                    >

                                                                        <input
                                                                            type="checkbox"
                                                                            class="bendahara-confirm-check"
                                                                            data-dokumen-item-id="{{ $di->id }}"
                                                                            {{ !empty($di->dikonfirmasi_pengaju_at) ? 'checked' : '' }}
                                                                        >

                                                                        Sudah saya perbaiki

                                                                    </label>

                                                                @endif

                                                            </td>

                                                        @endif

                                                    </tr>

                                                @endforeach

                                            </tbody>

                                        </table>

                                    </div>

                                @else

                                    <div class="spj-note mb-0">
                                        Belum ada dokumen yang dicentang oleh pengaju untuk baris ini.
                                    </div>

                                @endif

                                {{-- TAMBAH DOKUMEN (PENGAJU, SAAT REVISI) --}}

                                @if($spjBisaDirevisiPengaju && $opsiTambahDokumenRow->isNotEmpty())

                                    <div
                                        class="tambah-dokumen-box"
                                        data-rab-detail-id="{{ $detailDok->id }}"
                                    >

                                        <span class="tambah-dokumen-label">
                                            <i class="bi bi-plus-circle me-1"></i>
                                            Tambah Dokumen
                                        </span>

                                        <select class="form-select form-select-sm tambah-dokumen-select">

                                            <option value="">
                                                Pilih dokumen yang ingin ditambahkan...
                                            </option>

                                            @foreach($opsiTambahDokumenRow as $opsiDokumen)

                                                <option value="{{ $opsiDokumen->id }}">
                                                    {{ $opsiDokumen->nama }}
                                                </option>

                                            @endforeach

                                        </select>

                                        <input
                                            type="number"
                                            class="form-control form-control-sm tambah-dokumen-jumlah"
                                            min="1"
                                            max="999"
                                            value="1"
                                            title="Jumlah dokumen"
                                        >

                                        <input
                                            type="text"
                                            class="form-control form-control-sm tambah-dokumen-catatan"
                                            maxlength="500"
                                            placeholder="Catatan (opsional)"
                                            autocomplete="off"
                                        >

                                        <button
                                            type="button"
                                            class="btn-tambah-dokumen"
                                        >
                                            Tambah
                                        </button>

                                    </div>

                                @endif

                                {{-- CATATAN VERIFIKATOR UNTUK URAIAN INI
                                     (disimpan ke rab_details.correction_note) --}}

                                <div
                                    class="catatan-verifikator-group"
                                    data-rab-detail-id="{{ $detailDok->id }}"
                                >

                                    <div class="catatan-verifikator-group-head">

                                        <span class="catatan-verifikator-group-title">
                                            Catatan Verifikator
                                        </span>

                                    </div>

                                    @if($bisaEditUraianCatatan)

                                        <textarea
                                            class="catatan-verifikator-textarea"
                                            data-rab-detail-id="{{ $detailDok->id }}"
                                            placeholder="Tulis catatan verifikator untuk uraian ini..."
                                        >{{ $detailDok->correction_note }}</textarea>

                                        <small
                                            class="text-muted d-block mt-1 catatan-verifikator-meta"
                                            data-rab-detail-id="{{ $detailDok->id }}"
                                        >

                                            @if($detailDok->correction_note && $detailDok->corrected_at)

                                                Terakhir diubah oleh
                                                {{ optional($detailDok->correctedBy)->name ?? 'Verifikator' }}
                                                pada
                                                {{ $detailDok->corrected_at->format('d-m-Y') }}.

                                            @else

                                                Tersimpan otomatis saat Anda klik di luar kolom ini.

                                            @endif

                                        </small>

                                    @else

                                        <div class="spj-note mb-0">

                                            @if($detailDok->correction_note)

                                                {{ $detailDok->correction_note }}

                                            @else

                                                <span class="text-muted">
                                                    Belum ada catatan untuk uraian ini.
                                                </span>

                                            @endif

                                        </div>

                                    @endif

                                </div>

                            </div>

                        @endforeach

                    @endforeach

                @endforeach

                @unless($adaBarisUraianDokumen)

                    <div class="spj-note">
                        Belum ada Uraian Belanja pada SPJ ini.
                    </div>

                @endunless

            </div>


            <div
                id="docSearchEmpty"
                class="doc-search-empty"
                style="display:none;"
            >

                <i
                    class="bi bi-search d-block mb-2"
                    style="font-size:20px;"
                ></i>

                Tidak ada uraian belanja/dokumen yang cocok dengan pencarian.

            </div>


            {{-- =====================================================
                 TOMBOL KIRIM SEMUA PERBAIKAN (BENDAHARA)
                 Reuse route spj.uploadRevisi.
            ====================================================== --}}

            @if($spjBisaDirevisiPengaju)

                <div
                    class="catatan-verifikator-group"
                    style="border-top: 1px dashed #e3e8f0; margin-top: 22px;"
                >

                    <form
                        id="formKirimPerbaikan"
                        action="{{ route('spj.uploadRevisi', $spj->id) }}"
                        method="POST"
                    >

                        @csrf

                        <div class="spj-action-row">

                            <button
                                type="submit"
                                id="btnKirimPerbaikan"
                                class="btn-spj-setujui"
                                disabled
                            >

                                <i class="bi bi-send-check me-1"></i>

                                Kirim Semua Perbaikan

                            </button>

                        </div>

                        <div
                            id="hintKirimPerbaikan"
                            class="doc-catatan-hint text-end"
                        >

                            Centang dulu semua dokumen yang perlu
                            diperbaiki di atas.

                        </div>

                    </form>

                </div>

            @endif


            {{-- =====================================================
                 E. RIWAYAT VERIFIKASI
            ====================================================== --}}

            <div class="spj-section-title">
                E. Riwayat Verifikasi
            </div>


            @forelse($spj->riwayats as $riwayat)

                <div class="spj-history-item">

                    <div class="spj-history-status">

                        {{
                            ucfirst(
                                $riwayat->status_sebelum
                                ?? 'baru'
                            )
                        }}

                        →

                        {{
                            ucfirst(
                                $riwayat->status_sesudah
                            )
                        }}

                    </div>


                    <div class="spj-history-meta">

                        {{
                            optional(
                                $riwayat->user
                            )->name
                            ?? 'Sistem'
                        }}

                        •

                        {{
                            optional(
                                $riwayat->created_at
                            )->format(
                                'd-m-Y'
                            )
                        }}

                    </div>


                    @if($riwayat->catatan)

                        <div class="mt-1 small">

                            {{ $riwayat->catatan }}

                        </div>

                    @endif

                </div>

            @empty

                <div class="text-muted small">

                    Belum ada riwayat verifikasi.

                </div>

            @endforelse


            {{-- =====================================================
                 ACTION ADMIN — MENUNGGU / REVISI
            ====================================================== --}}

            @if(
                in_array(
                    $spj->status,
                    ['menunggu', 'revisi']
                )
                &&
                auth()->user()->isAdminOrAbove()
            )

                <div class="spj-action-row">

                    <button
                        type="button"
                        class="btn-spj-revisi"
                        data-bs-toggle="modal"
                        data-bs-target="#modalRevisi"
                    >

                        <i
                            class="bi bi-arrow-counterclockwise me-1"
                        ></i>

                        Revisi

                    </button>


                    <button
                        type="button"
                        class="btn-spj-setujui"
                        data-bs-toggle="modal"
                        data-bs-target="#modalSetujui"
                    >

                        <i
                            class="bi bi-send-check me-1"
                        ></i>

                        Setujui SPJ

                    </button>

                </div>

            @endif


            {{-- =====================================================
                 ACTION ADMIN — SUDAH DISETUJUI (BARU)

                 Tombol yang sama dengan di bagian atas, diulang di
                 bawah supaya admin yang sudah selesai memeriksa
                 dokumen tidak perlu scroll naik lagi.
            ====================================================== --}}

            @if($spjDisetujuiDilihatAdmin)

                <div class="spj-action-row">

                    {{-- REVISI (SPJ yang sudah disetujui dikembalikan otomatis ke status Revisi + pengaju diberi notifikasi) --}}

                    <form
                        action="{{ route('admin.spj.bukaRevisi', $spj->id) }}"
                        method="POST"
                        onsubmit="return confirm('Kembalikan SPJ ini ke status Revisi? Pengaju akan diminta memperbaikinya.');"
                    >

                        @csrf
                        @method('PATCH')

                        <button
                            type="submit"
                            class="btn-spj-buka-revisi"
                        >

                            <i class="bi bi-pencil-square me-1"></i>

                            Revisi

                        </button>

                    </form>


                    <button
                        type="button"
                        class="btn-spj-setujui"
                        data-bs-toggle="modal"
                        data-bs-target="#modalCairkan"
                    >

                        <i
                            class="bi bi-cash-coin me-1"
                        ></i>

                        {{ $spj->isLs() ? 'Transfer Langsung (SPM-LS)' : 'SPJ SPMGU' }}

                    </button>

                </div>

            @endif

        </div>

    </div>

</div>


{{-- ================================================================
     MODAL REVISI

     Hanya konfirmasi Ya/Tidak. Catatan revisi sudah tersimpan lewat
     "Catatan Verifikator" per uraian (autosave on blur).

     CATATAN BACKEND: validasi 'catatan_revisi' pada
     AdminSpjController@revise perlu 'nullable', dan jangan menimpa
     $spj->catatan_revisi kalau field tidak ada di request.
================================================================ --}}

@if(
    in_array(
        $spj->status,
        ['menunggu', 'revisi']
    )
    &&
    auth()->user()->isAdminOrAbove()
)

    <div
        class="modal fade"
        id="modalRevisi"
        tabindex="-1"
    >

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <form
                    action="{{
                        route(
                            'admin.spj.revise',
                            $spj->id
                        )
                    }}"
                    method="POST"
                >

                    @csrf

                    {{-- ID SPJ manual ikut ke-submit di sini --}}
                    <input
                        type="hidden"
                        name="kode_spj"
                        id="hiddenKodeSpjRevisi"
                    >


                    <div class="modal-header">

                        <h5 class="modal-title">
                            Revisi SPJ
                        </h5>


                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                        ></button>

                    </div>


                    <div
                        class="modal-body text-center"
                        style="padding: 28px 24px 18px;"
                    >

                        <div style="font-size: 32px; margin-bottom: 10px;">
                            ⚠️
                        </div>


                        <h5 class="mb-2">

                            Yakin ingin merevisi SPJ ini?

                        </h5>


                        <p class="text-muted small mb-0">

                            Catatan Verifikator per uraian belanja
                            yang sudah Anda isi akan dikirim ke
                            pengaju, dan status SPJ berubah menjadi
                            <strong>Revisi</strong>.

                        </p>

                    </div>


                    <div class="modal-footer justify-content-center">

                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal"
                        >
                            Tidak
                        </button>


                        <button
                            type="submit"
                            class="btn btn-danger"
                        >

                            Ya, Revisi

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>


    {{-- MODAL SETUJUI / AJUKAN KE SPJ --}}

    <div
        class="modal fade"
        id="modalSetujui"
        tabindex="-1"
    >

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title">
                        Setujui SPJ
                    </h5>


                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                    ></button>

                </div>


                <div class="modal-body text-center">

                    <i
                        class="bi bi-send-check text-success"
                        style="font-size:50px;"
                    ></i>


                    <h5 class="mt-3">

                        Yakin ingin menyetujui SPJ ini?

                    </h5>


                    <p class="text-muted small mb-0">

                        Pastikan seluruh kelengkapan dokumen
                        telah diperiksa. SPJ akan masuk ke
                        tahap menunggu SPJ.

                    </p>

                </div>


                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal"
                    >

                        Batal

                    </button>


                    <form
                        action="{{
                            route(
                                'admin.spj.approve',
                                $spj->id
                            )
                        }}"
                        method="POST"
                    >

                        @csrf

                        @method('PATCH')

                        {{-- ID SPJ manual ikut ke-submit di sini --}}
                        <input
                            type="hidden"
                            name="kode_spj"
                            id="hiddenKodeSpjSetujui"
                        >


                        <button
                            type="submit"
                            class="btn btn-success"
                        >

                            Ya, Setujui SPJ

                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>

@endif


{{-- ================================================================
     MODAL KEMBALIKAN KE PENGAJU & SPMGU

     Dipakai saat SPJ SUDAH berstatus "disetujui".
================================================================ --}}

@if($spjDisetujuiDilihatAdmin)

    {{-- MODAL KEMBALIKAN KE PENGAJU
         (tetap memakai admin.spj.revise, status disetujui -> revisi) --}}

    <div
        class="modal fade"
        id="modalTolakSpj"
        tabindex="-1"
    >

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <form
                    action="{{
                        route(
                            'admin.spj.revise',
                            $spj->id
                        )
                    }}"
                    method="POST"
                >

                    @csrf


                    <div class="modal-header">

                        <h5 class="modal-title">
                            Kembalikan SPJ ke Pengaju
                        </h5>


                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                        ></button>

                    </div>


                    <div class="modal-body">

                        <div
                            class="spj-verification-info is-approved"
                            id="infoDokBelumVerifikasi"
                            style="display:none;"
                        >

                            <i class="bi bi-exclamation-triangle me-1"></i>

                            Ada
                            <strong id="jumlahDokBelumVerifikasi">0</strong>
                            dokumen yang belum terverifikasi
                            (centangnya Anda hapus). Dokumen tersebut
                            akan terlihat merah di sisi pengaju.

                        </div>


                        <label
                            class="form-label fw-semibold"
                        >

                            Alasan / Kekurangan yang Ditemukan

                        </label>


                        <textarea
                            name="catatan_revisi"
                            class="form-control"
                            rows="5"
                            required
                            placeholder="Tuliskan dokumen atau bagian yang kurang dan harus diperbaiki pengaju..."
                        ></textarea>


                        <small class="text-muted">

                            SPJ yang sudah disetujui akan dikembalikan
                            ke status <strong>Revisi</strong> beserta
                            catatan ini, dan pengaju diminta
                            memperbaikinya. Catatan Verifikator per
                            uraian belanja yang sudah Anda isi juga
                            ikut terlihat oleh pengaju.

                        </small>

                    </div>


                    <div class="modal-footer">

                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal"
                        >

                            Batal

                        </button>


                        <button
                            type="submit"
                            class="btn btn-danger"
                        >

                            Ya, Kembalikan ke Pengaju

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>


    {{-- MODAL SPJ SPMGU / PENCAIRAN (tetap memakai admin.spj.cairkan) --}}

    <div
        class="modal fade"
        id="modalCairkan"
        tabindex="-1"
    >

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <form
                    action="{{
                        route(
                            'admin.spj.cairkan',
                            $spj->id
                        )
                    }}"
                    method="POST"
                >

                    @csrf

                    @method('PATCH')


                    <div class="modal-header">

                        <h5 class="modal-title">

                            {{ $spj->isLs() ? 'Transfer Langsung (SPM-LS)' : 'Realisasi SPMGU' }}

                        </h5>


                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                        ></button>

                    </div>


                    <div class="modal-body">

                        @if($spj->isLs())

                            <div class="spj-penerima mt-0 mb-3">

                                <div class="spj-penerima-title mb-2">
                                    <i class="bi bi-bank me-1"></i>
                                    Tujuan Transfer
                                </div>

                                <table class="spj-info-table">
                                    <tr>
                                        <td style="width:130px">Penerima</td>
                                        <td>: <strong>{{ $spj->penerima_nama ?: '-' }}</strong></td>
                                    </tr>
                                    <tr>
                                        <td>Bank</td>
                                        <td>: {{ $spj->penerima_bank ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td>No. Rekening</td>
                                        <td>: <strong>{{ $spj->penerima_rekening ?: '-' }}</strong></td>
                                    </tr>
                                    <tr>
                                        <td>Atas Nama</td>
                                        <td>: {{ $spj->penerima_atas_nama ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td>NPWP</td>
                                        <td>: {{ $spj->penerima_npwp ?: '-' }}</td>
                                    </tr>
                                </table>

                            </div>

                            <div class="mb-3">

                                <label class="form-label fw-semibold" for="nominalTransferLs">
                                    Jumlah Transfer
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        Rp
                                    </span>

                                    <input
                                        type="number"
                                        name="nominal_cair"
                                        id="nominalTransferLs"
                                        class="form-control fw-bold"
                                        value="{{ (float) $paguDiajukan }}"
                                        min="1"
                                        max="{{ (float) $paguDiajukan }}"
                                        step="0.01"
                                        required
                                        oninput="document.getElementById('terbacaTransferLs').textContent = 'Rp ' + (Number(this.value) || 0).toLocaleString('id-ID');"
                                    >

                                </div>

                                <small class="text-muted d-block">
                                    Terbaca:
                                    <strong id="terbacaTransferLs">Rp {{ number_format((float) $paguDiajukan, 0, ',', '.') }}</strong>
                                </small>

                                <small class="text-muted d-block">
                                    Terisi otomatis sesuai total pengajuan dan bisa diubah.
                                    Maksimal Rp {{ number_format((float) $paguDiajukan, 0, ',', '.') }}.
                                </small>

                            </div>

                            <div>

                                <label class="form-label fw-semibold">
                                    Tanggal Transfer
                                </label>

                                <input
                                    type="date"
                                    name="tanggal_cair"
                                    class="form-control"
                                    value="{{ now()->format('Y-m-d') }}"
                                    required
                                >

                            </div>

                        @else


                        {{-- TOTAL PENGAJUAN SPJ --}}

                        <div class="mb-3">

                            <label
                                class="form-label fw-semibold"
                            >

                                Total Pengajuan SPJ

                            </label>


                            <div class="input-group">

                                <span class="input-group-text">
                                    Rp
                                </span>


                                <input
                                    type="text"
                                    class="form-control"
                                    value="{{
                                        number_format(
                                            (float) $paguDiajukan,
                                            0,
                                            ',',
                                            '.'
                                        )
                                    }}"
                                    disabled
                                >

                            </div>


                            <small class="text-muted">

                                Total pengajuan SPJ yang dapat
                                direalisasikan pada tahap {{ $spj->labelTahap() }}.

                            </small>

                        </div>


                        {{-- NOMINAL CAIR --}}

                        <div class="mb-3">

                            <label
                                class="form-label fw-semibold"
                            >

                                Nominal yang Direalisasikan

                            </label>


                            <div class="input-group">

                                <span class="input-group-text">
                                    Rp
                                </span>


                                <input
                                    type="number"
                                    name="nominal_cair"
                                    class="form-control"
                                    min="1"
                                    max="{{ (float) $paguDiajukan }}"
                                    step="1"
                                    required
                                    placeholder="Masukkan nominal {{ $spj->labelTahap() }}"
                                >

                            </div>


                            <small class="text-muted">

                                Maksimal Rp

                                {{
                                    number_format(
                                        (float) $paguDiajukan,
                                        0,
                                        ',',
                                        '.'
                                    )
                                }}

                                sesuai total pengajuan SPJ.

                            </small>

                        </div>


                        {{-- TANGGAL CAIR --}}

                        <div>

                            <label
                                class="form-label fw-semibold"
                            >

                                Tanggal {{ $spj->labelTahap() }}

                            </label>


                            <input
                                type="date"
                                name="tanggal_cair"
                                class="form-control"
                                value="{{
                                    now()->format('Y-m-d')
                                }}"
                                required
                            >

                        </div>

                        @endif

                    </div>


                    <div class="modal-footer">

                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal"
                        >

                            Batal

                        </button>


                        <button
                            type="submit"
                            class="btn btn-success"
                        >

                            {{ $spj->isLs() ? 'Ya, Sudah Ditransfer' : 'Ya, SPMGU' }}

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

@endif


{{-- ================================================================
     JAVASCRIPT
================================================================ --}}

<script>

document.addEventListener(
    'DOMContentLoaded',
    function () {


        /*
         * CSRF langsung dari Laravel (tanpa meta tag).
         */

        const csrfToken =
            @json(csrf_token());


        /* =====================================================
           CHECKLIST VERIFIKASI ADMIN

           Route: admin.spj.dokumenItem.verifyRab
           Saat admin mencentang, class doc-menunggu dibersihkan
           dari baris supaya tidak nyangkut.
        ====================================================== */

        const checkboxes =
            document.querySelectorAll(
                '.doc-check'
            );


        const verifyUrl =
            @json(
                route(
                    'admin.spj.dokumenItem.verifyRab',
                    $spj->id
                )
            );


        checkboxes.forEach(
            function (checkbox) {

                checkbox.addEventListener(
                    'change',
                    function () {


                        const row =
                            this.closest(
                                '.document-row'
                            );


                        if (!row) {
                            return;
                        }


                        const status =
                            row.querySelector(
                                '.document-status'
                            );


                        if (!status) {
                            return;
                        }


                        const verified =
                            this.checked;


                        const masterDokumenId =
                            this.dataset
                                .masterDokumenId
                            || null;


                        const namaDokumenLainnya =
                            this.dataset
                                .namaDokumenLainnya
                            || null;


                        const dokumenItemId =
                            this.dataset
                                .dokumenItemId
                            || null;


                        /*
                         * Cegah klik berulang.
                         */

                        this.disabled = true;


                        fetch(
                            verifyUrl,
                            {
                                method: 'POST',

                                headers: {

                                    'Content-Type':
                                        'application/json',

                                    'X-CSRF-TOKEN':
                                        csrfToken,

                                    'X-Requested-With':
                                        'XMLHttpRequest',

                                    'Accept':
                                        'application/json'

                                },

                                body:
                                    JSON.stringify({

                                        dokumen_item_id:
                                            dokumenItemId,

                                        master_dokumen_id:
                                            masterDokumenId,

                                        nama_dokumen:
                                            namaDokumenLainnya,

                                        verified:
                                            verified

                                    })

                            }
                        )


                        .then(
                            async function (res) {

                                const text =
                                    await res.text();


                                let data = null;


                                try {

                                    data =
                                        text
                                            ? JSON.parse(text)
                                            : null;

                                } catch (e) {

                                    data = null;

                                }


                                if (!res.ok) {

                                    console.error(
                                        'Verify HTTP Error:',
                                        res.status,
                                        text
                                    );


                                    throw new Error(
                                        'HTTP ' +
                                        res.status
                                    );

                                }


                                return data;

                            }
                        )


                        .then(
                            function (data) {

                                console.log(
                                    'Verifikasi berhasil:',
                                    data
                                );


                                row.classList.toggle(
                                    'doc-row-verified',
                                    verified
                                );

                                row.classList.remove(
                                    'doc-row-menunggu'
                                );


                                status.className =
                                    'spj-doc-status document-status ' +
                                    (verified ? 'doc-lengkap' : 'doc-belum');


                                status.innerHTML =
                                    verified
                                        ? '<i class="bi bi-check-circle-fill"></i> Terverifikasi'
                                        : '<i class="bi bi-x-circle-fill"></i> Belum Diverifikasi';

                            }
                        )


                        .catch(
                            function (error) {

                                console.error(
                                    'Gagal menyimpan verifikasi:',
                                    error
                                );


                                checkbox.checked =
                                    !verified;


                                status.className =
                                    'spj-doc-status document-status ' +
                                    (!verified ? 'doc-lengkap' : 'doc-belum');


                                status.innerHTML =
                                    !verified
                                        ? '<i class="bi bi-check-circle-fill"></i> Terverifikasi'
                                        : '<i class="bi bi-x-circle-fill"></i> Belum Diverifikasi';


                                if (
                                    error.message ===
                                    'HTTP 419'
                                ) {

                                    alert(
                                        'Sesi halaman sudah kedaluwarsa. Silakan refresh halaman lalu coba lagi.'
                                    );

                                } else if (
                                    error.message ===
                                    'HTTP 403'
                                ) {

                                    alert(
                                        'Anda tidak memiliki izin untuk melakukan verifikasi.'
                                    );

                                } else if (
                                    error.message ===
                                    'HTTP 404'
                                ) {

                                    alert(
                                        'Data atau route verifikasi tidak ditemukan.'
                                    );

                                } else if (
                                    error.message ===
                                    'HTTP 422'
                                ) {

                                    alert(
                                        'Data verifikasi tidak valid.'
                                    );

                                } else {

                                    alert(
                                        'Gagal menyimpan status verifikasi. Coba lagi.'
                                    );

                                }

                            }
                        )


                        .finally(
                            function () {

                                checkbox.disabled =
                                    false;

                            }
                        );

                    }
                );

            }
        );


        /* =====================================================
           MODAL KEMBALIKAN KE PENGAJU: HITUNG DOKUMEN YANG
           BELUM TERVERIFIKASI (hanya ada saat SPJ disetujui)

           Setiap modal dibuka, hitung ulang jumlah centang
           verifikasi yang kosong supaya admin sadar dokumen
           mana saja yang akan terlihat merah di sisi pengaju.
        ====================================================== */

        const modalKembalikan =
            document.getElementById(
                'modalTolakSpj'
            );

        if (modalKembalikan) {

            modalKembalikan.addEventListener(
                'show.bs.modal',
                function () {

                    const info =
                        document.getElementById(
                            'infoDokBelumVerifikasi'
                        );

                    const jumlahEl =
                        document.getElementById(
                            'jumlahDokBelumVerifikasi'
                        );

                    if (!info || !jumlahEl) {
                        return;
                    }

                    const belum =
                        document.querySelectorAll(
                            '.doc-check:not(:checked)'
                        ).length;

                    jumlahEl.textContent = belum;

                    info.style.display =
                        belum > 0
                            ? 'block'
                            : 'none';

                }
            );

        }


        /* =====================================================
           EDIT URAIAN BELANJA (ADMIN)
        ====================================================== */

        const uraianInputs =
            document.querySelectorAll(
                '.uraian-edit-input'
            );

        const updateUraianUrl =
            @json(
                route(
                    'admin.spj.uraian.update',
                    $spj->id
                )
            );

        uraianInputs.forEach(
            function (input) {

                input.dataset.originalValue = input.value;

                input.addEventListener(
                    'blur',
                    function () {

                        const newValue =
                            this.value.trim();

                        const originalValue =
                            this.dataset.originalValue || '';

                        if (newValue === originalValue) {
                            return;
                        }

                        const rabDetailId =
                            this.dataset.rabDetailId;

                        const currentInput = this;

                        currentInput.disabled = true;
                        currentInput.classList.add('saving');

                        fetch(
                            updateUraianUrl,
                            {
                                method: 'POST',

                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json'
                                },

                                body: JSON.stringify({
                                    rab_detail_id: rabDetailId,
                                    uraian: newValue
                                })
                            }
                        )

                        .then(function (res) {

                            if (!res.ok) {
                                throw new Error('HTTP ' + res.status);
                            }

                            return res.json();

                        })

                        .then(function () {

                            // Sinkronkan ke SEMUA input uraian lain
                            // (section C & D) dengan rab_detail_id sama.
                            document
                                .querySelectorAll(
                                    '.uraian-edit-input[data-rab-detail-id="' +
                                    rabDetailId +
                                    '"]'
                                )
                                .forEach(function (el) {

                                    el.value = newValue;
                                    el.dataset.originalValue = newValue;

                                    const group =
                                        el.closest('.uraian-dokumen-group');

                                    if (group) {
                                        group.dataset.uraian = newValue.toLowerCase();
                                    }

                                });

                        })

                        .catch(function (error) {

                            console.error('Gagal menyimpan uraian:', error);

                            currentInput.value = originalValue;

                            alert('Gagal menyimpan uraian belanja. Coba lagi.');

                        })

                        .finally(function () {

                            currentInput.disabled = false;
                            currentInput.classList.remove('saving');

                        });

                    }
                );

            }
        );


        /* =====================================================
           EDIT CATATAN PER DOKUMEN (ADMIN)
        ====================================================== */

        const dokumenCatatanInputs =
            document.querySelectorAll(
                '.dokumen-catatan-input'
            );

        const updateDokumenCatatanUrl =
            @json(
                route(
                    'admin.spj.dokumenItem.catatan',
                    $spj->id
                )
            );

        dokumenCatatanInputs.forEach(
            function (input) {

                input.dataset.originalValue = input.value;

                input.addEventListener(
                    'blur',
                    function () {

                        const newValue =
                            this.value.trim();

                        const originalValue =
                            this.dataset.originalValue || '';

                        if (newValue === originalValue) {
                            return;
                        }

                        const dokumenItemId =
                            this.dataset.dokumenItemId;

                        const currentInput = this;

                        currentInput.disabled = true;
                        currentInput.classList.add('saving');

                        fetch(
                            updateDokumenCatatanUrl,
                            {
                                method: 'POST',

                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json'
                                },

                                body: JSON.stringify({
                                    dokumen_item_id: dokumenItemId,
                                    catatan: newValue
                                })
                            }
                        )

                        .then(function (res) {

                            if (!res.ok) {
                                throw new Error('HTTP ' + res.status);
                            }

                            return res.json();

                        })

                        .then(function () {

                            currentInput.dataset.originalValue = newValue;

                        })

                        .catch(function (error) {

                            console.error('Gagal menyimpan catatan dokumen:', error);

                            currentInput.value = originalValue;

                            alert('Gagal menyimpan catatan dokumen. Coba lagi.');

                        })

                        .finally(function () {

                            currentInput.disabled = false;
                            currentInput.classList.remove('saving');

                        });

                    }
                );

            }
        );


        /* =====================================================
           EDIT NOMINAL RAB (ADMIN)
        ====================================================== */

        const rabInputs =
            document.querySelectorAll(
                '.rab-edit-input'
            );

        const updateRabUrl =
            @json(
                route(
                    'admin.spj.rabDetail.update',
                    $spj->id
                )
            );

        function formatRibuan(angka) {

            const num = parseInt(angka || 0, 10);

            if (isNaN(num)) {
                return '0';
            }

            return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');

        }


        function ambilNilaiRab(rabDetailId, field) {

            const el =
                document.querySelector(
                    '.rab-edit-input[data-rab-detail-id="' +
                    rabDetailId +
                    '"][data-field="' +
                    field +
                    '"]'
                );

            if (!el) {
                return 0;
            }

            const raw =
                el.dataset.originalValue !== undefined
                    ? el.dataset.originalValue
                    : el.value;

            const num =
                parseInt(
                    String(raw).replace(/[^0-9-]/g, ''),
                    10
                );

            return isNaN(num) ? 0 : num;

        }


        function hitungSisaAnggaranOtomatis(
            rabDetailId,
            persistToServer
        ) {

            const anggaran =
                ambilNilaiRab(rabDetailId, 'anggaran');

            const sebelumnya =
                ambilNilaiRab(rabDetailId, 'akumulasi_spj_sebelumnya');

            const periodeIni =
                ambilNilaiRab(rabDetailId, 'jumlah_spj_periode_ini');

            const sisaBaru =
                anggaran - sebelumnya - periodeIni;

            const sisaInput =
                document.querySelector(
                    '.rab-edit-input.sisa-anggaran[data-rab-detail-id="' +
                    rabDetailId +
                    '"]'
                );

            if (sisaInput) {

                sisaInput.dataset.originalValue =
                    String(sisaBaru);

                sisaInput.value =
                    formatRibuan(sisaBaru);

            }

            if (persistToServer) {

                fetch(
                    updateRabUrl,
                    {
                        method: 'POST',

                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },

                        body: JSON.stringify({
                            rab_detail_id: rabDetailId,
                            field: 'sisa_anggaran',
                            value: sisaBaru
                        })
                    }
                ).catch(function (error) {

                    console.error(
                        'Gagal menyimpan sisa anggaran otomatis:',
                        error
                    );

                });

            }

            return sisaBaru;

        }


        rabInputs.forEach(
            function (input) {

                input.value = formatRibuan(input.value);
                input.dataset.originalValue = input.value.replace(/\./g, '');

                const isSisaAnggaran =
                    input.classList.contains('sisa-anggaran');

                if (isSisaAnggaran) {
                    return;
                }

                input.addEventListener('focus', function () {

                    this.value = this.dataset.originalValue;
                    this.select();

                });

                input.addEventListener(
                    'blur',
                    function () {

                        const rawValue =
                            this.value
                                .replace(/[^0-9]/g, '')
                                .trim();

                        const newValue =
                            rawValue === '' ? '0' : rawValue;

                        const originalValue =
                            this.dataset.originalValue || '0';

                        if (newValue === originalValue) {
                            this.value = formatRibuan(newValue);
                            return;
                        }

                        const rabDetailId =
                            this.dataset.rabDetailId;

                        const field =
                            this.dataset.field;

                        const currentInput = this;

                        currentInput.disabled = true;
                        currentInput.classList.add('saving');

                        fetch(
                            updateRabUrl,
                            {
                                method: 'POST',

                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json'
                                },

                                body: JSON.stringify({
                                    rab_detail_id: rabDetailId,
                                    field: field,
                                    value: newValue
                                })
                            }
                        )

                        .then(function (res) {

                            if (!res.ok) {
                                throw new Error('HTTP ' + res.status);
                            }

                            return res.json();

                        })

                        .then(function (data) {

                            currentInput.dataset.originalValue = newValue;
                            currentInput.value = formatRibuan(newValue);

                            if (
                                data &&
                                typeof data.sisa_anggaran !== 'undefined'
                            ) {

                                const sisaInput =
                                    document.querySelector(
                                        '.rab-edit-input.sisa-anggaran[data-rab-detail-id="' +
                                        rabDetailId +
                                        '"]'
                                    );

                                if (sisaInput) {

                                    sisaInput.dataset.originalValue =
                                        String(data.sisa_anggaran);

                                    sisaInput.value =
                                        formatRibuan(data.sisa_anggaran);

                                }

                            } else {

                                hitungSisaAnggaranOtomatis(
                                    rabDetailId,
                                    true
                                );

                            }

                        })

                        .catch(function (error) {

                            console.error('Gagal menyimpan nominal RAB:', error);

                            currentInput.value = formatRibuan(originalValue);

                            alert('Gagal menyimpan nilai. Coba lagi.');

                        })

                        .finally(function () {

                            currentInput.disabled = false;
                            currentInput.classList.remove('saving');

                        });

                    }
                );

                input.addEventListener('keypress', function (e) {

                    if (
                        !/[0-9]/.test(e.key) &&
                        !['Backspace', 'Delete', 'Tab', 'Enter', 'ArrowLeft', 'ArrowRight'].includes(e.key)
                    ) {
                        e.preventDefault();
                    }

                });

            }
        );


        (function segarkanSemuaSisaAnggaranSaatLoad() {

            const rabDetailIds = new Set();

            rabInputs.forEach(function (input) {

                if (input.dataset.rabDetailId) {

                    rabDetailIds.add(
                        input.dataset.rabDetailId
                    );

                }

            });

            rabDetailIds.forEach(function (rabDetailId) {

                hitungSisaAnggaranOtomatis(
                    rabDetailId,
                    false
                );

            });

        })();


        /* =====================================================
           EDIT CATATAN VERIFIKATOR PER URAIAN BELANJA (ADMIN)

           DIUBAH: tanggal "corrected_at" dari server dipotong
           supaya hanya tanggal (tanpa jam).
        ====================================================== */

        const catatanVerifikatorTextareas =
            document.querySelectorAll(
                '.catatan-verifikator-textarea'
            );

        const updateCatatanVerifikatorUrl =
            @json(
                route(
                    'admin.spj.catatanVerifikator.update',
                    $spj->id
                )
            );

        catatanVerifikatorTextareas.forEach(
            function (textarea) {

                let originalValue = textarea.value;

                textarea.addEventListener(
                    'blur',
                    function () {

                        const newValue =
                            this.value.trim();

                        if (newValue === originalValue.trim()) {
                            return;
                        }

                        const rabDetailId =
                            this.dataset.rabDetailId;

                        const currentTextarea = this;

                        currentTextarea.disabled = true;
                        currentTextarea.classList.add('saving');

                        fetch(
                            updateCatatanVerifikatorUrl,
                            {
                                method: 'POST',

                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json'
                                },

                                body: JSON.stringify({
                                    rab_detail_id: rabDetailId,
                                    catatan: newValue
                                })
                            }
                        )

                        .then(function (res) {

                            if (!res.ok) {
                                throw new Error('HTTP ' + res.status);
                            }

                            return res.json();

                        })

                        .then(function (data) {

                            originalValue = newValue;

                            const meta =
                                document.querySelector(
                                    '.catatan-verifikator-meta[data-rab-detail-id="' +
                                    rabDetailId +
                                    '"]'
                                );

                            if (meta) {

                                if (newValue !== '' && data && data.corrected_at) {

                                    // Ambil bagian tanggal saja (buang jam).
                                    const tanggalSaja =
                                        String(data.corrected_at)
                                            .trim()
                                            .split(' ')[0];

                                    meta.textContent =
                                        'Terakhir diubah oleh ' +
                                        (data.corrected_by_nama || 'Verifikator') +
                                        ' pada ' +
                                        tanggalSaja +
                                        '.';

                                } else {

                                    meta.textContent =
                                        'Tersimpan otomatis saat Anda klik di luar kolom ini.';

                                }

                            }

                        })

                        .catch(function (error) {

                            console.error('Gagal menyimpan catatan verifikator:', error);

                            currentTextarea.value = originalValue;

                            alert('Gagal menyimpan catatan verifikator. Coba lagi.');

                        })

                        .finally(function () {

                            currentTextarea.disabled = false;
                            currentTextarea.classList.remove('saving');

                        });

                    }
                );

            }
        );


        /* =====================================================
           KONFIRMASI PERBAIKAN DOKUMEN (BENDAHARA) &
           TAMBAH DOKUMEN (PENGAJU)

           Route: spj.dokumenItem.konfirmasiPerbaikan
                  spj.dokumenItem.tambah
        ====================================================== */

        @if($spjBisaDirevisiPengaju)

            const konfirmasiPerbaikanUrl =
                @json(
                    route(
                        'spj.dokumenItem.konfirmasiPerbaikan',
                        $spj->id
                    )
                );

            const tambahDokumenUrl =
                @json(
                    route(
                        'spj.dokumenItem.tambah',
                        $spj->id
                    )
                );

            function evaluasiTombolKirimPerbaikan() {

                const btn =
                    document.getElementById('btnKirimPerbaikan');

                const hint =
                    document.getElementById('hintKirimPerbaikan');

                if (!btn) {
                    return;
                }

                const semuaChecks =
                    document.querySelectorAll(
                        '.bendahara-confirm-check'
                    );

                const semuaTercentang =
                    semuaChecks.length > 0 &&
                    Array.from(semuaChecks).every(
                        function (c) {
                            return c.checked;
                        }
                    );

                btn.disabled = !semuaTercentang;

                if (hint) {

                    hint.textContent =
                        semuaTercentang
                            ? 'Semua dokumen sudah dikonfirmasi. Siap dikirim.'
                            : 'Centang dulu semua dokumen yang perlu diperbaiki di atas.';

                }

            }

            document
                .querySelectorAll('.bendahara-confirm-check')
                .forEach(function (checkbox) {

                    checkbox.addEventListener(
                        'change',
                        function () {

                            const dokumenItemId =
                                this.dataset.dokumenItemId;

                            const checked =
                                this.checked;

                            const currentCheckbox = this;

                            currentCheckbox.disabled = true;

                            fetch(
                                konfirmasiPerbaikanUrl,
                                {
                                    method: 'POST',

                                    headers: {
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': csrfToken,
                                        'X-Requested-With': 'XMLHttpRequest',
                                        'Accept': 'application/json'
                                    },

                                    body: JSON.stringify({
                                        dokumen_item_id: dokumenItemId,
                                        konfirmasi: checked
                                    })
                                }
                            )

                            .then(function (res) {

                                if (!res.ok) {
                                    throw new Error('HTTP ' + res.status);
                                }

                                return res.json();

                            })

                            .then(function () {

                                evaluasiTombolKirimPerbaikan();

                            })

                            .catch(function (error) {

                                console.error(
                                    'Gagal menyimpan konfirmasi perbaikan:',
                                    error
                                );

                                currentCheckbox.checked = !checked;

                                alert('Gagal menyimpan konfirmasi. Coba lagi.');

                            })

                            .finally(function () {

                                currentCheckbox.disabled = false;

                            });

                        }
                    );

                });

            evaluasiTombolKirimPerbaikan();


            /* -------------------------------------------------
               TAMBAH DOKUMEN PER URAIAN (PENGAJU)
            ------------------------------------------------- */

            document
                .querySelectorAll('.btn-tambah-dokumen')
                .forEach(function (btn) {

                    btn.addEventListener(
                        'click',
                        function () {

                            const box =
                                this.closest('.tambah-dokumen-box');

                            if (!box) {
                                return;
                            }

                            const select =
                                box.querySelector('.tambah-dokumen-select');

                            const jumlahEl =
                                box.querySelector('.tambah-dokumen-jumlah');

                            const catatanEl =
                                box.querySelector('.tambah-dokumen-catatan');

                            if (!select || !select.value) {

                                alert('Pilih dokumen yang ingin ditambahkan.');

                                return;

                            }

                            const jumlah =
                                parseInt(
                                    jumlahEl ? jumlahEl.value : '1',
                                    10
                                );

                            const payload = {
                                rab_detail_id: box.dataset.rabDetailId,
                                master_dokumen_id: select.value,
                                jumlah: (!isNaN(jumlah) && jumlah > 0)
                                    ? jumlah
                                    : 1
                            };

                            const catatan =
                                catatanEl
                                    ? catatanEl.value.trim()
                                    : '';

                            if (catatan !== '') {
                                payload.catatan = catatan;
                            }

                            const currentBtn = this;

                            currentBtn.disabled = true;

                            fetch(
                                tambahDokumenUrl,
                                {
                                    method: 'POST',

                                    headers: {
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': csrfToken,
                                        'X-Requested-With': 'XMLHttpRequest',
                                        'Accept': 'application/json'
                                    },

                                    body: JSON.stringify(payload)
                                }
                            )

                            .then(async function (res) {

                                const text =
                                    await res.text();

                                let data = null;

                                try {

                                    data =
                                        text
                                            ? JSON.parse(text)
                                            : null;

                                } catch (e) {

                                    data = null;

                                }

                                if (!res.ok) {

                                    console.error(
                                        'Tambah dokumen HTTP Error:',
                                        res.status,
                                        text
                                    );

                                    const err =
                                        new Error(
                                            (data && data.message)
                                                ? data.message
                                                : ('HTTP ' + res.status)
                                        );

                                    err.status = res.status;

                                    throw err;

                                }

                                return data;

                            })

                            .then(function () {

                                // Muat ulang supaya tabel, status kuning,
                                // dan tombol kirim sinkron dengan server.
                                window.location.reload();

                            })

                            .catch(function (error) {

                                console.error(
                                    'Gagal menambah dokumen:',
                                    error
                                );

                                if (error.status === 419) {

                                    alert(
                                        'Sesi halaman sudah kedaluwarsa. Silakan refresh halaman lalu coba lagi.'
                                    );

                                } else if (
                                    error.message &&
                                    error.message.indexOf('HTTP ') !== 0
                                ) {

                                    alert(error.message);

                                } else {

                                    alert('Gagal menambah dokumen. Coba lagi.');

                                }

                                currentBtn.disabled = false;

                            });

                        }
                    );

                });

        @endif


        /* =====================================================
           SEARCH DOKUMEN
        ====================================================== */

        const searchInput =
            document.getElementById(
                'searchDokumen'
            );


        const emptyState =
            document.getElementById(
                'docSearchEmpty'
            );


        if (searchInput) {

            searchInput.addEventListener(
                'input',
                function () {


                    const keyword =
                        this.value
                            .trim()
                            .toLowerCase();


                    const groups =
                        document.querySelectorAll(
                            '#dokumenUraianGroups .uraian-dokumen-group'
                        );


                    let jumlahTampil = 0;


                    groups.forEach(
                        function (group) {

                            const uraian =
                                group.dataset
                                    .uraian
                                || '';

                            const uraianCocok =
                                keyword === '' ||
                                uraian.includes(
                                    keyword
                                );

                            const rows =
                                group.querySelectorAll(
                                    '.document-row'
                                );

                            let adaRowCocok =
                                false;

                            rows.forEach(
                                function (row) {

                                    const nama =
                                        row.dataset
                                            .namaDokumen
                                        || '';

                                    const cocok =
                                        keyword === '' ||
                                        uraianCocok ||
                                        nama.includes(
                                            keyword
                                        );

                                    row.style.display =
                                        cocok
                                            ? ''
                                            : 'none';

                                    if (cocok) {

                                        adaRowCocok = true;

                                    }

                                }
                            );

                            const tampilkanGroup =
                                keyword === '' ||
                                uraianCocok ||
                                adaRowCocok;

                            group.style.display =
                                tampilkanGroup
                                    ? ''
                                    : 'none';

                            if (tampilkanGroup) {

                                jumlahTampil++;

                            }

                        }
                    );


                    if (emptyState) {

                        emptyState.style.display =
                            (
                                groups.length > 0
                                &&
                                jumlahTampil === 0
                            )
                                ? 'block'
                                : 'none';

                    }

                }
            );

        }


        /* =====================================================
           SINKRON ID SPJ MANUAL KE MODAL REVISI & SETUJUI
        ====================================================== */

        const inputKodeSpj =
            document.getElementById(
                'inputKodeSpj'
            );


        const hiddenKodeSpjRevisi =
            document.getElementById(
                'hiddenKodeSpjRevisi'
            );


        const hiddenKodeSpjSetujui =
            document.getElementById(
                'hiddenKodeSpjSetujui'
            );


        function syncKodeSpj() {

            const val =
                inputKodeSpj
                    ? inputKodeSpj.value
                    : '';


            if (hiddenKodeSpjRevisi) {

                hiddenKodeSpjRevisi.value = val;

            }


            if (hiddenKodeSpjSetujui) {

                hiddenKodeSpjSetujui.value = val;

            }

        }


        if (inputKodeSpj) {

            syncKodeSpj();

            inputKodeSpj.addEventListener(
                'input',
                syncKodeSpj
            );

        }

    }
);

</script>

@endsection