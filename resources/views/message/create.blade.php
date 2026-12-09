@extends('layouts.app')

@section('title', 'Ajukan SPJ - SIPUR')

@section('content')

@php
    $masterKegiatan = $masterKegiatan ?? [];

    $bagianUser = optional(auth()->user()->bagian)->nama
        ?? (is_string(auth()->user()->bagian) ? auth()->user()->bagian : '-');

    // SESUAIKAN: daftar dokumen per baris Uraian Belanja, dikelompokkan per kategori.
    // Diambil dari config/spj_dokumen.php via controller. Bentuk yang dipakai:
    // [ { kategori: 'DOKUMEN TRANSAKSI', items: [ { key, nama, deskripsi, wajib }, ... ] }, ... ]
    $daftarDokumenUraian = $daftarDokumenUraian ?? [];

    $tidakAdaKegiatan = count($masterKegiatan) === 0;
@endphp

<style>

    .spj-create-wrapper {
        padding: 28px 30px 40px;
        max-width: 1300px;
        margin: 0 auto;
        width: 100%;
    }

    body:has(.spj-create-wrapper) .container {
        max-width: 100% !important;
        width: 100%;
    }

    .spj-create-card {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 5px 25px rgba(0,0,0,.06);
        overflow: hidden;
        margin-bottom: 22px;
    }

    .spj-section-header {
        padding: 18px 22px;
        border-bottom: 1px solid #edf0f3;
    }

    .spj-section-title {
        margin: 0;
        font-size: 17px;
        font-weight: 700;
        color: #212529;
    }

    .spj-section-subtitle {
        margin: 4px 0 0 44px;
        font-size: 12.5px;
        color: #8a94a6;
    }

    .spj-section-number {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #eef4ff;
        color: #2563eb;
        font-weight: 800;
        margin-right: 10px;
    }

    .spj-section-body {
        padding: 22px;
    }

    .form-label {
        font-weight: 600;
        font-size: 13px;
        margin-bottom: 7px;
    }

    .form-control,
    .form-select {
        min-height: 43px;
        border-radius: 10px;
        border: 1px solid #dfe3e8;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: #86a9ff;
        box-shadow: 0 0 0 .2rem rgba(37,99,235,.08);
    }

    .form-control[readonly] {
        background-color: #f8fafc;
        color: #475569;
    }

    /* =========================================================
       ALERT KEGIATAN KOSONG
    ========================================================= */

    .kegiatan-not-set-alert {
        display: flex;
        gap: 12px;
        align-items: flex-start;
        border: 1px solid #fed7aa;
        background: #fff7ed;
        color: #9a3412;
        border-radius: 14px;
        padding: 16px 18px;
        font-size: 13.5px;
        margin-bottom: 4px;
    }

    .kegiatan-not-set-alert i {
        margin-top: 2px;
    }

    /* =========================================================
       KEGIATAN
    ========================================================= */

    .kegiatan-blocks-list {
        display: flex;
        flex-direction: column;
        gap: 18px;
    }

    .kegiatan-block {
        border: 1px solid #e3e8f0;
        border-radius: 13px;
        padding: 16px;
        background: #fbfcff;
    }

    .kegiatan-block-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 12px;
    }

    .kegiatan-block-head-left {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .kegiatan-block-number {
        width: 26px;
        height: 26px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #2563eb;
        color: #fff;
        font-size: 11px;
        font-weight: 800;
    }

    .kegiatan-block-title {
        font-size: 11px;
        font-weight: 800;
        color: #8a94a6;
        text-transform: uppercase;
        letter-spacing: .35px;
    }

    .btn-add-kegiatan {
        border-radius: 10px;
        border: 1px dashed #b7c6ea;
        color: #2563eb;
        font-size: 12.5px;
        font-weight: 700;
        background: #fbfcff;
    }

    .btn-add-kegiatan:hover {
        background: #eef4ff;
        color: #2563eb;
    }

    .btn-add-kegiatan:disabled,
    .btn-add-more:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    .kegiatan-empty-state {
        text-align: center;
        color: #8a94a6;
        font-size: 13px;
        padding: 25px;
        border: 1px dashed #d7dee9;
        border-radius: 14px;
    }

    /* =========================================================
       SUB KEGIATAN
    ========================================================= */

    .sub-kegiatan-wrap {
        border-left: 3px solid #dbe7ff;
        margin-left: 10px;
        padding: 16px 0 0 20px;
        margin-top: 6px;
    }

    .sub-list-label {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        color: #49566b;
        font-size: 13px;
        margin-bottom: 12px;
    }

    .sub-list-label-left {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .sub-list-count {
        min-width: 24px;
        height: 24px;
        padding: 0 7px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #eef4ff;
        color: #2563eb;
        font-size: 11px;
        font-weight: 800;
    }

    .sub-card-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .sub-card {
        border: 1px solid #e6e9ee;
        border-radius: 14px;
        padding: 16px;
        background: #fff;
    }

    .sub-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 14px;
    }

    .sub-card-number {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        border-radius: 8px;
        background: #eef4ff;
        color: #2563eb;
        font-size: 11px;
        font-weight: 800;
    }

    .sub-card-row {
        display: grid;
        gap: 12px;
        margin-bottom: 12px;
    }

    .sub-card-row:last-child {
        margin-bottom: 0;
    }

    .sub-card-row.row-kode-nama {
        grid-template-columns: minmax(140px, .9fr) 2fr;
    }

    .sub-card-row.row-single {
        grid-template-columns: 1fr;
    }

    .kegiatan-select-note {
        font-size: 12px;
        color: #c2410c;
        margin-top: 6px;
        display: block;
    }

    .bagian-locked-hint {
        font-size: 11.5px;
        color: #8a94a6;
        margin-top: 6px;
    }

    .sub-card small.form-label {
        display: block;
    }

    /* =========================================================
       SISA PAGU
    ========================================================= */

    .sisa-pagu-info {
        display: none;
        margin-top: 8px;
        padding: 9px 12px;
        border-radius: 10px;
        font-size: 12px;
        font-weight: 600;
    }

    .sisa-pagu-info.is-visible {
        display: block;
    }

    .sisa-pagu-info.is-ok {
        background: #f0fdf4;
        color: #16a34a;
        border: 1px solid #bbf7d0;
    }

    .sisa-pagu-info.is-warning {
        background: #fff7ed;
        color: #c2410c;
        border: 1px solid #fed7aa;
    }

    .sisa-pagu-info.is-unset {
        background: #f8fafc;
        color: #64748b;
        border: 1px solid #e2e8f0;
    }

    .rp-group {
        display: flex;
        align-items: stretch;
    }

    .rp-prefix {
        display: flex;
        align-items: center;
        padding: 0 9px;
        border: 1px solid #dfe3e8;
        border-right: 0;
        border-radius: 8px 0 0 8px;
        background: #f8fafc;
        color: #64748b;
        font-size: 11px;
        font-weight: 800;
    }

    .rp-group .form-control {
        border-radius: 0 8px 8px 0;
        text-align: right;
    }

    .btn-add {
        border-radius: 9px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .btn-add-more {
        border-radius: 10px;
        border: 1px dashed #b7c6ea;
        color: #2563eb;
        font-size: 12.5px;
        font-weight: 700;
        background: #fbfcff;
        margin-top: 12px;
    }

    .btn-add-more:hover {
        background: #eef4ff;
        color: #2563eb;
    }

    .btn-delete {
        width: 34px;
        height: 34px;
        padding: 0;
        border-radius: 8px;
    }

    @media (max-width: 620px) {
        .sub-card-row.row-kode-nama {
            grid-template-columns: 1fr;
        }
    }

    /* =========================================================
       URAIAN BELANJA (IMPORT EXCEL)
    ========================================================= */

    .uraian-belanja-block {
        border-top: 1px dashed #e6e9ee;
        padding-top: 14px;
        margin-top: 4px;
    }

    .uraian-belanja-block .btn-import-excel {
        border-radius: 9px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .uraian-belanja-status {
        min-height: 16px;
        margin-bottom: 8px;
    }

    .uraian-belanja-status.is-error {
        color: #dc2626 !important;
    }

    .uraian-belanja-status.is-success {
        color: #16a34a !important;
    }

    /* ---- Tabel uraian belanja: tampilan mengikuti prototype ---- */

    .uraian-belanja-table-wrap {
        border: 1px solid #e6e9ee;
        border-radius: 12px;
        overflow-x: auto;
        overflow-y: hidden;
    }

    table.ub-table {
        width: 100%;
        min-width: 1120px;
        table-layout: fixed;
        font-size: 13px;
        border-collapse: collapse;
        margin-bottom: 0;
    }

    table.ub-table th {
        background: #f1f4f9;
        font-size: 12px;
        font-weight: 600;
        text-transform: none;
        letter-spacing: normal;
        color: #6b7686;
        text-align: left;
        padding: 10px 12px;
        border-bottom: 1px solid #e6e9ee;
        white-space: normal;
        word-break: break-word;
    }

    table.ub-table td {
        padding: 8px 10px;
        border-bottom: 1px solid #eef1f5;
        vertical-align: middle;
    }

    /* Lebar tiap kolom supaya Kode Rekening, Uraian dan Anggaran
       tidak terpotong. Urutan kolom: Kode Rekening, Uraian, Anggaran,
       Realisasi Sebelumnya, Realisasi Periode Ini, Sisa Anggaran,
       Dokumen & Hapus. */
    table.ub-table th:nth-child(1),
    table.ub-table td:nth-child(1) {
        width: 150px;
    }

    table.ub-table th:nth-child(2),
    table.ub-table td:nth-child(2) {
        width: 260px;
    }

    table.ub-table th:nth-child(3),
    table.ub-table td:nth-child(3),
    table.ub-table th:nth-child(4),
    table.ub-table td:nth-child(4),
    table.ub-table th:nth-child(5),
    table.ub-table td:nth-child(5),
    table.ub-table th:nth-child(6),
    table.ub-table td:nth-child(6) {
        width: 155px;
    }

    table.ub-table th:nth-child(7),
    table.ub-table td:nth-child(7) {
        width: 130px;
    }

    table.ub-table tr:last-child td {
        border-bottom: 0;
    }

    table.ub-table th.text-end,
    table.ub-table td.text-end {
        text-align: right;
    }

    table.ub-table th.text-center,
    table.ub-table td.text-center {
        text-align: center;
    }

    .ub-input {
        width: 100%;
        min-height: 34px;
        font-size: 12.5px;
        border-radius: 8px;
        border: 1px solid #dfe3e8;
        padding: 6px 10px;
        background: #fff;
        color: #212529;
        box-sizing: border-box;
    }

    .ub-input:focus {
        outline: none;
        border-color: #86a9ff;
        box-shadow: 0 0 0 .15rem rgba(37,99,235,.08);
    }

    .ub-input.text-end {
        text-align: right;
    }

    .ub-input[readonly] {
        background: #f8fafc;
        color: #64748b;
    }

    .uraian-belanja-empty {
        font-size: 12px;
        color: #8a94a6;
        border: 1px dashed #d7dee9;
        border-radius: 10px;
        padding: 14px;
        text-align: center;
    }

    .uraian-belanja-total-hint {
        font-size: 11.5px;
        color: #2563eb;
        margin-top: 6px;
    }

    /* =========================================================
       DOKUMEN PER BARIS URAIAN BELANJA (BADGE + MODAL)
    ========================================================= */

    .uraian-dokumen-hapus-cell {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .uraian-dokumen-badge {
        position: relative;
        width: 30px;
        height: 30px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #f1f5f9;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
    }

    .uraian-dokumen-badge svg {
        width: 15px;
        height: 15px;
        stroke: #64748b;
    }

    .uraian-dokumen-badge .uraian-dokumen-count {
        position: absolute;
        top: -8px;
        right: -8px;
        min-width: 20px;
        height: 16px;
        padding: 0 3px;
        border-radius: 999px;
        font-size: 9.5px;
        font-weight: 800;
        line-height: 16px;
        text-align: center;
        background: #f1f5f9;
        color: #64748b;
        border: 1px solid #e2e8f0;
    }

    .uraian-dokumen-badge.is-partial .uraian-dokumen-count {
        background: #fff7ed;
        color: #c2410c;
        border-color: #fed7aa;
    }

    .uraian-dokumen-badge.is-complete .uraian-dokumen-count {
        background: #dcfce7;
        color: #16a34a;
        border-color: #86efac;
    }

    .btn-hapus-uraian-row {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        border: none;
        background: #ef4444;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
    }

    .btn-hapus-uraian-row svg {
        width: 14px;
        height: 14px;
        stroke: #fff;
    }

    .uraian-dokumen-modal {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, .45);
        z-index: 1080;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .uraian-dokumen-modal.is-open {
        display: flex;
    }

    .uraian-dokumen-modal-box {
        background: #fff;
        border-radius: 16px;
        width: min(640px, calc(100vw - 40px));
        max-height: min(85vh, 720px);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        box-shadow: 0 20px 45px rgba(15, 23, 42, .18);
    }

    .uraian-dokumen-modal-head {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        padding: 18px 20px;
        border-bottom: 1px solid #edf0f3;
    }

    .uraian-dokumen-modal-title {
        font-weight: 800;
        font-size: 16px;
    }

    .uraian-dokumen-modal-subtitle {
        font-size: 12px;
        color: #8a94a6;
        margin-top: 2px;
    }

    .uraian-dokumen-modal-body {
        padding: 16px 20px;
        overflow-y: auto;
    }

    .uraian-dokumen-modal-foot {
        padding: 14px 20px;
        border-top: 1px solid #edf0f3;
        display: flex;
        justify-content: flex-end;
    }

    .dokumen-modal-empty {
        text-align: center;
        padding: 40px 20px;
        color: #8a94a6;
    }

    .dokumen-modal-empty i.fa-folder-open {
        font-size: 26px;
        color: #cbd5e1;
        margin-bottom: 12px;
        display: inline-block;
    }

    .dokumen-modal-empty-title {
        font-weight: 700;
        font-size: 14px;
        color: #475569;
        margin-bottom: 6px;
    }

    .dokumen-modal-empty-text {
        font-size: 12.5px;
        line-height: 1.6;
        max-width: 420px;
        margin: 0 auto;
    }

    .dokumen-modal-empty-text code {
        background: #f1f5f9;
        border-radius: 4px;
        padding: 1px 5px;
        color: #c2410c;
        font-size: 11.5px;
    }

    .dokumen-category {
        overflow: hidden;
        border: 1px solid #e9edf2;
        border-radius: 14px;
        margin-bottom: 16px;
    }

    .dokumen-category:last-child {
        margin-bottom: 0;
    }

    .dokumen-category-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 15px;
        background: #f8fafc;
        border-bottom: 1px solid #e9edf2;
    }

    .dokumen-category-title {
        font-size: 12px;
        font-weight: 800;
        color: #475569;
        letter-spacing: .35px;
    }

    .dokumen-category-count {
        font-size: 12px;
        font-weight: 700;
        color: #64748b;
    }

    .dokumen-user-row {
        display: flex;
        align-items: center;
        gap: 13px;
        padding: 14px 15px;
        border-bottom: 1px solid #f0f2f5;
        background: #fff;
    }

    .dokumen-user-row:last-child {
        border-bottom: 0;
    }

    .dokumen-user-check-wrap {
        flex: 0 0 22px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .dokumen-user-check {
        width: 19px;
        height: 19px;
        cursor: pointer;
        accent-color: #2563eb;
    }

    .dokumen-user-info {
        min-width: 0;
        flex: 1;
    }

    .dokumen-user-name {
        font-size: 13.5px;
        font-weight: 700;
        color: #263238;
    }

    .dokumen-user-description {
        margin-top: 3px;
        font-size: 11.5px;
        line-height: 1.45;
        color: #8a94a6;
    }

    .dokumen-user-status {
        min-width: 58px;
        padding: 5px 9px;
        border-radius: 999px;
        text-align: center;
        font-size: 11px;
        font-weight: 700;
        background: #f1f5f9;
        color: #64748b;
    }

    .dokumen-user-status.is-ada {
        background: #ecfdf5;
        color: #047857;
    }

    .dokumen-user-status.is-belum {
        background: #fff7ed;
        color: #c2410c;
    }

    .dokumen-wajib-badge {
        display: inline-flex;
        align-items: center;
        margin-left: 7px;
        padding: 2px 7px;
        border-radius: 999px;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .3px;
        background: #fee2e2;
        color: #dc2626;
        border: 1px solid #fecaca;
        vertical-align: middle;
    }

    .dokumen-qty-stepper {
        display: flex;
        align-items: center;
        gap: 6px;
        flex: 0 0 auto;
    }

    .dokumen-qty-stepper button {
        width: 24px;
        height: 24px;
        border-radius: 6px;
        border: 1px solid #dfe3e8;
        background: #fff;
        font-weight: 700;
        line-height: 1;
    }

    .dokumen-qty-value {
        min-width: 16px;
        text-align: center;
        font-size: 12.5px;
        font-weight: 700;
    }

    .dokumen-summary-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 6px 12px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 800;
        background: #fff7ed;
        color: #c2410c;
        border: 1px solid #fed7aa;
        white-space: nowrap;
    }

    .dokumen-summary-badge.is-complete {
        background: #dcfce7;
        color: #16a34a;
        border-color: #86efac;
    }

    /* =========================================================
       RINGKASAN ANGGARAN
    ========================================================= */

    .ringkasan-anggaran-label {
        font-size: 11px;
        font-weight: 800;
        color: #8a94a6;
        text-transform: uppercase;
        letter-spacing: .35px;
        margin: 22px 0 10px 0;
        padding-top: 18px;
        border-top: 1px dashed #e6e9ee;
    }

    .total-box {
        border-radius: 13px;
        background: #f8fafc;
        padding: 15px 18px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .total-box strong {
        color: #2563eb;
        font-size: 17px;
    }

    .total-box-group {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
    }

    .total-box-group .total-box {
        flex: 1 1 260px;
        border: 1px solid #dbe7ff;
        background: linear-gradient(135deg, #f8fbff 0%, #eef5ff 100%);
    }

    /* =========================================================
       SUBMIT
    ========================================================= */

    .submit-area {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        padding: 20px 22px;
        border-top: 1px solid #edf0f3;
        background: #fafbfc;
    }

    @media (max-width: 560px) {
        .dokumen-user-row {
            flex-wrap: wrap;
        }
    }

    @media (max-width: 768px) {

        .spj-create-wrapper {
            padding: 18px 12px 30px;
        }

        .spj-section-body {
            padding: 15px;
        }

        .sub-kegiatan-wrap {
            margin-left: 4px;
            padding-left: 14px;
        }

        .submit-area {
            flex-direction: column;
        }

        .submit-area button,
        .submit-area a {
            width: 100%;
        }

        .uraian-belanja-table-wrap {
            overflow-x: auto;
        }

        .uraian-dokumen-modal-box {
            max-height: 92vh;
        }
    }

</style>

<div class="spj-create-wrapper">

    <div class="mb-4">

        <h3 class="fw-bold mb-1">
            Ajukan SPJ
        </h3>

        <p class="text-muted mb-0">
            Isi data SPJ secara manual. Realisasi anggaran diisi pada tahap
            berikutnya setelah SPJ ini disetujui.
        </p>

    </div>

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

            <strong>Data belum dapat disimpan.</strong>

            <ul class="mb-0 mt-2">

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif

    <form
        action="{{ route('spj.store') }}"
        method="POST"
        id="formSpj"
    >

        @csrf

        {{-- =====================================================
             SECTION A - INFORMASI SPJ
        ====================================================== --}}

        <div class="spj-create-card">

            <div class="spj-section-header">

                <span class="spj-section-number">
                    A
                </span>

                <span class="spj-section-title">
                    Informasi SPJ
                </span>

            </div>

            <div class="spj-section-body">

                <div class="row g-3">

                    <div class="col-md-6">

                        <label class="form-label">
                            Tanggal Pengajuan
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="date"
                            name="tanggal_pengajuan"
                            id="tanggalPengajuan"
                            class="form-control"
                            value="{{ old('tanggal_pengajuan', now()->format('Y-m-d')) }}"
                            readonly
                            required
                        >

                        <span class="bagian-locked-hint">
                            Otomatis mengikuti tanggal hari ini saat SPJ diajukan dan tidak dapat diubah.
                            Nilai akhir tetap ditentukan ulang oleh server saat SPJ disimpan.
                        </span>

                    </div>

                    <div class="col-md-6">

                        <label class="form-label">
                            Bagian Pengaju
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            name="bagian"
                            id="bagianPengaju"
                            class="form-control"
                            value="{{ $bagianUser }}"
                            readonly
                            required
                        >

                        <span class="bagian-locked-hint">
                            Otomatis mengikuti bagian akun Anda dan tidak dapat diubah.
                        </span>

                    </div>

                </div>

            </div>

        </div>


        {{-- =====================================================
             SECTION B - KEGIATAN & SUB KEGIATAN
        ====================================================== --}}

        <div class="spj-create-card">

            <div class="spj-section-header">

                <span class="spj-section-number">
                    B
                </span>

                <span class="spj-section-title">
                    Kegiatan &amp; Sub Kegiatan
                </span>

                <p class="spj-section-subtitle">
                    Pilih Kegiatan dan Sub Kegiatan dari Master yang tersedia untuk Bagian Anda.
                    Master tidak dibuat dari halaman ini.
                </p>

            </div>

            <div class="spj-section-body">

                @if($tidakAdaKegiatan)

                    <div class="kegiatan-not-set-alert">

                        <i class="fa fa-triangle-exclamation"></i>

                        <div>

                            <strong>
                                Belum ada Kegiatan/Sub Kegiatan terdaftar untuk Bagian Anda.
                            </strong>

                            <div>
                                Master Kegiatan berasal dari data Excel yang sudah disinkronkan ke database.
                                Jika daftar kosong, hubungi admin untuk memastikan Master Kegiatan
                                untuk Bagian Anda sudah tersedia.
                            </div>

                        </div>

                    </div>

                @else

                    <div class="d-flex justify-content-end mb-3">

                        <button
                            type="button"
                            class="btn btn-primary btn-sm btn-add btn-trigger-tambah-kegiatan"
                        >
                            <i class="fa fa-plus me-1"></i>
                            Tambah Kegiatan
                        </button>

                    </div>

                @endif


                <div
                    class="kegiatan-blocks-list"
                    id="kegiatanBlocksContainer"
                ></div>


                @unless($tidakAdaKegiatan)

                    <button
                        type="button"
                        class="btn btn-add-more btn-add-kegiatan w-100 mt-3 btn-trigger-tambah-kegiatan"
                    >

                        <i class="fa fa-plus me-1"></i>

                        Tambah Kegiatan Lagi

                    </button>

                @endunless


                <div class="ringkasan-anggaran-label">
                    Ringkasan Anggaran
                </div>

                <div class="total-box-group">

                    <div class="total-box">

                        <span class="fw-semibold">
                            Total Pagu Diajukan
                        </span>

                        <strong id="totalDiajukanText">
                            Rp 0
                        </strong>

                    </div>

                </div>

            </div>

        </div>


        {{-- =====================================================
             SUBMIT
        ====================================================== --}}

        <div class="spj-create-card">

            <div class="submit-area">

                <a
                    href="{{ route('spj.index') }}"
                    class="btn btn-light"
                >
                    Batal
                </a>


                <button
                    type="submit"
                    class="btn btn-primary px-4"
                    id="btnSubmitSpj"
                    {{ $tidakAdaKegiatan ? 'disabled' : '' }}
                >

                    <i class="fa fa-paper-plane me-1"></i>

                    Ajukan SPJ

                </button>

            </div>

        </div>


    </form>


    {{-- =====================================================
         MODAL KELENGKAPAN DOKUMEN PER BARIS URAIAN BELANJA
         Satu modal dipakai bersama untuk semua baris; isinya
         dirender ulang tiap kali dibuka sesuai baris yang diklik.
    ====================================================== --}}

    <div class="uraian-dokumen-modal" id="uraianDokumenModal">

        <div class="uraian-dokumen-modal-box">

            <div class="uraian-dokumen-modal-head">

                <div>
                    <div class="uraian-dokumen-modal-title">
                        Kelengkapan Dokumen
                    </div>
                    <div class="uraian-dokumen-modal-subtitle" id="uraianDokumenModalSubtitle">
                        Baris -
                    </div>
                </div>

                <span class="dokumen-summary-badge" id="uraianDokumenModalBadge">
                    0 / 0 Lengkap
                </span>

            </div>

            <div class="uraian-dokumen-modal-body" id="uraianDokumenModalBody"></div>

            <div class="uraian-dokumen-modal-foot">
                <button type="button" class="btn btn-primary" id="btnSelesaiDokumenModal">
                    Selesai
                </button>
            </div>

        </div>

    </div>

</div>


<script>

document.addEventListener('DOMContentLoaded', function () {

    /* =========================================================
       HELPER UMUM
    ========================================================= */

    function escapeHtml(value) {

        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');

    }


    function parseNumber(value) {

        if (
            value === null ||
            value === undefined ||
            value === ''
        ) {
            return 0;
        }

        if (
            typeof value === 'number'
        ) {
            return value;
        }


        let text = String(value)
            .replace(/Rp/gi, '')
            .replace(/\s/g, '')
            .trim();


        if (
            text.includes('.') &&
            text.includes(',')
        ) {

            if (
                text.lastIndexOf(',') >
                text.lastIndexOf('.')
            ) {

                text = text
                    .replace(/\./g, '')
                    .replace(',', '.');

            } else {

                text = text.replace(/,/g, '');

            }

        } else if (
            text.includes(',')
        ) {

            const parts =
                text.split(',');

            if (
                parts.length > 2 ||
                parts[parts.length - 1].length === 3
            ) {

                text =
                    text.replace(/,/g, '');

            } else {

                text =
                    text.replace(',', '.');

            }

        } else if (
            text.includes('.')
        ) {

            const parts =
                text.split('.');

            if (
                parts.length > 2 ||
                parts[parts.length - 1].length === 3
            ) {

                text =
                    text.replace(/\./g, '');

            }

        }


        const result =
            parseFloat(
                text.replace(
                    /[^0-9.-]/g,
                    ''
                )
            );


        return Number.isNaN(result)
            ? 0
            : result;

    }


    function formatRupiah(value) {

        return new Intl.NumberFormat(
            'id-ID',
            {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0
            }
        ).format(
            parseNumber(value)
        );

    }


    /* =========================================================
       TANGGAL PENGAJUAN - DIKUNCI, IKUT HARI INI
       (readonly di HTML sudah mencegah user mengetik/klik ubah;
       blok ini hanya jaga-jaga kalau readonly dilepas lewat devtools,
       validasi final tetap wajib dipaksa di server dengan now().)
    ========================================================= */

    const tanggalPengajuanInput =
        document.getElementById(
            'tanggalPengajuan'
        );

    if (tanggalPengajuanInput) {

        const hariIni =
            new Date()
                .toISOString()
                .slice(0, 10);

        tanggalPengajuanInput.value =
            hariIni;

        tanggalPengajuanInput.addEventListener(
            'keydown',
            function (event) {
                event.preventDefault();
            }
        );

        tanggalPengajuanInput.addEventListener(
            'input',
            function () {
                this.value = hariIni;
            }
        );

    }


    /* =========================================================
       DOKUMEN PER BARIS URAIAN BELANJA (DATA MASTER + TOTAL)
    ========================================================= */

    // SESUAIKAN: pastikan controller mengoper $daftarDokumenUraian
    // dengan bentuk [ { kategori, items: [ { key, nama, deskripsi, wajib }, ... ] }, ... ]
    const daftarDokumenUraian =
        @json($daftarDokumenUraian ?? []);

    const TOTAL_ITEM_DOKUMEN =
        daftarDokumenUraian.reduce(
            (sum, grup) => sum + (grup.items?.length || 0),
            0
        );


    /* =========================================================
       IKON SVG (dokumen & hapus) - dipakai di badge dan tombol hapus
    ========================================================= */

    const ICON_DOKUMEN =
        '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>';

    const ICON_HAPUS =
        '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path></svg>';


    /* =========================================================
       BAGIAN B - KEGIATAN & SUB KEGIATAN
    ========================================================= */

    const kegiatanBlocksContainer =
        document.getElementById(
            'kegiatanBlocksContainer'
        );

    const totalDiajukanText =
        document.getElementById(
            'totalDiajukanText'
        );

    const btnSubmitSpj =
        document.getElementById(
            'btnSubmitSpj'
        );

    const masterKegiatan =
        @json($masterKegiatan ?? []);


    let kegiatanBlockIndex = 0;


    function getKegiatanById(id) {

        return masterKegiatan.find(
            item =>
                Number(item.id) ===
                Number(id)
        );

    }


    function getSubById(kegiatan, id) {

        if (
            !kegiatan ||
            !Array.isArray(kegiatan.sub)
        ) {
            return null;
        }

        return kegiatan.sub.find(
            item =>
                Number(item.id) ===
                Number(id)
        );

    }


    function getSelectedKegiatanIds(
        exceptSelect = null
    ) {

        return [
            ...kegiatanBlocksContainer
                .querySelectorAll(
                    '.kegiatan-select'
                )
        ]
        .filter(
            select =>
                select !== exceptSelect
        )
        .map(
            select =>
                Number(select.value)
        )
        .filter(
            id => id > 0
        );

    }


    function populateKegiatanSelect(
        select,
        selectedId = ''
    ) {

        const usedIds =
            getSelectedKegiatanIds(
                select
            );


        select.innerHTML =
            '<option value="">-- Pilih Kegiatan --</option>';


        masterKegiatan.forEach(
            function (kegiatan) {

                const id =
                    Number(kegiatan.id);


                if (
                    usedIds.includes(id) &&
                    id !== Number(selectedId)
                ) {
                    return;
                }


                const option =
                    document.createElement(
                        'option'
                    );


                option.value = id;


                option.textContent =
                    `${kegiatan.kode || ''} - ${kegiatan.nama || ''}`.trim();


                option.dataset.kode =
                    kegiatan.kode || '';


                option.dataset.nama =
                    kegiatan.nama || '';


                select.appendChild(
                    option
                );

            }
        );


        if (
            selectedId !== '' &&
            getKegiatanById(selectedId)
        ) {

            select.value =
                selectedId;

        }

    }


    function refreshKegiatanSelects() {

        const blocks = [
            ...kegiatanBlocksContainer
                .querySelectorAll(
                    '.kegiatan-block'
                )
        ];


        blocks.forEach(
            function (block) {

                const select =
                    block.querySelector(
                        '.kegiatan-select'
                    );

                const selectedId =
                    select.value;


                populateKegiatanSelect(
                    select,
                    selectedId
                );

            }
        );

    }


    function updateKegiatanFields(
        block
    ) {

        const select =
            block.querySelector(
                '.kegiatan-select'
            );

        const hiddenId =
            block.querySelector(
                '.kegiatan-id'
            );

        const kode =
            block.querySelector(
                '.kegiatan-kode'
            );

        const nama =
            block.querySelector(
                '.kegiatan-nama'
            );


        const kegiatan =
            getKegiatanById(
                select.value
            );


        if (!kegiatan) {

            hiddenId.value = '';

            kode.value = '';

            nama.value = '';

            clearAllSubCards(
                block
            );

            return;

        }


        hiddenId.value =
            kegiatan.id;

        kode.value =
            kegiatan.kode || '';

        nama.value =
            kegiatan.nama || '';


        clearAllSubCards(
            block
        );


        tambahSubKegiatan(
            block
        );


        refreshSubSelect(
            block
        );

    }


    function clearAllSubCards(
        block
    ) {

        const list =
            block.querySelector(
                '.sub-card-list'
            );


        list.innerHTML = '';


        block.dataset.subIndex =
            '0';


        updateSubCount(
            block
        );

    }


    function refreshSubSelect(
        block
    ) {

        const kegiatanId =
            block.querySelector(
                '.kegiatan-select'
            ).value;


        const kegiatan =
            getKegiatanById(
                kegiatanId
            );


        block.querySelectorAll(
            '.sub-card'
        ).forEach(
            function (card) {

                const select =
                    card.querySelector(
                        '.sub-select'
                    );

                const hiddenId =
                    card.querySelector(
                        '.sub-kegiatan-id'
                    );

                const kode =
                    card.querySelector(
                        '.sub-kode'
                    );

                const nama =
                    card.querySelector(
                        '.sub-nama'
                    );

                const sisaInfo =
                    card.querySelector(
                        '.sisa-pagu-info'
                    );


                const selectedId =
                    hiddenId.value ||
                    select.value;


                select.innerHTML =
                    '<option value="">-- Pilih Sub Kegiatan --</option>';


                if (!kegiatan) {

                    hiddenId.value = '';

                    kode.value = '';

                    nama.value = '';

                    sisaInfo.textContent = '';

                    return;

                }


                const usedSubIds = [
                    ...block.querySelectorAll(
                        '.sub-select'
                    )
                ]
                .filter(
                    item =>
                        item !== select
                )
                .map(
                    item =>
                        Number(item.value)
                )
                .filter(
                    id => id > 0
                );


                (kegiatan.sub || [])
                    .forEach(
                        function (sub) {

                            const id =
                                Number(sub.id);


                            if (
                                usedSubIds.includes(id) &&
                                id !== Number(selectedId)
                            ) {
                                return;
                            }


                            const option =
                                document.createElement(
                                    'option'
                                );


                            option.value =
                                id;


                            option.textContent =
                                `${sub.kode || ''} - ${sub.nama || ''}`.trim();


                            option.dataset.kode =
                                sub.kode || '';


                            option.dataset.nama =
                                sub.nama || '';


                            option.dataset.pagu =
                                sub.pagu_anggaran ?? 0;


                            option.dataset.sisa =
                                sub.sisa_pagu ?? '';


                            select.appendChild(
                                option
                            );

                        }
                    );


                if (
                    selectedId &&
                    getSubById(
                        kegiatan,
                        selectedId
                    )
                ) {

                    select.value =
                        selectedId;


                    applySubSelection(
                        card
                    );

                }

            }
        );

    }


    function applySubSelection(
        card
    ) {

        const block =
            card.closest(
                '.kegiatan-block'
            );


        const kegiatan =
            getKegiatanById(
                block.querySelector(
                    '.kegiatan-select'
                ).value
            );


        const select =
            card.querySelector(
                '.sub-select'
            );

        const hiddenId =
            card.querySelector(
                '.sub-kegiatan-id'
            );

        const kode =
            card.querySelector(
                '.sub-kode'
            );

        const nama =
            card.querySelector(
                '.sub-nama'
            );

        const sisaInfo =
            card.querySelector(
                '.sisa-pagu-info'
            );


        const sub =
            getSubById(
                kegiatan,
                select.value
            );


        if (!sub) {

            hiddenId.value = '';

            kode.value = '';

            nama.value = '';

            sisaInfo.textContent = '';

            return;

        }


        hiddenId.value =
            sub.id;

        kode.value =
            sub.kode || '';

        nama.value =
            sub.nama || '';


        if (
            sub.sisa_pagu !== null &&
            sub.sisa_pagu !== undefined &&
            sub.sisa_pagu !== ''
        ) {

            sisaInfo.textContent =
                `Sisa pagu: ${formatRupiah(sub.sisa_pagu)}`;

        } else if (
            Number(sub.pagu_anggaran || 0) > 0
        ) {

            sisaInfo.textContent =
                `Pagu: ${formatRupiah(sub.pagu_anggaran)}`;

        } else {

            sisaInfo.textContent =
                'Pagu master belum diisi.';

        }

    }


    /* =========================================================
       URAIAN BELANJA (IMPORT EXCEL) - per Sub Kegiatan
    ========================================================= */

    // SEMUA kolom hasil import tetap editable.
    // Excel hanya mengisi nilai awal; setelah masuk tabel, user masih
    // boleh mengubah kode, uraian, dan seluruh nominal.
    const KOLOM_URAIAN = [
        { key: 'kode_rekening', label: 'Kode Rekening', editable: true, numeric: false, computed: false },
        { key: 'uraian', label: 'Uraian', editable: true, numeric: false, computed: false },
        { key: 'anggaran', label: 'Anggaran', editable: true, numeric: true, computed: false },
        { key: 'akumulasi_spd_sebelumnya', label: 'Realisasi SPJ Sebelumnya', editable: true, numeric: true, computed: false },
        { key: 'jumlah_spd_periode_ini', label: 'Realisasi SPJ Periode Ini', editable: true, numeric: true, computed: false },
        { key: 'sisa_anggaran', label: 'Sisa Anggaran', editable: true, numeric: true, computed: false },
    ];


    function renderUraianBelanjaEmpty(card) {

        const tbody =
            card.querySelector(
                '.uraian-belanja-tbody'
            );

        const wrap =
            card.querySelector(
                '.uraian-belanja-table-wrap'
            );

        const emptyEl =
            card.querySelector(
                '.uraian-belanja-empty'
            );

        tbody.innerHTML = '';

        wrap.classList.add('d-none');

        if (emptyEl) {

            emptyEl.classList.remove(
                'd-none'
            );

        }

    }


    function reindexUraianBelanja(card) {

        const block =
            card.closest(
                '.kegiatan-block'
            );

        const kIndex =
            block.dataset.kIndex;

        const sIndex =
            card.dataset.subIndex;


        card.querySelectorAll(
            '.uraian-belanja-tbody tr'
        ).forEach(
            function (tr, uIndex) {

                const base =
                    `kegiatans[${kIndex}][sub_kegiatans][${sIndex}][uraian_belanja][${uIndex}]`;


                KOLOM_URAIAN.forEach(
                    function (kolom) {

                        const input =
                            tr.querySelector(
                                `[data-kolom="${kolom.key}"]`
                            );


                        if (input) {

                            input.name =
                                `${base}[${kolom.key}]`;

                        }

                    }
                );


                const dokumenInput =
                    tr.querySelector(
                        '.uraian-dokumen-json'
                    );


                if (dokumenInput) {

                    dokumenInput.name =
                        `${base}[dokumen_json]`;

                }

            }
        );

    }


    function updatePaguDariUraian(card) {

        const totalAnggaran = [
            ...card.querySelectorAll(
                '.uraian-belanja-tbody tr'
            )
        ]
        .reduce(
            function (sum, tr) {

                const input =
                    tr.querySelector(
                        '[data-kolom="anggaran"]'
                    );


                return sum + parseNumber(
                    input ? input.value : 0
                );

            },
            0
        );


        const paguInput =
            card.querySelector(
                '.sub-diajukan'
            );

        const hint =
            card.querySelector(
                '.uraian-belanja-total-hint'
            );


        if (paguInput) {

            paguInput.value =
                totalAnggaran;

        }


        if (hint) {

            hint.textContent =
                totalAnggaran > 0
                    ? `Pagu Diajukan otomatis mengikuti total kolom Anggaran (${formatRupiah(totalAnggaran)}). Bisa diedit manual bila perlu.`
                    : '';

        }


        tandaiSisaAnggaranMinus(
            card
        );


        updateTotal();

    }


    function tandaiSisaAnggaranMinus(card) {

        card.querySelectorAll(
            '.uraian-belanja-tbody tr'
        ).forEach(
            function (tr) {

                const input =
                    tr.querySelector(
                        '[data-kolom="sisa_anggaran"]'
                    );


                if (!input) {
                    return;
                }


                const minus =
                    parseNumber(input.value) < 0;


                input.classList.toggle(
                    'text-danger',
                    minus
                );


                input.classList.toggle(
                    'fw-bold',
                    minus
                );

            }
        );

    }


    function buatBarisUraianKosong() {

        return {
            kode_rekening: '',
            uraian: '',
            anggaran: '',
            akumulasi_spd_sebelumnya: '',
            jumlah_spd_periode_ini: '',
            sisa_anggaran: '',
            dokumen_json: '{}',
        };

    }


    function renderUraianBelanja(card, rows) {

        const tbody =
            card.querySelector(
                '.uraian-belanja-tbody'
            );

        const wrap =
            card.querySelector(
                '.uraian-belanja-table-wrap'
            );

        const emptyEl =
            card.querySelector(
                '.uraian-belanja-empty'
            );

        tbody.innerHTML = '';


        if (
            !Array.isArray(rows) ||
            rows.length === 0
        ) {

            renderUraianBelanjaEmpty(
                card
            );

            return;

        }


        rows.forEach(
            function (row) {

                tambahBarisUraian(
                    card,
                    row,
                    false
                );

            }
        );


        wrap.classList.remove('d-none');

        if (emptyEl) {

            emptyEl.classList.add(
                'd-none'
            );

        }


        reindexUraianBelanja(
            card
        );


        updatePaguDariUraian(
            card
        );

    }


    function tambahBarisUraian(
        card,
        data = {},
        reindex = true
    ) {

        const rowData = {
            ...buatBarisUraianKosong(),
            ...data
        };


        const tbody =
            card.querySelector(
                '.uraian-belanja-tbody'
            );

        const wrap =
            card.querySelector(
                '.uraian-belanja-table-wrap'
            );

        const emptyEl =
            card.querySelector(
                '.uraian-belanja-empty'
            );

        const tr =
            document.createElement(
                'tr'
            );


        const tds =
            KOLOM_URAIAN.map(
                function (kolom) {

                    const alignClass =
                        kolom.numeric
                            ? 'text-end'
                            : '';


                    const readonlyAttr =
                        kolom.computed
                            ? 'readonly tabindex="-1"'
                            : '';


                    return `
                        <td>
                            <input
                                type="text"
                                class="ub-input ${alignClass}"
                                data-kolom="${kolom.key}"
                                value="${escapeHtml(rowData[kolom.key])}"
                                ${readonlyAttr}
                            >
                        </td>
                    `;

                }
            ).join('');


        const dokumenStateAwal =
            rowData.dokumen_json
                ? (
                    typeof rowData.dokumen_json === 'string'
                        ? rowData.dokumen_json
                        : JSON.stringify(rowData.dokumen_json)
                )
                : '{}';


        tr.innerHTML =
            tds +
            `
                <td class="text-center">

                    <div class="uraian-dokumen-hapus-cell">

                        <button
                            type="button"
                            class="uraian-dokumen-badge is-empty btn-buka-dokumen-row"
                            title="Kelengkapan dokumen baris ini"
                        >
                            ${ICON_DOKUMEN}
                            <span class="uraian-dokumen-count">0/${TOTAL_ITEM_DOKUMEN}</span>
                        </button>

                        <button type="button" class="btn-hapus-uraian-row" title="Hapus baris">
                            ${ICON_HAPUS}
                        </button>

                    </div>

                    <input
                        type="hidden"
                        class="uraian-dokumen-json"
                        data-kolom="dokumen_json"
                        value="${escapeHtml(dokumenStateAwal)}"
                    >

                </td>
            `;


        tbody.appendChild(
            tr
        );


        perbaruiBadgeDokumenRow(
            tr,
            JSON.parse(dokumenStateAwal || '{}')
        );


        wrap.classList.remove(
            'd-none'
        );

        if (emptyEl) {

            emptyEl.classList.add(
                'd-none'
            );

        }


        if (reindex) {

            reindexUraianBelanja(
                card
            );


            updatePaguDariUraian(
                card
            );

        }

    }


    function setUraianStatus(
        card,
        message,
        type = 'muted'
    ) {

        const statusEl =
            card.querySelector(
                '.uraian-belanja-status'
            );


        if (!statusEl) {
            return;
        }


        statusEl.textContent =
            message || '';


        statusEl.classList.remove(
            'is-error',
            'is-success'
        );


        if (type === 'error') {

            statusEl.classList.add(
                'is-error'
            );

        } else if (type === 'success') {

            statusEl.classList.add(
                'is-success'
            );

        }

    }


    function importUraianDariExcel(
        card,
        file
    ) {

        const block =
            card.closest('.kegiatan-block');

        const kegiatanId =
            block?.querySelector('.kegiatan-id')?.value || '';

        const subKegiatanId =
            card.querySelector('.sub-kegiatan-id')?.value || '';

        const kodeKegiatan =
            block?.querySelector('.kegiatan-kode')?.value || '';

        const namaKegiatan =
            block?.querySelector('.kegiatan-nama')?.value || '';

        const kodeSub =
            card.querySelector('.sub-kode')?.value || '';

        const namaSub =
            card.querySelector('.sub-nama')?.value || '';

        if (!kegiatanId || !kodeKegiatan || !namaKegiatan) {
            alert('Pilih Kegiatan terlebih dahulu sebelum import Excel.');
            return;
        }

        if (!subKegiatanId || !kodeSub || !namaSub) {
            alert('Pilih Sub Kegiatan terlebih dahulu sebelum import Excel.');
            return;
        }

        const btnImport =
            card.querySelector('.btn-import-excel');

        const formData = new FormData();

        formData.append('file', file);
        formData.append('kegiatan_id', kegiatanId);
        formData.append('sub_kegiatan_id', subKegiatanId);
        formData.append('kode_kegiatan', kodeKegiatan);
        formData.append('nama_kegiatan', namaKegiatan);
        formData.append('kode_sub_kegiatan', kodeSub);
        formData.append('nama_sub_kegiatan', namaSub);

        if (btnImport) {
            btnImport.disabled = true;
        }

        setUraianStatus(
            card,
            'Membaca Excel dan mencari data belanja untuk Sub Kegiatan yang dipilih...'
        );

        fetch(
            "{{ route('spj.import-uraian-excel') }}",
            {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: formData
            }
        )
        .then(function (res) {
            return res.json().then(function (json) {
                if (!res.ok) {
                    throw new Error(
                        (json && json.message) ||
                        'Import Excel gagal.'
                    );
                }
                return json;
            });
        })
        .then(function (json) {
            if (!json || !json.success) {
                setUraianStatus(
                    card,
                    (json && json.message) || 'Data belanja yang sesuai tidak ditemukan di Excel.',
                    'error'
                );
                return;
            }

            renderUraianBelanja(card, json.data || []);

            const jumlah = Array.isArray(json.data)
                ? json.data.length
                : 0;

            setUraianStatus(
                card,
                `${jumlah} baris uraian belanja berhasil diambil dari Excel. Semua kolom masih dapat diedit.`,
                'success'
            );
        })
        .catch(function (error) {
            setUraianStatus(
                card,
                error.message || 'Terjadi kesalahan saat membaca Excel.',
                'error'
            );
        })
        .finally(function () {
            if (btnImport) {
                btnImport.disabled = false;
            }
        });
    }


    function tambahSubKegiatan(
        block,
        data = {}
    ) {

        const kIndex =
            block.dataset.kIndex;


        const sIndex =
            Number(
                block.dataset.subIndex || 0
            );


        block.dataset.subIndex =
            String(
                sIndex + 1
            );


        const card =
            document.createElement(
                'div'
            );


        card.className =
            'sub-card';


        card.dataset.subIndex =
            sIndex;


        const theadCols =
            KOLOM_URAIAN.map(
                function (kolom) {

                    const alignClass =
                        kolom.numeric
                            ? 'text-end'
                            : '';

                    return `<th class="${alignClass}">${escapeHtml(kolom.label)}</th>`;

                }
            ).join('') +
            '<th class="text-center">Dokumen &amp; Hapus</th>';


        card.innerHTML = `

            <div class="sub-card-head">

                <span class="sub-card-number"></span>

                <button
                    type="button"
                    class="btn btn-outline-danger btn-delete btn-hapus-sub"
                    title="Hapus Sub Kegiatan"
                >
                    <i class="fa fa-trash"></i>
                </button>

            </div>


            <div class="sub-card-row row-single">

                <div>

                    <small class="form-label">
                        Pilih Sub Kegiatan
                        <span class="text-danger">*</span>
                    </small>

                    <select
                        class="form-select sub-select"
                        required
                    >

                        <option value="">
                            -- Pilih Sub Kegiatan --
                        </option>

                    </select>


                    <input
                        type="hidden"
                        name="kegiatans[${kIndex}][sub_kegiatans][${sIndex}][sub_kegiatan_id]"
                        class="sub-kegiatan-id"
                        value=""
                    >


                    <div class="sisa-pagu-info"></div>

                </div>

            </div>


            <div class="sub-card-row row-kode-nama">

                <div>

                    <small class="form-label">
                        Kode Sub Kegiatan
                    </small>

                    <input
                        type="text"
                        name="kegiatans[${kIndex}][sub_kegiatans][${sIndex}][kode]"
                        class="form-control sub-kode"
                        readonly
                    >

                </div>


                <div>

                    <small class="form-label">
                        Nama Sub Kegiatan
                    </small>

                    <input
                        type="text"
                        name="kegiatans[${kIndex}][sub_kegiatans][${sIndex}][nama]"
                        class="form-control sub-nama"
                        readonly
                    >

                </div>

            </div>


            <div class="sub-card-row row-single">

                <div>

                    <small class="form-label">
                        Pagu Diajukan
                        <span class="text-danger">*</span>
                    </small>


                    <div class="rp-group">

                        <span class="rp-prefix">
                            Rp
                        </span>

                        <input
                            type="text"
                            inputmode="numeric"
                            name="kegiatans[${kIndex}][sub_kegiatans][${sIndex}][anggaran_diajukan]"
                            class="form-control sub-diajukan"
                            value="${escapeHtml(data.anggaran_diajukan || '')}"
                            placeholder="0"
                            required
                        >

                    </div>


                    <div class="uraian-belanja-total-hint"></div>

                </div>

            </div>


            <div class="sub-card-row row-single uraian-belanja-block">

                <div>

                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">

                        <small class="form-label mb-0">
                            Uraian Belanja
                        </small>

                        <div class="d-flex align-items-center gap-2">

                            <input
                                type="file"
                                class="d-none input-excel-uraian"
                                accept=".xlsx,.xls,.csv"
                            >

                            <button
                                type="button"
                                class="btn btn-outline-primary btn-sm btn-import-excel"
                            >
                                <i class="fa fa-file-import me-1"></i>
                                Import Excel Belanja
                            </button>

                            <button
                                type="button"
                                class="btn btn-outline-secondary btn-sm btn-tambah-baris-uraian"
                            >
                                <i class="fa fa-plus me-1"></i>
                                Baris
                            </button>

                        </div>

                    </div>


                    <div class="uraian-belanja-status text-muted small"></div>


                    <div class="uraian-belanja-empty">
                        Belum ada uraian belanja. Klik "Import Excel Belanja" atau "Baris" untuk menambahkan.
                    </div>


                    <div class="table-responsive uraian-belanja-table-wrap d-none">

                        <table class="ub-table mb-0">

                            <thead>
                                <tr>${theadCols}</tr>
                            </thead>

                            <tbody class="uraian-belanja-tbody"></tbody>

                        </table>

                    </div>

                </div>

            </div>

        `;


        block.querySelector(
            '.sub-card-list'
        ).appendChild(
            card
        );


        const subSelect =
            card.querySelector(
                '.sub-select'
            );


        const oldSubId =
            data.sub_kegiatan_id ||
            data.id ||
            '';


        if (oldSubId) {

            card.querySelector(
                '.sub-kegiatan-id'
            ).value =
                oldSubId;

        }


        refreshSubSelect(
            block
        );


        if (oldSubId) {

            subSelect.value =
                oldSubId;


            applySubSelection(
                card
            );

        }


        // Restore uraian belanja dari old() kalau ada (mis. setelah validasi gagal)
        const oldUraian =
            Array.isArray(
                data.uraian_belanja
            )
                ? data.uraian_belanja
                : [];


        if (
            oldUraian.length > 0
        ) {

            renderUraianBelanja(
                card,
                oldUraian
            );

        } else {

            renderUraianBelanjaEmpty(
                card
            );

        }


        updateSubCount(
            block
        );


        updateTotal();

    }


    function updateSubCount(
        block
    ) {

        const count =
            block.querySelectorAll(
                '.sub-card'
            ).length;


        const badge =
            block.querySelector(
                '.sub-list-count'
            );


        if (badge) {

            badge.textContent =
                count;

        }

    }


    function tambahKegiatanBlock(
        data = {}
    ) {

        const kIndex =
            kegiatanBlockIndex++;


        const block =
            document.createElement(
                'div'
            );


        block.className =
            'kegiatan-block';


        block.dataset.kIndex =
            kIndex;


        block.dataset.subIndex =
            '0';


        block.innerHTML = `

            <div class="kegiatan-block-head">

                <div class="kegiatan-block-head-left">

                    <span class="kegiatan-block-number"></span>

                    <span class="kegiatan-block-title">
                        Kegiatan
                    </span>

                </div>


                <button
                    type="button"
                    class="btn btn-outline-danger btn-delete btn-hapus-kegiatan"
                    title="Hapus Kegiatan Ini"
                >

                    <i class="fa fa-trash"></i>

                </button>

            </div>


            <div class="row g-3 mb-2">

                <div class="col-12">

                    <label class="form-label">
                        Pilih Kegiatan
                        <span class="text-danger">*</span>
                    </label>


                    <select
                        class="form-select kegiatan-select"
                        required
                    >

                        <option value="">
                            -- Pilih Kegiatan --
                        </option>

                    </select>


                    <input
                        type="hidden"
                        name="kegiatans[${kIndex}][kegiatan_id]"
                        class="kegiatan-id"
                        value=""
                    >

                </div>


                <div class="col-md-4">

                    <label class="form-label">
                        Kode Kegiatan
                    </label>

                    <input
                        type="text"
                        name="kegiatans[${kIndex}][kode_kegiatan]"
                        class="form-control kegiatan-kode"
                        readonly
                    >

                </div>


                <div class="col-md-8">

                    <label class="form-label">
                        Nama Kegiatan
                    </label>

                    <input
                        type="text"
                        name="kegiatans[${kIndex}][nama_kegiatan]"
                        class="form-control kegiatan-nama"
                        readonly
                    >

                </div>

            </div>


            <div class="sub-kegiatan-wrap">

                <div class="sub-list-label">

                    <div class="sub-list-label-left">

                        <span>
                            Sub Kegiatan dari Kegiatan Ini
                        </span>

                        <span class="sub-list-count">
                            0
                        </span>

                    </div>


                    <button
                        type="button"
                        class="btn btn-primary btn-sm btn-add btn-trigger-tambah-sub"
                    >

                        <i class="fa fa-plus me-1"></i>

                        Tambah Sub Kegiatan

                    </button>

                </div>


                <div class="sub-card-list"></div>


                <button
                    type="button"
                    class="btn btn-add-more w-100 btn-trigger-tambah-sub"
                >

                    <i class="fa fa-plus me-1"></i>

                    Tambah Sub Kegiatan Lagi

                </button>

            </div>

        `;


        kegiatanBlocksContainer.appendChild(
            block
        );


        const kegiatanSelect =
            block.querySelector(
                '.kegiatan-select'
            );


        populateKegiatanSelect(
            kegiatanSelect,
            data.kegiatan_id || ''
        );


        if (data.kegiatan_id) {

            kegiatanSelect.value =
                data.kegiatan_id;


            updateKegiatanFields(
                block
            );


            const oldSubs =
                Array.isArray(
                    data.sub_kegiatans
                )
                    ? data.sub_kegiatans
                    : [];


            clearAllSubCards(
                block
            );


            oldSubs.forEach(
                subData =>
                    tambahSubKegiatan(
                        block,
                        subData
                    )
            );


            if (
                oldSubs.length === 0
            ) {

                tambahSubKegiatan(
                    block
                );

            }

        }


        refreshKegiatanSelects();

        refreshSubSelect(
            block
        );

        refreshAllNumbers();

        updateTotal();

    }


    function refreshAllNumbers() {

        const blocks = [
            ...kegiatanBlocksContainer
                .querySelectorAll(
                    '.kegiatan-block'
                )
        ];


        blocks.forEach(
            function (
                block,
                blockIndex
            ) {

                const number =
                    block.querySelector(
                        '.kegiatan-block-number'
                    );


                if (number) {

                    number.textContent =
                        String(
                            blockIndex + 1
                        ).padStart(
                            2,
                            '0'
                        );

                }


                block.querySelectorAll(
                    '.sub-card'
                ).forEach(
                    function (
                        card,
                        subIndex
                    ) {

                        const numberEl =
                            card.querySelector(
                                '.sub-card-number'
                            );


                        if (numberEl) {

                            numberEl.textContent =
                                String(
                                    subIndex + 1
                                ).padStart(
                                    2,
                                    '0'
                                );

                        }

                    }
                );


                updateSubCount(
                    block
                );

            }
        );

    }


    function updateTotal() {

        let total = 0;


        kegiatanBlocksContainer
            .querySelectorAll(
                '.sub-diajukan'
            )
            .forEach(
                function (input) {

                    total +=
                        parseNumber(
                            input.value
                        );

                }
            );


        if (totalDiajukanText) {

            totalDiajukanText.textContent =
                formatRupiah(
                    total
                );

        }


        if (btnSubmitSpj) {

            btnSubmitSpj.disabled =
                masterKegiatan.length === 0 ||
                kegiatanBlocksContainer
                    .querySelectorAll(
                        '.kegiatan-block'
                    )
                    .length === 0;

        }

    }


    /* =========================================================
       MODAL DOKUMEN PER BARIS URAIAN BELANJA
    ========================================================= */

    const uraianDokumenModal =
        document.getElementById(
            'uraianDokumenModal'
        );

    const uraianDokumenModalSubtitle =
        document.getElementById(
            'uraianDokumenModalSubtitle'
        );

    const uraianDokumenModalBadge =
        document.getElementById(
            'uraianDokumenModalBadge'
        );

    const uraianDokumenModalBody =
        document.getElementById(
            'uraianDokumenModalBody'
        );

    const btnSelesaiDokumenModal =
        document.getElementById(
            'btnSelesaiDokumenModal'
        );


    let dokumenModalActiveRow = null;

    let dokumenModalState = {};


    function bacaStateDokumenRow(tr) {

        const input =
            tr.querySelector(
                '.uraian-dokumen-json'
            );


        if (!input || !input.value) {
            return {};
        }


        try {

            return JSON.parse(
                input.value
            ) || {};

        } catch (e) {

            return {};

        }

    }


    function perbaruiBadgeDokumenRow(
        tr,
        state
    ) {

        const badge =
            tr.querySelector(
                '.uraian-dokumen-badge'
            );

        const countEl =
            tr.querySelector(
                '.uraian-dokumen-count'
            );


        if (!badge) {
            return;
        }


        const checked =
            Object.values(state)
                .filter(item => item && item.ada)
                .length;


        if (countEl) {

            countEl.textContent =
                `${checked}/${TOTAL_ITEM_DOKUMEN}`;

        }


        badge.classList.remove(
            'is-empty',
            'is-partial',
            'is-complete'
        );


        if (checked === 0) {

            badge.classList.add(
                'is-empty'
            );

        } else if (
            TOTAL_ITEM_DOKUMEN > 0 &&
            checked === TOTAL_ITEM_DOKUMEN
        ) {

            badge.classList.add(
                'is-complete'
            );

        } else {

            badge.classList.add(
                'is-partial'
            );

        }

    }


    function perbaruiBadgeModalDokumen() {

        const checked =
            Object.values(dokumenModalState)
                .filter(item => item && item.ada)
                .length;


        uraianDokumenModalBadge.textContent =
            `${checked} / ${TOTAL_ITEM_DOKUMEN} Lengkap`;


        uraianDokumenModalBadge.classList.toggle(
            'is-complete',
            TOTAL_ITEM_DOKUMEN > 0 &&
            checked === TOTAL_ITEM_DOKUMEN
        );

    }


    function renderIsiModalDokumen() {

        if (
            !Array.isArray(daftarDokumenUraian) ||
            daftarDokumenUraian.length === 0
        ) {

            uraianDokumenModalBody.innerHTML = `
                <div class="dokumen-modal-empty">
                    <i class="fa fa-folder-open"></i>
                    <div class="dokumen-modal-empty-title">
                        Daftar dokumen belum tersedia
                    </div>
                    <div class="dokumen-modal-empty-text">
                        Data master dokumen (<code>$daftarDokumenUraian</code>) belum dikirim dari controller
                        ke halaman ini, jadi belum ada checklist yang bisa ditampilkan. Kirim data
                        tersebut dari controller (mis. <code>config('spj_dokumen')</code>) agar checklist
                        dokumen di sini bisa muncul.
                    </div>
                </div>
            `;

            perbaruiBadgeModalDokumen();

            return;

        }


        uraianDokumenModalBody.innerHTML =
            daftarDokumenUraian.map(
                function (grup) {

                    const items =
                        grup.items || [];


                    const checkedInGrup =
                        items.filter(
                            item =>
                                (dokumenModalState[item.key] || {}).ada
                        ).length;


                    const rowsHtml =
                        items.map(
                            function (item) {

                                const state =
                                    dokumenModalState[item.key] ||
                                    { ada: false, jumlah: item.default_jumlah || 1 };


                                return `
                                    <div class="dokumen-user-row" data-dokumen-item="${item.key}">

                                        <label class="dokumen-user-check-wrap mb-0">
                                            <input type="checkbox" class="dokumen-user-check" ${state.ada ? 'checked' : ''}>
                                        </label>

                                        <div class="dokumen-user-info">
                                            <div class="dokumen-user-name">
                                                ${escapeHtml(item.nama)}
                                                ${item.wajib ? '<span class="dokumen-wajib-badge">WAJIB</span>' : ''}
                                            </div>
                                            <div class="dokumen-user-description">
                                                ${escapeHtml(item.deskripsi || '')}
                                            </div>
                                        </div>

                                        <div class="dokumen-qty-stepper">
                                            <button type="button" class="btn-qty-min">&minus;</button>
                                            <span class="dokumen-qty-value">${state.jumlah ?? (item.default_jumlah || 1)}</span>
                                            <button type="button" class="btn-qty-plus">+</button>
                                        </div>

                                        <span class="dokumen-user-status ${state.ada ? 'is-ada' : 'is-belum'}">
                                            ${state.ada ? 'Lengkap' : 'Belum'}
                                        </span>

                                    </div>
                                `;

                            }
                        ).join('');


                    return `
                        <div class="dokumen-category">
                            <div class="dokumen-category-header">
                                <span class="dokumen-category-title">${escapeHtml(grup.kategori)}</span>
                                <span class="dokumen-category-count">${checkedInGrup} / ${items.length}</span>
                            </div>
                            ${rowsHtml}
                        </div>
                    `;

                }
            ).join('');


        perbaruiBadgeModalDokumen();

    }


    function bukaModalDokumen(tr) {

        dokumenModalActiveRow = tr;

        dokumenModalState =
            bacaStateDokumenRow(
                tr
            );


        const noBaris =
            [...tr.parentElement.children].indexOf(tr) + 1;


        const uraianInput =
            tr.querySelector(
                '[data-kolom="uraian"]'
            );


        uraianDokumenModalSubtitle.textContent =
            `Baris ${noBaris} - ${uraianInput?.value || '(Tanpa uraian)'}`;


        renderIsiModalDokumen();


        uraianDokumenModal.classList.add(
            'is-open'
        );

    }


    function tutupModalDokumen() {

        uraianDokumenModal.classList.remove(
            'is-open'
        );

        dokumenModalActiveRow = null;

        dokumenModalState = {};

    }


    uraianDokumenModalBody.addEventListener(
        'click',
        function (event) {

            const itemRow =
                event.target.closest(
                    '[data-dokumen-item]'
                );


            if (!itemRow) {
                return;
            }


            const key =
                itemRow.dataset.dokumenItem;


            if (!dokumenModalState[key]) {

                dokumenModalState[key] =
                    { ada: false, jumlah: 1 };

            }


            if (
                event.target.classList.contains(
                    'dokumen-user-check'
                )
            ) {

                dokumenModalState[key].ada =
                    event.target.checked;

            } else if (
                event.target.classList.contains(
                    'btn-qty-plus'
                )
            ) {

                dokumenModalState[key].jumlah =
                    (dokumenModalState[key].jumlah || 1) + 1;

                dokumenModalState[key].ada = true;

            } else if (
                event.target.classList.contains(
                    'btn-qty-min'
                )
            ) {

                dokumenModalState[key].jumlah =
                    Math.max(
                        0,
                        (dokumenModalState[key].jumlah || 1) - 1
                    );

                if (
                    dokumenModalState[key].jumlah === 0
                ) {

                    dokumenModalState[key].ada = false;

                }

            } else {

                return;

            }


            renderIsiModalDokumen();

        }
    );


    btnSelesaiDokumenModal.addEventListener(
        'click',
        function () {

            if (dokumenModalActiveRow) {

                const input =
                    dokumenModalActiveRow.querySelector(
                        '.uraian-dokumen-json'
                    );


                if (input) {

                    input.value =
                        JSON.stringify(
                            dokumenModalState
                        );

                }


                perbaruiBadgeDokumenRow(
                    dokumenModalActiveRow,
                    dokumenModalState
                );

            }


            tutupModalDokumen();

        }
    );


    uraianDokumenModal.addEventListener(
        'click',
        function (event) {

            if (event.target === uraianDokumenModal) {

                tutupModalDokumen();

            }

        }
    );


    /* =========================================================
       EVENT BAGIAN B
    ========================================================= */

    kegiatanBlocksContainer.addEventListener(
        'change',
        function (event) {

            const target =
                event.target;


            if (
                target.classList.contains(
                    'kegiatan-select'
                )
            ) {

                const block =
                    target.closest(
                        '.kegiatan-block'
                    );


                updateKegiatanFields(
                    block
                );


                refreshKegiatanSelects();

                refreshAllNumbers();

                return;

            }


            if (
                target.classList.contains(
                    'sub-select'
                )
            ) {

                const card =
                    target.closest(
                        '.sub-card'
                    );


                applySubSelection(
                    card
                );


                refreshSubSelect(
                    target.closest(
                        '.kegiatan-block'
                    )
                );


                updateTotal();


                return;

            }


            if (
                target.classList.contains(
                    'input-excel-uraian'
                )
            ) {

                const file =
                    target.files[0];


                if (!file) {
                    return;
                }


                const card =
                    target.closest(
                        '.sub-card'
                    );


                importUraianDariExcel(
                    card,
                    file
                );


                // reset supaya file yang sama bisa dipilih ulang kalau perlu re-import
                target.value = '';

            }

        }
    );


    kegiatanBlocksContainer.addEventListener(
        'input',
        function (event) {

            if (
                event.target.classList.contains(
                    'sub-diajukan'
                )
            ) {

                event.target.value =
                    event.target.value.replace(
                        /[^0-9]/g,
                        ''
                    );


                updateTotal();

                return;

            }


            if (
                event.target.matches(
                    '.uraian-belanja-tbody input[data-kolom]'
                )
            ) {

                const kolom =
                    event.target.dataset.kolom;


                const kolomDef =
                    KOLOM_URAIAN.find(
                        item =>
                            item.key === kolom
                    );


                if (
                    kolomDef &&
                    kolomDef.numeric &&
                    !kolomDef.computed
                ) {

                    event.target.value =
                        event.target.value.replace(
                            /[^0-9.,]/g,
                            ''
                        );

                }


                if (
                    kolom === 'anggaran' ||
                    kolom === 'akumulasi_spd_sebelumnya' ||
                    kolom === 'jumlah_spd_periode_ini' ||
                    kolom === 'sisa_anggaran'
                ) {

                    const card =
                        event.target.closest(
                            '.sub-card'
                        );


                    updatePaguDariUraian(
                        card
                    );

                }

            }

        }
    );


    kegiatanBlocksContainer.addEventListener(
        'click',
        function (event) {

            const addSubButton =
                event.target.closest(
                    '.btn-trigger-tambah-sub'
                );


            const deleteSubButton =
                event.target.closest(
                    '.btn-hapus-sub'
                );


            const deleteKegiatanButton =
                event.target.closest(
                    '.btn-hapus-kegiatan'
                );


            const btnImportPdf =
                event.target.closest(
                    '.btn-import-excel'
                );


            const btnTambahBaris =
                event.target.closest(
                    '.btn-tambah-baris-uraian'
                );


            const btnHapusBaris =
                event.target.closest(
                    '.btn-hapus-uraian-row'
                );


            const btnBukaDokumen =
                event.target.closest(
                    '.btn-buka-dokumen-row'
                );


            if (btnBukaDokumen) {

                bukaModalDokumen(
                    btnBukaDokumen.closest(
                        'tr'
                    )
                );

                return;

            }


            if (btnImportPdf) {

                const card =
                    btnImportPdf.closest(
                        '.sub-card'
                    );


                if (
                    !card.querySelector(
                        '.sub-kode'
                    ).value
                ) {

                    alert(
                        'Pilih Kegiatan dan Sub Kegiatan terlebih dahulu sebelum import Excel.'
                    );

                    return;

                }


                card.querySelector(
                    '.input-excel-uraian'
                ).click();

                return;

            }


            if (btnTambahBaris) {

                const card =
                    btnTambahBaris.closest(
                        '.sub-card'
                    );


                tambahBarisUraian(
                    card
                );

                return;

            }


            if (btnHapusBaris) {

                const card =
                    btnHapusBaris.closest(
                        '.sub-card'
                    );


                btnHapusBaris.closest(
                    'tr'
                ).remove();


                if (
                    card.querySelectorAll(
                        '.uraian-belanja-tbody tr'
                    ).length === 0
                ) {

                    renderUraianBelanjaEmpty(
                        card
                    );

                }


                reindexUraianBelanja(
                    card
                );


                updatePaguDariUraian(
                    card
                );

                return;

            }


            if (addSubButton) {

                const block =
                    addSubButton.closest(
                        '.kegiatan-block'
                    );


                if (
                    block.querySelector(
                        '.kegiatan-select'
                    ).value
                ) {

                    tambahSubKegiatan(
                        block
                    );


                    refreshSubSelect(
                        block
                    );


                    refreshAllNumbers();

                }

                return;

            }


            if (deleteSubButton) {

                const card =
                    deleteSubButton.closest(
                        '.sub-card'
                    );


                const block =
                    card.closest(
                        '.kegiatan-block'
                    );


                card.remove();


                if (
                    block.querySelectorAll(
                        '.sub-card'
                    ).length === 0
                ) {

                    tambahSubKegiatan(
                        block
                    );

                }


                refreshSubSelect(
                    block
                );


                refreshAllNumbers();

                updateTotal();

                return;

            }


            if (deleteKegiatanButton) {

                const block =
                    deleteKegiatanButton.closest(
                        '.kegiatan-block'
                    );


                block.remove();


                refreshKegiatanSelects();

                refreshAllNumbers();

                updateTotal();

            }

        }
    );


    document.querySelectorAll(
        '.btn-trigger-tambah-kegiatan'
    ).forEach(
        function (button) {

            button.addEventListener(
                'click',
                function () {

                    if (
                        masterKegiatan.length === 0
                    ) {
                        return;
                    }


                    tambahKegiatanBlock();

                }
            );

        }
    );


    /* =========================================================
       RESTORE OLD INPUT BAGIAN B
    ========================================================= */

    const oldKegiatans =
        @json(
            old(
                'kegiatans',
                []
            )
        );


    if (
        Array.isArray(
            oldKegiatans
        ) &&
        oldKegiatans.length > 0
    ) {

        oldKegiatans.forEach(
            function (data) {

                if (
                    data &&
                    data.kegiatan_id
                ) {

                    tambahKegiatanBlock(
                        data
                    );

                }

            }
        );

    } else if (
        masterKegiatan.length > 0
    ) {

        tambahKegiatanBlock();

    }


    refreshAllNumbers();

    updateTotal();


    /* =========================================================
       SUBMIT GUARD
    ========================================================= */

    const formSpj =
        document.getElementById(
            'formSpj'
        );


    if (formSpj) {

        formSpj.addEventListener(
            'submit',
            function (event) {

                const blocks = [
                    ...kegiatanBlocksContainer
                        .querySelectorAll(
                            '.kegiatan-block'
                        )
                ];


                if (
                    blocks.length === 0
                ) {

                    event.preventDefault();

                    alert(
                        'Minimal satu Kegiatan harus dipilih.'
                    );

                    return;

                }


                let valid = true;


                blocks.forEach(
                    function (block) {

                        const kegiatanId =
                            block.querySelector(
                                '.kegiatan-id'
                            )?.value;


                        const subCards = [
                            ...block.querySelectorAll(
                                '.sub-card'
                            )
                        ];


                        if (
                            !kegiatanId ||
                            subCards.length === 0
                        ) {

                            valid = false;

                            return;

                        }


                        subCards.forEach(
                            function (card) {

                                const subId =
                                    card.querySelector(
                                        '.sub-kegiatan-id'
                                    )?.value;


                                const nominal =
                                    parseNumber(
                                        card.querySelector(
                                            '.sub-diajukan'
                                        )?.value
                                    );


                                if (
                                    !subId ||
                                    nominal < 0
                                ) {

                                    valid = false;

                                }

                            }
                        );

                    }
                );


                if (!valid) {

                    event.preventDefault();

                    alert(
                        'Pastikan semua Kegiatan dan Sub Kegiatan sudah dipilih dengan benar.'
                    );

                    return;

                }


                if (btnSubmitSpj) {

                    btnSubmitSpj.disabled =
                        true;


                    btnSubmitSpj.innerHTML =
                        '<i class="fa fa-spinner fa-spin me-1"></i> Memproses...';

                }

            }
        );

    }

});

</script>

@endsection