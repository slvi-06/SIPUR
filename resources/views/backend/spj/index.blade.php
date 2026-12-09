@extends('layouts.app')

@section('title', 'SPJ - SIPUR')

@section('content')

<style>

/* =========================================================
   HALAMAN SPJ
========================================================= */

.spj-wrapper {
    padding: 28px 30px;
}

.spj-page-title {
    font-size: 25px;
    font-weight: 700;
    color: #212529;
    margin-bottom: 4px;
}

.spj-page-subtitle {
    font-size: 14px;
    color: #8a8f98;
    margin: 0;
}

/* =========================================================
   HEADER SPJ
========================================================= */

.spj-heading {
    display: flex;
    align-items: center;
    gap: 14px;
}

.spj-heading-logo {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    background: linear-gradient(135deg, #0d9fe8, #087fc0);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
    box-shadow: 0 7px 18px rgba(13,159,232,.22);
    flex-shrink: 0;
}

.spj-heading-text {
    min-width: 0;
}

/* =========================================================
   TOMBOL AJUKAN + KONVERSI PDF
========================================================= */

.spj-action-bottom {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 10px;
    margin: 18px 0 8px;
}

.btn-spj-create {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 40px;
    padding: 0 17px;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    transition: all .2s ease;
    background: linear-gradient(135deg, #0d9fe8, #087fc0);
    color: #fff;
    border: 1px solid #0d9fe8;
    box-shadow: 0 5px 14px rgba(13,159,232,.20);
}

.btn-spj-create:hover {
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 8px 18px rgba(13,159,232,.28);
}

/* KONVERSI PDF KE EXCEL (link ke iLovePDF, tab baru) */

.btn-spj-convert {
    background: #fff;
    color: #4f8a0a;
    border: 1px solid #73bd12;
    box-shadow: none;
}

.btn-spj-convert:hover {
    background: #f1f9e6;
    color: #3f7006;
    border-color: #62a90b;
    box-shadow: 0 6px 14px rgba(115,189,18,.18);
}

.spj-convert-hint {
    margin: 0 0 20px;
    text-align: right;
    font-size: 11px;
    line-height: 1.5;
    color: #9298a0;
}

/* =========================================================
   STAT CARD
========================================================= */

.spj-stat-card {
    position: relative;
    min-height: 132px;
    border: none;
    border-radius: 15px;
    padding: 20px;
    overflow: hidden;
    color: #fff;
    transition: transform .25s ease, box-shadow .25s ease;
    box-shadow: 0 6px 18px rgba(0,0,0,.07);
}

.spj-stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 13px 28px rgba(0,0,0,.12);
}

.spj-stat-card::before {
    content: "";
    position: absolute;
    width: 130px;
    height: 130px;
    border-radius: 50%;
    background: rgba(255,255,255,.09);
    right: -45px;
    top: -55px;
}

.spj-stat-card::after {
    content: "";
    position: absolute;
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: rgba(255,255,255,.06);
    right: 45px;
    bottom: -45px;
}

/* =========================================================
   WARNA CARD
========================================================= */

.spj-total {
    background: linear-gradient(135deg, #168fd0, #0b78b5);
}

.spj-menunggu {
    background: linear-gradient(135deg, #e8a600, #d48f00);
}

.spj-revisi {
    background: linear-gradient(135deg, #e84b22, #d6370e);
}

.spj-disetujui {
    background: linear-gradient(135deg, #76c51b, #5da50b);
}

.spj-cair {
    background: linear-gradient(135deg, #5bc5a1, #43ad8a);
}

/* =========================================================
   ISI CARD
========================================================= */

.spj-stat-content {
    position: relative;
    z-index: 2;
}

.spj-stat-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
}

.spj-stat-icon {
    width: 46px;
    height: 46px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,.16);
    border: 1px solid rgba(255,255,255,.13);
    font-size: 20px;
}

.spj-stat-label {
    margin-top: 14px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .4px;
    opacity: .9;
}

.spj-stat-number {
    margin-top: 2px;
    font-size: 27px;
    font-weight: 750;
    line-height: 1.1;
}

.spj-stat-description {
    margin-top: 5px;
    font-size: 11px;
    opacity: .8;
}

.spj-stat-mini {
    font-size: 10px;
    padding: 5px 8px;
    border-radius: 20px;
    background: rgba(255,255,255,.14);
    white-space: nowrap;
}

/* =========================================================
   MAIN CARD
========================================================= */

.spj-card {
    position: relative;
    background: #fff;
    border: none;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,.05);
    overflow: visible;
}

/* =========================================================
   CARD HEADER
========================================================= */

.spj-card-header {
    padding: 20px 22px 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    border-bottom: 1px solid #f0f1f3;
    border-radius: 15px 15px 0 0;
}

.spj-card-title {
    display: flex;
    align-items: center;
    gap: 11px;
}

.spj-card-title-icon {
    width: 37px;
    height: 37px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #e9f6fd;
    color: #0d9fe8;
    font-size: 15px;
}

.spj-card-title h5 {
    margin: 0;
    font-size: 15px;
    font-weight: 700;
    color: #252a30;
}

.spj-card-title p {
    margin: 2px 0 0;
    font-size: 11px;
    color: #969ca4;
}

/* =========================================================
   TOOLBAR
========================================================= */

.spj-toolbar {
    padding: 17px 22px 13px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.spj-search-form {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.spj-search-wrap {
    position: relative;
    width: 320px;
    max-width: 100%;
}

.spj-search-wrap input {
    width: 100%;
    height: 40px;
    border: 1px solid #d9dde2;
    border-radius: 9px;
    padding: 0 42px 0 13px;
    font-size: 12px;
    color: #333;
    outline: none;
    transition: .2s ease;
}

.spj-search-wrap input:focus {
    border-color: #0d9fe8;
    box-shadow: 0 0 0 3px rgba(13,159,232,.09);
}

.spj-search-icon {
    position: absolute;
    right: 13px;
    top: 50%;
    transform: translateY(-50%);
    color: #7c858e;
    pointer-events: none;
}

.btn-spj-search-submit,
.btn-spj-search-reset {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 40px;
    padding: 0 16px;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: .2s ease;
}

.btn-spj-search-submit {
    border: 1px solid #0d9fe8;
    background: #0d9fe8;
    color: #fff;
}

.btn-spj-search-submit:hover {
    background: #087fc0;
    border-color: #087fc0;
    color: #fff;
}

.btn-spj-search-reset {
    border: 1px solid #d9dde2;
    background: #fff;
    color: #555;
}

.btn-spj-search-reset:hover {
    background: #f5f6f7;
    color: #333;
}

/* TOMBOL FILTER (ikon corong) + PANEL PILIHAN STATUS (BARU) */

.spj-filter-wrap {
    position: relative;
}

.btn-spj-filter {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    height: 40px;
    padding: 0 15px;
    border: 1px solid #d9dde2;
    border-radius: 9px;
    background: #fff;
    color: #444;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: .2s ease;
}

.btn-spj-filter:hover {
    background: #f5f6f7;
}

.btn-spj-filter.is-on {
    border-color: #0d9fe8;
    background: #e9f6fd;
    color: #0d86c3;
}

.spj-filter-badge {
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    border-radius: 9px;
    background: #0d9fe8;
    color: #fff;
    font-size: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.spj-filter-pop {
    display: none;
    position: absolute;
    top: 46px;
    left: 0;
    width: 300px;
    max-width: 90vw;
    padding: 12px;
    border: 1px solid #d9dde2;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 12px 32px rgba(0,0,0,.14);
    z-index: 50;
}

.spj-filter-pop.is-open {
    display: block;
}

.spj-filter-pop-title {
    margin: 0 0 8px;
    padding: 0 4px;
    font-size: 11px;
    font-weight: 700;
    color: #8a8f98;
    text-transform: uppercase;
    letter-spacing: .4px;
}

.spj-filter-opt {
    position: relative;
    display: flex;
    align-items: center;
    gap: 9px;
    margin: 0;
    padding: 8px 9px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 500;
    color: #333;
    cursor: pointer;
}

.spj-filter-opt:hover {
    background: #f5f6f7;
}

.spj-filter-opt input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.spj-filter-radio {
    flex-shrink: 0;
    width: 15px;
    height: 15px;
    border: 1.5px solid #adb5bd;
    border-radius: 50%;
    box-sizing: border-box;
}

.spj-filter-opt input:checked + .spj-filter-radio {
    border: 5px solid #0d9fe8;
}

.spj-filter-opt:has(input:checked) {
    background: #e9f6fd;
}

.spj-filter-opt input:focus-visible + .spj-filter-radio {
    box-shadow: 0 0 0 3px rgba(13,159,232,.2);
}

.spj-filter-dot {
    flex-shrink: 0;
    width: 8px;
    height: 8px;
    border-radius: 50%;
}

.spj-filter-count {
    margin-left: auto;
    padding: 1px 8px;
    border-radius: 10px;
    background: #eef0f2;
    color: #666;
    font-size: 11px;
}

.spj-filter-actions {
    display: flex;
    gap: 8px;
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px solid #f0f1f3;
}

.spj-filter-actions .btn-spj-search-submit,
.spj-filter-actions .btn-spj-search-reset {
    flex: 1;
    height: 34px;
    padding: 0 10px;
}

/* FILTER BAGIAN (BARU) — kotak centang di panel Filter, khusus admin */

.spj-filter-section {
    margin-top: 12px;
    padding-top: 10px;
    border-top: 1px solid #f0f1f3;
}

.spj-filter-list {
    max-height: 190px;
    overflow-y: auto;
}

.spj-filter-check {
    flex-shrink: 0;
    position: relative;
    width: 15px;
    height: 15px;
    border: 1.5px solid #adb5bd;
    border-radius: 4px;
    box-sizing: border-box;
}

.spj-filter-opt input:checked + .spj-filter-check {
    background: #0d9fe8;
    border-color: #0d9fe8;
}

.spj-filter-opt input:checked + .spj-filter-check::after {
    content: "";
    position: absolute;
    left: 3.5px;
    top: 0.5px;
    width: 4px;
    height: 8px;
    border: solid #fff;
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
}

.spj-filter-opt input:focus-visible + .spj-filter-check {
    box-shadow: 0 0 0 3px rgba(13,159,232,.2);
}

.spj-filter-hint {
    margin: 6px 4px 0;
    font-size: 10px;
    line-height: 1.4;
    color: #9298a0;
}

/* CHIP "Status: ..." (BARU) — muncul saat filter status aktif */

.spj-filter-chip {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 40px;
    padding: 0 8px 0 14px;
    border-radius: 9px;
    background: #e9f6fd;
    color: #0d86c3;
    font-size: 12px;
}

.spj-filter-chip a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    color: #0d86c3;
    text-decoration: none;
    font-size: 16px;
    line-height: 1;
}

.spj-filter-chip a:hover {
    background: #cfeaf8;
}

/* =========================================================
   TABLE INFO
========================================================= */

.spj-table-info {
    font-size: 11px;
    color: #9298a0;
    white-space: nowrap;
}

/* =========================================================
   TABLE
========================================================= */

.spj-table-wrapper {
    padding: 0 22px 8px;
    overflow-x: auto;
    position: relative;
}

.spj-table {
    width: 100%;
    min-width: 900px;
    border-collapse: collapse;
    font-size: 12px;
}

.spj-table thead th {
    background: #f8fafb;
    color: #333;
    font-weight: 700;
    text-align: center;
    padding: 11px 8px;
    border: 1px solid #d5d8dc;
    white-space: nowrap;
}

.spj-table tbody td {
    padding: 9px;
    border: 1px solid #e0e2e5;
    color: #222;
    vertical-align: middle;
}

.spj-table tbody tr {
    transition: .15s ease;
}

.spj-table tbody tr:hover {
    background: #f8fbfd;
}

/* =========================================================
   COLUMN
========================================================= */

.spj-no {
    width: 55px;
    text-align: center;
}

.spj-kode {
    width: 150px;
    text-align: center;
    font-weight: 600;
}

.spj-pengaju {
    width: 170px;
    text-align: left;
    font-weight: 500;
}

.spj-kegiatan {
    text-align: left;
    font-weight: 500;
}

.spj-tanggal,
.spj-update {
    width: 105px;
    text-align: center;
    white-space: nowrap;
    font-size: 11px;
}

.spj-aksi {
    width: 155px;
    text-align: center;
}

.spj-aksi-wrap {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    justify-content: center;
    gap: 6px;
    width: 100%;
    margin: 0 auto;
}

.spj-aksi-wrap > a,
.spj-aksi-wrap > form {
    width: 100%;
}

.spj-aksi-wrap > form {
    display: flex !important;
}

/* =========================================================
   KODE SPJ
========================================================= */

.spj-code-wrapper {
    display: inline-flex;
    align-items: center;
    gap: 7px;
}

.spj-code-icon {
    width: 25px;
    height: 25px;
    border-radius: 7px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #eaf6fc;
    color: #0d9fe8;
    font-size: 11px;
}

.spj-code-text {
    font-weight: 700;
    color: #0d86c3;
}

/* =========================================================
   STATUS
========================================================= */

.spj-status-indicator {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 10px;
    font-weight: 600;
}

.spj-status-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    display: inline-block;
}

.spj-dot-gray {
    background: #adb5bd;
    box-shadow: 0 0 0 3px rgba(173,181,189,.13);
}

.spj-dot-red {
    background: #e84b22;
    box-shadow: 0 0 0 3px rgba(232,75,34,.13);
}

.spj-dot-orange {
    background: #e8a600;
    box-shadow: 0 0 0 3px rgba(232,166,0,.13);
}

.spj-dot-teal {
    background: #43ad8a;
    box-shadow: 0 0 0 3px rgba(67,173,138,.13);
}

.spj-status-text-gray {
    color: #8a9199;
}

.spj-status-text-red {
    color: #d6370e;
}

.spj-status-text-orange {
    color: #d48f00;
}

.spj-status-text-teal {
    color: #2f9078;
}

/* =========================================================
   BUTTON AKSI
========================================================= */

.btn-spj-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    width: 100%;
    min-height: 32px;
    padding: 6px 9px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 700;
    line-height: 1.2;
    text-decoration: none;
    box-sizing: border-box;
    cursor: pointer;
    transition: transform .15s ease, box-shadow .15s ease, background .15s ease;
}

.btn-spj-icon:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 10px rgba(0,0,0,.13);
}

/* VERIFIKASI */

.btn-spj-verifikasi {
    background: #73bd12;
    color: #fff;
    border: 1px solid #73bd12;
}

.btn-spj-verifikasi:hover {
    background: #62a90b;
    color: #fff;
}

/* LIHAT */

.btn-spj-lihat {
    background: #fff;
    color: #333;
    border: 1px solid #9ca1a6;
}

.btn-spj-lihat:hover {
    background: #f5f6f7;
    color: #222;
}

/* REVISI */

.btn-spj-revisi {
    background: #e8821c;
    color: #fff;
    border: 1px solid #e8821c;
}

.btn-spj-revisi:hover {
    background: #c96b0f;
    color: #fff;
}

/* PERBAIKI DOKUMEN */

.btn-spj-perbaiki {
    background: #fff;
    color: #d6370e;
    border: 1px solid #e84b22;
}

.btn-spj-perbaiki:hover {
    background: #fdece7;
    color: #d6370e;
}

/* MENUNGGU SPJ (status internal: disetujui) */

.btn-spj-menunggu-spj {
    background: #fff;
    color: #d48f00;
    border: 1px solid #e8a600;
}

.btn-spj-menunggu-spj:hover {
    background: #fff8e8;
    color: #d48f00;
}

/* CEK PERBAIKAN — dipakai admin saat SPJ status "menunggu"
   tapi sebelumnya pernah "revisi" (kiriman ulang dari pengaju),
   supaya admin sadar ini bukan pengajuan baru dari nol. Sengaja
   memakai warna oranye yang sama dengan Revisi (bukan warna baru)
   karena ini masih bagian dari alur revisi — tapi bentuknya outline
   supaya tetap beda dari tombol Revisi yang solid. */

.btn-spj-cek-ulang {
    background: #fff;
    color: #c96b0f;
    border: 1px solid #e8821c;
}

.btn-spj-cek-ulang:hover {
    background: #fff3e6;
    color: #c96b0f;
}

/* CAIR */

.btn-spj-cair {
    background: #43ad8a;
    color: #fff;
    border: 1px solid #43ad8a;
}

.btn-spj-cair:hover {
    background: #369073;
    color: #fff;
}

/* EXPORT */

.btn-spj-export {
    color: #fff;
    background: #73bd12;
    border: 1px solid #73bd12;
}

.btn-spj-export:hover {
    color: #fff;
    background: #62a90b;
    border-color: #62a90b;
}

/* HAPUS */

.btn-spj-hapus {
    color: #fff;
    background: #e84b22;
    border: 1px solid #e84b22;
}

.btn-spj-hapus:hover {
    color: #fff;
    background: #d6370e;
    border-color: #d6370e;
}

/* =========================================================
   SWEETALERT HAPUS
   Popup NORMAL di tengah layar.
   TIDAK ditargetkan ke area tabel.
========================================================= */

.swal2-popup.spj-delete-popup {
    width: 410px !important;
    max-width: calc(100vw - 32px) !important;
    padding: 28px 25px 24px !important;
    border-radius: 16px !important;
    box-shadow: 0 18px 50px rgba(0,0,0,.18) !important;
}

.spj-delete-popup .swal2-icon {
    width: 68px !important;
    height: 68px !important;
    margin: 0 auto 15px !important;
}

.spj-delete-popup .swal2-icon .swal2-icon-content {
    font-size: 34px !important;
}

.spj-delete-popup .swal2-title {
    padding: 0 !important;
    margin: 0 0 8px !important;
    font-size: 21px !important;
    font-weight: 700 !important;
    color: #252a30 !important;
}

.spj-delete-popup .swal2-html-container {
    margin: 0 !important;
    padding: 0 !important;
    font-size: 13px !important;
    line-height: 1.55 !important;
    color: #777 !important;
}

.spj-delete-popup .swal2-html-container strong {
    color: #333 !important;
    font-weight: 700 !important;
}

.spj-delete-popup .swal2-html-container small {
    display: block;
    margin-top: 7px;
    font-size: 11px;
    line-height: 1.5;
    color: #999;
}

/* KOTAK ALASAN HAPUS (BARU) */

.spj-delete-popup .swal2-input-label {
    justify-content: flex-start !important;
    margin: 16px 0 6px !important;
    padding: 0 !important;
    font-size: 12px !important;
    font-weight: 700 !important;
    color: #333 !important;
}

.spj-delete-popup .swal2-textarea {
    width: 100% !important;
    min-height: 84px !important;
    margin: 0 !important;
    padding: 9px 11px !important;
    border: 1px solid #d9dde2 !important;
    border-radius: 9px !important;
    font-size: 12px !important;
    line-height: 1.5 !important;
    color: #333 !important;
    box-sizing: border-box !important;
    resize: vertical;
}

.spj-delete-popup .swal2-textarea:focus {
    border-color: #e84b22 !important;
    box-shadow: 0 0 0 3px rgba(232,75,34,.10) !important;
}

.spj-delete-popup .swal2-validation-message {
    margin: 8px 0 0 !important;
    padding: 7px 10px !important;
    font-size: 11px !important;
    border-radius: 8px !important;
}

.spj-delete-popup .swal2-actions {
    gap: 9px !important;
    margin: 20px auto 0 !important;
}

.spj-delete-popup .swal2-styled {
    min-width: 90px !important;
    min-height: 37px !important;
    padding: 9px 17px !important;
    margin: 0 !important;
    border-radius: 8px !important;
    font-size: 12px !important;
    font-weight: 700 !important;
}

.spj-delete-popup .swal2-cancel {
    background: #eef0f2 !important;
    color: #555 !important;
}

.spj-delete-popup .swal2-cancel:hover {
    background: #e1e4e7 !important;
    color: #333 !important;
}

.spj-delete-popup .swal2-confirm {
    background: #e84b22 !important;
    color: #fff !important;
}

.spj-delete-popup .swal2-confirm:hover {
    background: #d6370e !important;
}

/* =========================================================
   SWEETALERT SUCCESS / ERROR
========================================================= */

.swal2-popup.spj-message-popup {
    width: 370px !important;
    max-width: calc(100vw - 32px) !important;
    padding: 25px 23px 22px !important;
    border-radius: 15px !important;
    box-shadow: 0 18px 50px rgba(0,0,0,.16) !important;
}

.spj-message-popup .swal2-title {
    font-size: 20px !important;
    margin-bottom: 7px !important;
}

.spj-message-popup .swal2-html-container {
    font-size: 13px !important;
    line-height: 1.5 !important;
    margin: 0 !important;
}

.spj-message-popup .swal2-actions {
    margin-top: 18px !important;
}

.spj-message-popup .swal2-styled {
    border-radius: 8px !important;
    font-size: 12px !important;
    font-weight: 700 !important;
    padding: 9px 18px !important;
}

/* =========================================================
   EMPTY
========================================================= */

.spj-empty {
    text-align: center;
    padding: 45px 15px !important;
    color: #8a8f98 !important;
}

.spj-empty-icon {
    width: 58px;
    height: 58px;
    margin: 0 auto 12px;
    border-radius: 15px;
    background: #f2f5f7;
    color: #9aa1a8;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
}

/* =========================================================
   PAGINATION
========================================================= */

.spj-pagination {
    padding: 8px 22px 18px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    min-height: 52px;
}

.spj-pagination-info {
    font-size: 11px;
    color: #777;
}

/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 768px) {

    .spj-wrapper {
        padding: 20px 15px;
    }

    .spj-page-title {
        font-size: 21px;
    }

    .spj-heading-logo {
        width: 45px;
        height: 45px;
        font-size: 19px;
    }

    .spj-stat-card {
        min-height: 120px;
    }

    .spj-card-header {
        align-items: flex-start;
    }

    .spj-toolbar {
        flex-direction: column;
        align-items: flex-start;
        padding-left: 15px;
        padding-right: 15px;
    }

    .spj-search-wrap {
        width: 100%;
    }

    .spj-table-wrapper {
        padding-left: 15px;
        padding-right: 15px;
    }

    .spj-pagination {
        padding-left: 15px;
        padding-right: 15px;
    }

    .spj-action-bottom {
        justify-content: stretch;
        flex-direction: column;
        align-items: stretch;
    }

    .spj-action-bottom .btn-spj-create {
        width: 100%;
        height: 44px;
    }

    .spj-convert-hint {
        text-align: left;
    }

    .spj-aksi {
        width: 150px;
    }
}

@media (max-width: 576px) {

    .spj-heading {
        align-items: flex-start;
    }

    .spj-heading-text {
        flex: 1;
    }

    .spj-action-bottom {
        margin-top: 15px;
    }

    .swal2-popup.spj-delete-popup {
        width: 350px !important;
        padding: 25px 20px 22px !important;
    }
}

</style>


<div class="container-fluid spj-wrapper">

    {{-- =====================================================
         HEADER
    ====================================================== --}}

    <div class="mb-4">

        <div class="spj-heading">

            <div class="spj-heading-logo">
                <i class="fas fa-file-circle-check"></i>
            </div>

            <div class="spj-heading-text">

                <h4 class="spj-page-title">
                    SPJ
                </h4>

                <p class="spj-page-subtitle">

                    @if(in_array(auth()->user()->role, ['admin', 'super_admin']))

                        Monitoring dan verifikasi Surat Pertanggungjawaban

                    @else

                        Pengajuan dan monitoring Surat Pertanggungjawaban

                    @endif

                </p>

            </div>

        </div>

    </div>


    {{-- =====================================================
         STATUS CARD
    ====================================================== --}}

    @php

        $statusCounts = $statusCounts ?? [];

        $jumlahMenunggu = $statusCounts['menunggu'] ?? 0;
        $jumlahRevisi = $statusCounts['revisi'] ?? 0;
        $jumlahDisetujui = $statusCounts['disetujui'] ?? 0;
        $jumlahCair = $statusCounts['cair'] ?? 0;

        $jumlahTotal =
            $statusCounts['total']
            ??
            (
                $jumlahMenunggu +
                $jumlahRevisi +
                $jumlahDisetujui +
                $jumlahCair
            );


        /*
         * FILTER STATUS (BARU)
         *
         * $statusAktif  = status yang sedang dipilih lewat tombol Filter
         *                 (dari ?status=... di URL), atau null.
         * $labelStatus  = nama status seperti yang tampil di halaman.
         *                 Catatan: status internal "disetujui" tampil
         *                 sebagai "Menunggu SPJ", "cair" sebagai
         *                 "Tahap SPMGU".
         * $opsiStatus   = daftar pilihan di panel tombol Filter
         *                 (nilai, label, warna titik, jumlah).
         */

        $statusAktif = in_array(request('status'), ['menunggu', 'revisi', 'disetujui', 'cair'], true)
            ? request('status')
            : null;

        $labelStatus = [
            'menunggu'  => 'Menunggu Verifikasi',
            'revisi'    => 'Revisi',
            'disetujui' => 'Menunggu SPJ',
            'cair'      => 'Tahap SPMGU',
        ];

        $opsiStatus = [
            ['v' => 'menunggu',  'l' => 'Menunggu Verifikasi', 'c' => '#adb5bd', 'n' => $jumlahMenunggu],
            ['v' => 'revisi',    'l' => 'Revisi',              'c' => '#e84b22', 'n' => $jumlahRevisi],
            ['v' => 'disetujui', 'l' => 'Menunggu SPJ',        'c' => '#e8a600', 'n' => $jumlahDisetujui],
            ['v' => 'cair',      'l' => 'Tahap SPMGU',         'c' => '#43ad8a', 'n' => $jumlahCair],
        ];


        /*
         * FILTER BAGIAN (BARU, khusus admin / super admin)
         *
         * $bagianAktif  = id Bagian yang sedang dipilih admin (kosong = semua).
         *                 Dikirim SpjController::index(); pilihannya disimpan
         *                 per admin, jadi diingat di kunjungan berikutnya.
         * $grupBagian   = daftar pilihan Bagian di panel Filter. Bagian
         *                 Perekonomian dan Bagian SDA DIGABUNG jadi satu
         *                 pilihan ("Perekonomian & SDA") yang membawa
         *                 kedua id sekaligus, dan jumlahnya dijumlahkan.
         * $labelBagianAktif = teks untuk chip "Bagian: ...".
         */

        $isAdminHalaman = in_array(auth()->user()->role, ['admin', 'super_admin']);

        $bagianOptions = $bagianOptions ?? collect();
        $bagianAktif = array_map('intval', (array) ($bagianAktif ?? []));
        $bagianCounts = $bagianCounts ?? collect();


        /*
         * Gabungkan Bagian Perekonomian + SDA.
         * Cocok kalau nama Bagian memuat kata "perekonomian",
         * "SDA" (kata utuh), atau "sumber daya alam".
         * Mau ganti teks gabungannya? Ubah $labelGabungan di bawah.
         */

        $labelGabungan = 'Perekonomian & SDA';

        $grupBagian = [];

        foreach ($bagianOptions as $bagianOpsi) {

            $namaKecil = strtolower((string) $bagianOpsi->nama);

            $masukGabungan =
                str_contains($namaKecil, 'perekonomian')
                || str_contains($namaKecil, 'sumber daya alam')
                || (bool) preg_match('/\bsda\b/', $namaKecil);

            $jumlahBagian = (int) ($bagianCounts[$bagianOpsi->id] ?? 0);

            if ($masukGabungan) {

                if (!isset($grupBagian['gabungan'])) {
                    $grupBagian['gabungan'] = [
                        'label' => $labelGabungan,
                        'ids'   => [],
                        'n'     => 0,
                    ];
                }

                $grupBagian['gabungan']['ids'][] = (int) $bagianOpsi->id;
                $grupBagian['gabungan']['n'] += $jumlahBagian;

            } else {

                $grupBagian['b' . $bagianOpsi->id] = [
                    'label' => $bagianOpsi->nama,
                    'ids'   => [(int) $bagianOpsi->id],
                    'n'     => $jumlahBagian,
                ];

            }

        }

        // Grup dianggap aktif kalau salah satu id-nya sedang dipilih.
        $namaBagianAktif = collect($grupBagian)
            ->filter(function ($grup) use ($bagianAktif) {
                return count(array_intersect($grup['ids'], $bagianAktif)) > 0;
            })
            ->pluck('label')
            ->values();

        $labelBagianAktif = $namaBagianAktif->count() > 3
            ? $namaBagianAktif->count() . ' Bagian'
            : $namaBagianAktif->implode(', ');

        $jumlahFilterAktif = ($statusAktif ? 1 : 0)
            + (count($bagianAktif) > 0 ? 1 : 0);

    @endphp


    {{-- =====================================================
         4 CARD UTAMA
    ====================================================== --}}

    <div class="row g-4 mb-4">

        {{-- TOTAL (klik = hapus filter status) --}}

        <div class="col-sm-6 col-xl-3">

            <div class="spj-stat-card spj-total">

                <div class="spj-stat-content">

                    <div class="spj-stat-top">

                        <div class="spj-stat-icon">
                            <i class="fas fa-file-invoice"></i>
                        </div>

                        <div class="spj-stat-mini">
                            Data SPJ
                        </div>

                    </div>

                    <div class="spj-stat-label">
                        Total SPJ
                    </div>

                    <div class="spj-stat-number">
                        {{ $jumlahTotal }}
                    </div>

                    <div class="spj-stat-description">
                        Seluruh dokumen SPJ
                    </div>

                </div>

            </div>

        </div>


        {{-- MENUNGGU --}}

        <div class="col-sm-6 col-xl-3">

            <div class="spj-stat-card spj-menunggu">

                <div class="spj-stat-content">

                    <div class="spj-stat-top">

                        <div class="spj-stat-icon">
                            <i class="fas fa-clock"></i>
                        </div>

                        <div class="spj-stat-mini">
                            Perlu dicek
                        </div>

                    </div>

                    <div class="spj-stat-label">
                        Menunggu Verifikasi
                    </div>

                    <div class="spj-stat-number">
                        {{ $jumlahMenunggu }}
                    </div>

                    <div class="spj-stat-description">
                        SPJ menunggu pemeriksaan
                    </div>

                </div>

            </div>

        </div>


        {{-- REVISI --}}

        <div class="col-sm-6 col-xl-3">

            <div class="spj-stat-card spj-revisi">

                <div class="spj-stat-content">

                    <div class="spj-stat-top">

                        <div class="spj-stat-icon">
                            <i class="fas fa-edit"></i>
                        </div>

                        <div class="spj-stat-mini">
                            Perbaikan
                        </div>

                    </div>

                    <div class="spj-stat-label">
                        Revisi
                    </div>

                    <div class="spj-stat-number">
                        {{ $jumlahRevisi }}
                    </div>

                    <div class="spj-stat-description">
                        SPJ perlu diperbaiki
                    </div>

                </div>

            </div>

        </div>


        {{-- DISETUJUI --}}

        <div class="col-sm-6 col-xl-3">

            <div class="spj-stat-card spj-disetujui">

                <div class="spj-stat-content">

                    <div class="spj-stat-top">

                        <div class="spj-stat-icon">
                            <i class="fas fa-check"></i>
                        </div>

                        <div class="spj-stat-mini">
                            Selesai cek
                        </div>

                    </div>

                    <div class="spj-stat-label">
                        Disetujui
                    </div>

                    <div class="spj-stat-number">
                        {{ $jumlahDisetujui }}
                    </div>

                    <div class="spj-stat-description">
                        SPJ telah disetujui
                    </div>

                </div>

            </div>

        </div>

    </div>


    {{-- =====================================================
         CARD TAHAP SPMGU
    ====================================================== --}}

    <div class="row mb-4">

        <div class="col-xl-3 col-md-6">

            <div class="spj-stat-card spj-cair">

                <div class="spj-stat-content">

                    <div class="spj-stat-top">

                        <div class="spj-stat-icon">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>

                        <div class="spj-stat-mini">
                            Final
                        </div>

                    </div>

                    <div class="spj-stat-label">
                        Tahap SPMGU
                    </div>

                    <div class="spj-stat-number">
                        {{ $jumlahCair }}
                    </div>

                    <div class="spj-stat-description">
                        SPJ pada tahap SPMGU
                    </div>

                </div>

            </div>

        </div>

    </div>


    {{-- =====================================================
         TOMBOL KONVERSI PDF KE EXCEL + AJUKAN SPJ

         Hanya tampil untuk user (bagian). Admin dan super admin
         tidak melihat tombol ini maupun tombol Ajukan SPJ.

         Tombol konversi dibuka di TAB BARU ke iLovePDF. iLovePDF
         tidak otomatis mengembalikan user ke web ini, jadi user
         pindah tab sendiri setelah file Excel terunduh.
    ====================================================== --}}

    @unless(in_array(auth()->user()->role, ['admin', 'super_admin']))

        <div class="spj-action-bottom">

            <a
                href="https://www.ilovepdf.com/pdf_to_excel"
                target="_blank"
                rel="noopener noreferrer"
                class="btn-spj-create btn-spj-convert"
                title="Buka iLovePDF di tab baru untuk konversi PDF ke Excel"
            >
                <i class="fas fa-file-pdf"></i>
                Konversi PDF ke Excel
                <i class="fas fa-arrow-up-right-from-square" style="font-size: 10px;"></i>
            </a>

            <a
                href="{{ route('spj.create') }}"
                class="btn-spj-create"
            >
                <i class="fas fa-plus"></i>
                Ajukan SPJ Baru
            </a>

        </div>

        <div class="spj-convert-hint">
            Konversi dibuka di tab baru (iLovePDF). Setelah file Excel terunduh,
            kembali ke halaman ini.
        </div>

    @endunless


    {{-- =====================================================
         DATA SPJ
    ====================================================== --}}

    <div class="spj-card" id="daftar-spj">


        {{-- =================================================
             HEADER CARD
        ================================================== --}}

        <div class="spj-card-header">

            <div class="spj-card-title">

                <div class="spj-card-title-icon">
                    <i class="fas fa-folder-open"></i>
                </div>

                <div>

                    <h5>
                        Daftar SPJ
                    </h5>

                    <p>

                        @if(in_array(auth()->user()->role, ['admin', 'super_admin']))

                            Monitoring dan verifikasi SPJ pengguna

                        @else

                            Daftar pengajuan SPJ Anda

                        @endif

                    </p>

                </div>

            </div>


            @if(method_exists($spjs, 'total'))

                <div class="spj-table-info">

                    Total:

                    <strong>
                        {{ $spjs->total() }}
                    </strong>

                    SPJ

                </div>

            @endif

        </div>


        {{-- =================================================
             TOOLBAR
        ================================================== --}}

        <div class="spj-toolbar">

            <form
                action="{{ route('spj.index') }}#daftar-spj"
                method="GET"
                class="spj-search-form"
                id="spjSearchForm"
            >

                {{-- Penanda: form ini yang mengirim pilihan Bagian (boleh kosong = semua). --}}
                @if($isAdminHalaman)
                    <input type="hidden" name="filter_bagian" value="1">
                @endif

                <div class="spj-search-wrap">

                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari Kode / Nama Kegiatan ..."
                        autocomplete="off"
                    >

                    <span class="spj-search-icon">
                        <i class="fas fa-search"></i>
                    </span>

                </div>


                {{-- TOMBOL FILTER (ikon corong) + panel pilihan status --}}

                <div class="spj-filter-wrap" id="spjFilterWrap">

                    <button
                        type="button"
                        class="btn-spj-filter {{ $jumlahFilterAktif > 0 ? 'is-on' : '' }}"
                        id="spjFilterBtn"
                        aria-haspopup="true"
                        aria-expanded="false"
                    >
                        <i class="fas fa-filter"></i>
                        Filter

                        @if($jumlahFilterAktif > 0)
                            <span class="spj-filter-badge">{{ $jumlahFilterAktif }}</span>
                        @endif
                    </button>


                    <div
                        class="spj-filter-pop"
                        id="spjFilterPop"
                        role="dialog"
                        aria-label="Filter status SPJ"
                    >

                        <div class="spj-filter-pop-title">
                            Status SPJ
                        </div>


                        <label class="spj-filter-opt">
                            <input
                                type="radio"
                                name="status"
                                value=""
                                {{ $statusAktif ? '' : 'checked' }}
                            >
                            <span class="spj-filter-radio"></span>
                            <span class="spj-filter-dot" style="background:#888780;"></span>
                            Semua status
                            <span class="spj-filter-count">{{ $jumlahTotal }}</span>
                        </label>


                        @foreach($opsiStatus as $opsi)

                            <label class="spj-filter-opt">
                                <input
                                    type="radio"
                                    name="status"
                                    value="{{ $opsi['v'] }}"
                                    {{ $statusAktif === $opsi['v'] ? 'checked' : '' }}
                                >
                                <span class="spj-filter-radio"></span>
                                <span
                                    class="spj-filter-dot"
                                    style="background: {{ $opsi['c'] }};"
                                ></span>
                                {{ $opsi['l'] }}
                                <span class="spj-filter-count">{{ $opsi['n'] }}</span>
                            </label>

                        @endforeach


                        {{-- FILTER BAGIAN: kosong = semua. Hanya admin.
                             Perekonomian + SDA tampil sebagai SATU pilihan.
                             Kotak centangnya tidak punya name; id Bagian dikirim
                             lewat input hidden bagian[] yang dibuat oleh script
                             di bawah saat form disubmit. --}}

                        @if($isAdminHalaman)

                            <div class="spj-filter-section">

                                <div class="spj-filter-pop-title">
                                    Bagian yang saya pegang
                                </div>

                                <div class="spj-filter-list">

                                    <label class="spj-filter-opt">
                                        <input
                                            type="checkbox"
                                            id="spjBagianSemua"
                                            {{ count($bagianAktif) === 0 ? 'checked' : '' }}
                                        >
                                        <span class="spj-filter-check"></span>
                                        Semua Bagian
                                    </label>

                                    @foreach($grupBagian as $grup)

                                        <label class="spj-filter-opt">
                                            <input
                                                type="checkbox"
                                                class="spj-bagian-kotak"
                                                data-ids="{{ implode(',', $grup['ids']) }}"
                                                {{ count(array_intersect($grup['ids'], $bagianAktif)) > 0 ? 'checked' : '' }}
                                            >
                                            <span class="spj-filter-check"></span>
                                            {{ $grup['label'] }}
                                            <span class="spj-filter-count">{{ $grup['n'] }}</span>
                                        </label>

                                    @endforeach

                                </div>

                                <p class="spj-filter-hint">
                                    Pilihan Bagian diingat untuk akun Anda. Ini hanya filter
                                    tampilan, Bagian lain tetap bisa dilihat kapan saja.
                                </p>

                            </div>

                        @endif


                        <div class="spj-filter-actions">

                            <a
                                href="{{ route('spj.index', array_filter(['search' => request('search'), 'filter_bagian' => $isAdminHalaman ? 1 : null])) }}#daftar-spj"
                                class="btn-spj-search-reset"
                            >
                                Reset
                            </a>

                            <button
                                type="submit"
                                class="btn-spj-search-submit"
                            >
                                Terapkan
                            </button>

                        </div>

                    </div>

                </div>


                <button
                    type="submit"
                    class="btn-spj-search-submit"
                >
                    <i class="fas fa-search"></i>
                    Cari
                </button>


                @if(request('search') || $statusAktif)

                    <a
                        href="{{ route('spj.index') }}#daftar-spj"
                        class="btn-spj-search-reset"
                    >
                        <i class="fas fa-rotate-left"></i>
                        Reset
                    </a>

                @endif


                @if($statusAktif)

                    <div class="spj-filter-chip">

                        Status:

                        <strong>
                            {{ $labelStatus[$statusAktif] }}
                        </strong>

                        <a
                            href="{{ route('spj.index', array_filter(['search' => request('search')])) }}#daftar-spj"
                            aria-label="Hapus filter status"
                            title="Hapus filter status"
                        >
                            &times;
                        </a>

                    </div>

                @endif


                @if($isAdminHalaman && count($bagianAktif) > 0)

                    <div class="spj-filter-chip">

                        Bagian:

                        <strong>
                            {{ $labelBagianAktif }}
                        </strong>

                        <a
                            href="{{ route('spj.index', array_filter(['search' => request('search'), 'status' => $statusAktif, 'filter_bagian' => 1])) }}#daftar-spj"
                            aria-label="Tampilkan semua Bagian"
                            title="Tampilkan semua Bagian"
                        >
                            &times;
                        </a>

                    </div>

                @endif

            </form>

        </div>


        {{-- =================================================
             TABLE
        ================================================== --}}

        <div class="spj-table-wrapper">

            <table class="spj-table">

                <thead>

                    <tr>

                        <th class="spj-no">
                            No
                        </th>

                        <th class="spj-kode">
                            Kode
                        </th>

                        <th class="spj-pengaju">
                            Pengaju
                        </th>

                        <th>
                            Kegiatan / Sub Kegiatan
                        </th>

                        <th class="spj-tanggal">
                            Tanggal
                        </th>

                        <th class="spj-update">
                            Update
                        </th>

                        <th class="spj-aksi">
                            Aksi
                        </th>

                    </tr>

                </thead>


                <tbody>

                    @forelse($spjs as $spj)

                        @php

                            $statusSpj = strtolower(
                                trim(
                                    (string) (
                                        $spj->status ?? ''
                                    )
                                )
                            );


                            if ($statusSpj === 'disetujui') {
                                $statusSpj = 'menunggu_spj';
                            }


                            $kodeSpj =
                                $spj->kode_spj
                                ??
                                $spj->nomor_spj
                                ??
                                $spj->id_spj
                                ??
                                (
                                    'SPJ/' .
                                    date('Y') .
                                    '/' .
                                    str_pad(
                                        $spj->id,
                                        3,
                                        '0',
                                        STR_PAD_LEFT
                                    )
                                );


                            $namaKegiatan =
                                $spj->nama_kegiatan
                                ??
                                optional($spj->kegiatan)->nama_kegiatan
                                ??
                                optional(
                                    optional($spj->subKegiatan)->kegiatan
                                )->nama_kegiatan
                                ??
                                '-';


                            /*
                             * PERNAH REVISI
                             *
                             * Flag ini datang dari SpjController::index()
                             * lewat withExists('riwayats as pernah_revisi').
                             * Dipakai untuk membedakan SPJ yang statusnya
                             * "menunggu" karena baru pertama kali diajukan,
                             * vs SPJ yang "menunggu" karena baru saja
                             * dikirim ulang setelah revisi (bendahara klik
                             * "Kirim Semua Perbaikan").
                             */

                            $pernahRevisi =
                                (bool) ($spj->pernah_revisi ?? false);


                            switch ($statusSpj) {

                                case 'revisi':

                                    $dotClass = 'spj-dot-red';
                                    $textClass = 'spj-status-text-red';
                                    $statusLabel = 'Revisi';

                                    break;


                                case 'menunggu_spj':

                                    /*
                                     * Nama case harus 'menunggu_spj' (sama
                                     * dengan hasil rename di atas), bukan
                                     * 'spj'.
                                     */

                                    $dotClass = 'spj-dot-orange';
                                    $textClass = 'spj-status-text-orange';
                                    $statusLabel = 'Menunggu SPJ';

                                    break;


                                case 'cair':

                                    $dotClass = 'spj-dot-teal';
                                    $textClass = 'spj-status-text-teal';
                                    $statusLabel = 'Tahap SPMGU';

                                    break;


                                default:

                                    /*
                                     * Status "menunggu" dipecah jadi 2 label.
                                     * Kalau SPJ ini sebelumnya pernah
                                     * berstatus revisi (artinya sekarang
                                     * adalah kiriman ulang perbaikan dari
                                     * bendahara), tampilkan label & warna
                                     * yang beda dari SPJ yang benar-benar
                                     * baru.
                                     */

                                    if ($statusSpj === 'menunggu' && $pernahRevisi) {

                                        $dotClass = 'spj-dot-orange';
                                        $textClass = 'spj-status-text-orange';
                                        $statusLabel = 'Revisi Dikirim Ulang';

                                    } else {

                                        $dotClass = 'spj-dot-gray';
                                        $textClass = 'spj-status-text-gray';
                                        $statusLabel = 'Belum Dicek';

                                    }

                                    break;

                            }


                            $isAdmin = in_array(
                                auth()->user()->role,
                                ['admin', 'super_admin']
                            );

                        @endphp


                        <tr>


                            {{-- NO --}}

                            <td class="spj-no">

                                @if(method_exists($spjs, 'firstItem'))

                                    {{
                                        ($spjs->firstItem() ?? 1)
                                        + $loop->index
                                    }}

                                @else

                                    {{ $loop->iteration }}

                                @endif

                            </td>


                            {{-- KODE --}}

                            <td class="spj-kode">

                                <div class="spj-code-wrapper">

                                    <div class="spj-code-icon">

                                        <i class="fas fa-file-alt"></i>

                                    </div>

                                    <span class="spj-code-text">

                                        {{ $kodeSpj }}

                                    </span>

                                </div>

                            </td>


                            {{-- PENGAJU --}}

                            <td class="spj-pengaju">

                                <div style="font-weight: 600;">

                                    {{
                                        optional($spj->user)->name
                                        ?? '-'
                                    }}

                                </div>


                                @if(optional($spj->user)->bagian)

                                    <div style="
                                        font-size: 10px;
                                        color: #9298a0;
                                        margin-top: 2px;
                                    ">

                                        {{ optional($spj->user)->bagian }}

                                    </div>

                                @endif

                            </td>


                            {{-- KEGIATAN --}}

                            <td class="spj-kegiatan">

                                <div>
                                    {{ $namaKegiatan }}
                                </div>


                                @if($spj->subKegiatan)

                                    <div
                                        style="
                                            font-size:10px;
                                            color:#9298a0;
                                            margin-top:2px;
                                        "
                                    >

                                        {{ $spj->subKegiatan->kode }}

                                        —

                                        {{ $spj->subKegiatan->nama }}

                                    </div>

                                @endif


                                <div
                                    class="spj-status-indicator mt-1 {{ $textClass }}"
                                >

                                    <span
                                        class="spj-status-dot {{ $dotClass }}"
                                    ></span>

                                    {{ $statusLabel }}

                                </div>

                            </td>


                            {{-- TANGGAL --}}

                            <td class="spj-tanggal">

                                @if($spj->tanggal_pengajuan)

                                    {{
                                        \Carbon\Carbon::parse(
                                            $spj->tanggal_pengajuan
                                        )->format('d-m-Y')
                                    }}

                                @else

                                    -

                                @endif

                            </td>


                            {{-- UPDATE --}}

                            <td class="spj-update">

                                @if($spj->tanggal_update)

                                    {{
                                        \Carbon\Carbon::parse(
                                            $spj->tanggal_update
                                        )->format('d-m-Y')
                                    }}

                                    <div
                                        style="
                                            font-size:9px;
                                            color:#a5aab0;
                                            margin-top:2px;
                                        "
                                    >

                                        {{
                                            \Carbon\Carbon::parse(
                                                $spj->tanggal_update
                                            )->format('H:i')
                                        }}

                                    </div>

                                @elseif($spj->tanggal_pengajuan)

                                    {{
                                        \Carbon\Carbon::parse(
                                            $spj->tanggal_pengajuan
                                        )->format('d-m-Y')
                                    }}

                                @else

                                    -

                                @endif

                            </td>


                            {{-- AKSI --}}

                            <td class="spj-aksi">

                                <div class="spj-aksi-wrap">


                                    {{-- =================================================
                                         STATUS ACTION
                                    ================================================== --}}


                                    @if($statusSpj === 'menunggu_spj')

                                        <a
                                            href="{{
                                                route(
                                                    $isAdmin
                                                        ? 'admin.spj.show'
                                                        : 'spj.show',
                                                    $spj->id
                                                )
                                            }}"
                                            class="btn-spj-icon btn-spj-menunggu-spj"
                                            title="Menunggu SPJ"
                                        >

                                            <i class="fas fa-hourglass-half"></i>

                                            <span>
                                                Menunggu SPJ
                                            </span>

                                        </a>


                                    @elseif($statusSpj === 'cair')

                                        <a
                                            href="{{
                                                route(
                                                    $isAdmin
                                                        ? 'admin.spj.show'
                                                        : 'spj.show',
                                                    $spj->id
                                                )
                                            }}"
                                            class="btn-spj-icon btn-spj-cair"
                                            title="Tahap SPMGU"
                                        >

                                            <i class="fas fa-money-bill-wave"></i>

                                            <span>
                                                Tahap SPMGU
                                            </span>

                                        </a>


                                    @elseif($isAdmin)


                                        @if($statusSpj === 'revisi')

                                            <a
                                                href="{{
                                                    route(
                                                        'admin.spj.show',
                                                        $spj->id
                                                    )
                                                }}"
                                                class="btn-spj-icon btn-spj-revisi"
                                                title="Revisi"
                                            >

                                                <i class="fas fa-edit"></i>

                                                <span>
                                                    Revisi
                                                </span>

                                            </a>


                                        @elseif($statusSpj === 'menunggu' && $pernahRevisi)

                                            {{--
                                                Tombol khusus untuk SPJ yang baru saja
                                                dikirim ulang setelah revisi, supaya admin
                                                tidak melihatnya sebagai pengajuan baru
                                                biasa ("Lihat") dan sadar perlu mengecek
                                                ulang perbaikan pengaju.
                                            --}}

                                            <a
                                                href="{{
                                                    route(
                                                        'admin.spj.show',
                                                        $spj->id
                                                    )
                                                }}"
                                                class="btn-spj-icon btn-spj-cek-ulang"
                                                title="Perbaikan sudah dikirim ulang, perlu dicek lagi"
                                            >

                                                <i class="fas fa-rotate"></i>

                                                <span>
                                                    Cek Perbaikan
                                                </span>

                                            </a>


                                        @else

                                            <a
                                                href="{{
                                                    route(
                                                        'admin.spj.show',
                                                        $spj->id
                                                    )
                                                }}"
                                                class="btn-spj-icon btn-spj-lihat"
                                                title="Lihat"
                                            >

                                                <i class="fas fa-check"></i>

                                                <span>
                                                    Lihat
                                                </span>

                                            </a>

                                        @endif


                                    @else


                                        @if($statusSpj === 'revisi')

                                            <a
                                                href="{{
                                                    route(
                                                        'spj.show',
                                                        $spj->id
                                                    )
                                                }}"
                                                class="btn-spj-icon btn-spj-perbaiki"
                                                title="Perbaiki Dokumen"
                                            >

                                                <i class="fas fa-file-upload"></i>

                                                <span>
                                                    Perbaiki Dokumen
                                                </span>

                                            </a>


                                        @else

                                            <a
                                                href="{{
                                                    route(
                                                        'spj.show',
                                                        $spj->id
                                                    )
                                                }}"
                                                class="btn-spj-icon btn-spj-lihat"
                                                title="Lihat Detail"
                                            >

                                                <i class="fas fa-eye"></i>

                                                <span>
                                                    Lihat Detail
                                                </span>

                                            </a>

                                        @endif

                                    @endif


                                    {{-- =================================================
                                         EXPORT
                                    ================================================== --}}

                                    <a
                                        href="{{ route('spj.export') }}?ids[]={{ $spj->id }}"
                                        class="btn-spj-icon btn-spj-export"
                                        title="Export SPJ ini"
                                    >

                                        <i class="fas fa-file-excel"></i>

                                        <span>
                                            Export
                                        </span>

                                    </a>


                                    {{-- =================================================
                                         HAPUS

                                         Form ini tidak langsung terkirim: pop-up
                                         SweetAlert meminta ALASAN dulu, lalu mengisi
                                         input hidden "alasan_hapus" sebelum submit.
                                         Alasan dikirim ke notifikasi bagian pengaju.
                                    ================================================== --}}

                                    @if($isAdmin)

                                        <form
                                            action="{{ route('admin.spj.destroy', $spj->id) }}"
                                            method="POST"
                                            class="form-hapus-spj"
                                            data-kode="{{ $kodeSpj }}"
                                            data-bagian="{{ optional($spj->user)->bagian ?? '' }}"
                                        >

                                            @csrf

                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="btn-spj-icon btn-spj-hapus"
                                                title="Hapus SPJ"
                                            >

                                                <i class="fas fa-trash"></i>

                                                <span>
                                                    Hapus
                                                </span>

                                            </button>

                                        </form>

                                    @endif


                                </div>

                            </td>

                        </tr>


                    @empty


                        <tr>

                            <td
                                colspan="7"
                                class="spj-empty"
                            >

                                <div class="spj-empty-icon">

                                    <i class="fas fa-folder-open"></i>

                                </div>

                                <div>

                                    @if(request('search') || $statusAktif || count($bagianAktif) > 0)

                                        Tidak ada SPJ yang sesuai dengan filter.

                                    @else

                                        Belum ada data SPJ.

                                    @endif

                                </div>

                            </td>

                        </tr>


                    @endforelse

                </tbody>

            </table>

        </div>


        {{-- =================================================
             PAGINATION
        ================================================== --}}

        @if(method_exists($spjs, 'hasPages'))

            @if($spjs->hasPages())

                <div class="spj-pagination">

                    <div class="spj-pagination-info">

                        Menampilkan

                        <strong>
                            {{ $spjs->firstItem() }}
                        </strong>

                        -

                        <strong>
                            {{ $spjs->lastItem() }}
                        </strong>

                        dari

                        <strong>
                            {{ $spjs->total() }}
                        </strong>

                        data

                    </div>


                    <div>

                        {{
                            $spjs
                                ->withQueryString()
                                ->fragment('daftar-spj')
                                ->links()
                        }}

                    </div>

                </div>


            @elseif($spjs->count() > 0)


                <div class="spj-pagination">

                    <div class="spj-pagination-info">

                        Menampilkan

                        <strong>
                            1
                        </strong>

                        -

                        <strong>
                            {{ $spjs->count() }}
                        </strong>

                        dari

                        <strong>
                            {{ $spjs->count() }}
                        </strong>

                        data

                    </div>

                </div>


            @endif


        @else


            <div class="spj-pagination">

                <div class="spj-pagination-info">

                    Menampilkan

                    <strong>
                        {{ $spjs->count() }}
                    </strong>

                    data

                </div>

            </div>


        @endif


    </div>

</div>


{{-- =========================================================
     SWEETALERT SUCCESS
========================================================= --}}

@if(session('success'))

<script>

document.addEventListener('DOMContentLoaded', function () {

    if (typeof Swal === 'undefined') {

        alert(@json(session('success')));

        return;
    }


    Swal.fire({

        icon: 'success',

        title: 'Berhasil',

        text: @json(session('success')),

        confirmButtonText: 'OK',

        customClass: {
            popup: 'spj-message-popup'
        },

        heightAuto: false,

        allowOutsideClick: false,

        scrollbarPadding: false

    });

});

</script>

@endif


{{-- =========================================================
     SWEETALERT ERROR
========================================================= --}}

@if(session('error'))

<script>

document.addEventListener('DOMContentLoaded', function () {

    if (typeof Swal === 'undefined') {

        alert(@json(session('error')));

        return;
    }


    Swal.fire({

        icon: 'error',

        title: 'Gagal',

        text: @json(session('error')),

        confirmButtonText: 'OK',

        customClass: {
            popup: 'spj-message-popup'
        },

        heightAuto: false,

        allowOutsideClick: false,

        scrollbarPadding: false

    });

});

</script>

@endif


{{-- =========================================================
     SWEETALERT ERROR VALIDASI ALASAN HAPUS (BARU)

     Jaga-jaga: kalau server menolak alasan_hapus (kosong /
     kurang dari 5 karakter / lebih dari 150 karakter), pesannya
     ditampilkan di sini supaya admin tahu kenapa SPJ tidak
     terhapus.
========================================================= --}}

@if($errors->has('alasan_hapus'))

<script>

document.addEventListener('DOMContentLoaded', function () {

    if (typeof Swal === 'undefined') {

        alert(@json($errors->first('alasan_hapus')));

        return;
    }


    Swal.fire({

        icon: 'error',

        title: 'SPJ Belum Dihapus',

        text: @json($errors->first('alasan_hapus')),

        confirmButtonText: 'OK',

        customClass: {
            popup: 'spj-message-popup'
        },

        heightAuto: false,

        allowOutsideClick: false,

        scrollbarPadding: false

    });

});

</script>

@endif


{{-- =========================================================
     SWEETALERT HAPUS SPJ + ALASAN WAJIB

     POPUP NORMAL DI TENGAH LAYAR
     TIDAK LAGI MENGGUNAKAN target: tabelSpj

     BARU: ada kotak isian "Alasan penghapusan" (wajib,
     5–150 karakter, sama dengan validasi di SpjController@destroy).
     Isinya dimasukkan ke input hidden "alasan_hapus" lalu form
     disubmit. Alasan ini dikirim sebagai notifikasi ke bagian
     pengaju SPJ.
========================================================= --}}

@if(auth()->check() && in_array(auth()->user()->role, ['admin', 'super_admin']))

<script>

document.addEventListener('DOMContentLoaded', function () {

    const ALASAN_MIN = 5;
    const ALASAN_MAX = 150;


    /*
     * Pasang nilai alasan ke form (input hidden), lalu kirim.
     * Kalau input hidden sudah ada (mis. submit ulang), nilainya
     * ditimpa, bukan dibuat dobel.
     */

    const kirimForm = function (form, alasan) {

        let input = form.querySelector('input[name="alasan_hapus"]');

        if (!input) {

            input = document.createElement('input');

            input.type = 'hidden';

            input.name = 'alasan_hapus';

            form.appendChild(input);

        }

        input.value = alasan;


        sessionStorage.setItem(
            'spjScrollPosition',
            window.scrollY
        );

        HTMLFormElement.prototype.submit.call(form);

    };


    document.querySelectorAll('.form-hapus-spj').forEach(function (form) {

        form.addEventListener('submit', function (event) {

            event.preventDefault();


            const kode =
                form.dataset.kode || 'SPJ ini';

            const bagian =
                form.dataset.bagian || '';


            /* =====================================================
               FALLBACK JIKA SWEETALERT TIDAK TERSEDIA
            ===================================================== */

            if (typeof Swal === 'undefined') {

                const alasanPrompt = prompt(

                    'Yakin mau menghapus ' +
                    kode +
                    '?\n\n' +

                    'Semua data terkait SPJ ini akan ikut terhapus permanen.\n\n' +

                    'Tulis alasan penghapusan (' +
                    ALASAN_MIN + '-' + ALASAN_MAX +
                    ' karakter). Alasan ini akan dikirim ke bagian pengaju:'

                );


                if (alasanPrompt === null) {

                    return;

                }


                const alasanBersih = alasanPrompt.trim();


                if (
                    alasanBersih.length < ALASAN_MIN ||
                    alasanBersih.length > ALASAN_MAX
                ) {

                    alert(
                        'Alasan harus diisi ' +
                        ALASAN_MIN + '-' + ALASAN_MAX +
                        ' karakter. SPJ belum dihapus.'
                    );

                    return;

                }


                kirimForm(form, alasanBersih);

                return;

            }


            /* =====================================================
               SWEETALERT + KOTAK ALASAN
            ===================================================== */

            Swal.fire({

                icon: 'warning',

                title: 'Hapus SPJ?',

                html:

                    'Yakin mau menghapus ' +

                    '<strong>' +

                    kode +

                    '</strong>?' +

                    '<small>' +

                    'Semua data terkait seperti dokumen, realisasi, ' +

                    'riwayat, dan sub kegiatan akan ikut terhapus permanen. ' +

                    (
                        bagian !== ''
                            ? ('Bagian <strong>' + bagian + '</strong> ')
                            : 'Bagian pengaju '
                    ) +

                    'akan menerima notifikasi berisi alasan di bawah ini.' +

                    '</small>',


                input: 'textarea',

                inputLabel: 'Alasan penghapusan (wajib)',

                inputPlaceholder: 'Tulis alasan SPJ ini dihapus...',

                inputAttributes: {

                    maxlength: String(ALASAN_MAX),

                    'aria-label': 'Alasan penghapusan SPJ'

                },

                inputValidator: function (value) {

                    const alasan = (value || '').trim();

                    if (alasan.length < ALASAN_MIN) {

                        return 'Alasan wajib diisi, minimal ' + ALASAN_MIN + ' karakter.';

                    }

                    if (alasan.length > ALASAN_MAX) {

                        return 'Alasan maksimal ' + ALASAN_MAX + ' karakter.';

                    }

                },


                showCancelButton: true,

                confirmButtonText: 'Ya, Hapus',

                cancelButtonText: 'Batal',

                reverseButtons: true,


                customClass: {

                    popup: 'spj-delete-popup'

                },


                buttonsStyling: true,


                heightAuto: false,

                allowOutsideClick: false,

                allowEscapeKey: true,

                scrollbarPadding: false,


                showClass: {

                    popup: 'swal2-show'

                },


                hideClass: {

                    popup: 'swal2-hide'

                }

            }).then(function (result) {

                if (result.isConfirmed) {

                    kirimForm(form, (result.value || '').trim());

                }

            });

        });

    });

});

</script>

@endif

{{-- =========================================================
     RESTORE SCROLL POSITION SETELAH HAPUS SPJ
     Supaya halaman tidak balik ke atas setelah form hapus
     di-submit dan halaman reload.
========================================================= --}}

<script>

document.addEventListener('DOMContentLoaded', function () {

    const savedPosition =
        sessionStorage.getItem('spjScrollPosition');

    if (savedPosition !== null) {

        window.scrollTo(0, parseInt(savedPosition, 10));

        sessionStorage.removeItem('spjScrollPosition');

    }

});

</script>

{{-- =========================================================
     PANEL FILTER STATUS (tombol Filter)
     Buka/tutup panel; klik di luar atau tekan Esc menutupnya.
========================================================= --}}

<script>

document.addEventListener('DOMContentLoaded', function () {

    const wrap = document.getElementById('spjFilterWrap');
    const btn = document.getElementById('spjFilterBtn');
    const pop = document.getElementById('spjFilterPop');

    if (!wrap || !btn || !pop) {
        return;
    }

    const tutup = function () {
        pop.classList.remove('is-open');
        btn.setAttribute('aria-expanded', 'false');
    };

    btn.addEventListener('click', function (event) {
        event.stopPropagation();

        const terbuka = pop.classList.toggle('is-open');

        btn.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
    });

    document.addEventListener('click', function (event) {
        if (!wrap.contains(event.target)) {
            tutup();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            tutup();
        }
    });


    // FILTER BAGIAN: "Semua Bagian" aktif kalau tidak ada Bagian dicentang;
    // mencentang "Semua Bagian" mengosongkan pilihan Bagian lain.
    // Pilihan gabungan (Perekonomian & SDA) membawa lebih dari satu id
    // lewat atribut data-ids; id-nya dikirim sebagai bagian[] saat submit.

    const semuaBagian = document.getElementById('spjBagianSemua');
    const kotakBagian = pop.querySelectorAll('.spj-bagian-kotak');
    const formCari = document.getElementById('spjSearchForm');

    if (semuaBagian) {

        const sinkron = function () {
            semuaBagian.checked = Array.prototype.every.call(
                kotakBagian,
                function (kotak) {
                    return !kotak.checked;
                }
            );
        };

        semuaBagian.addEventListener('change', function () {
            if (semuaBagian.checked) {
                kotakBagian.forEach(function (kotak) {
                    kotak.checked = false;
                });
            } else {
                sinkron();
            }
        });

        kotakBagian.forEach(function (kotak) {
            kotak.addEventListener('change', sinkron);
        });

    }

    if (formCari && kotakBagian.length > 0) {

        formCari.addEventListener('submit', function () {

            // Hapus input bagian[] buatan submit sebelumnya (kalau ada).
            formCari
                .querySelectorAll('input[data-bagian-generated]')
                .forEach(function (el) {
                    el.remove();
                });

            kotakBagian.forEach(function (kotak) {

                if (!kotak.checked) {
                    return;
                }

                (kotak.dataset.ids || '')
                    .split(',')
                    .forEach(function (id) {

                        id = id.trim();

                        if (id === '') {
                            return;
                        }

                        const hidden = document.createElement('input');

                        hidden.type = 'hidden';
                        hidden.name = 'bagian[]';
                        hidden.value = id;
                        hidden.setAttribute('data-bagian-generated', '1');

                        formCari.appendChild(hidden);

                    });

            });

        });

    }

});

</script>

@endsection