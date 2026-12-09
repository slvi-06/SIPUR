@extends('layouts.app')

@section('title', 'Ajukan SPJ - SIPUR')

@section('content')

@php
    /*
     * $masterKegiatan dikirim controller. Bentuk yang dipakai:
     * [
     *   { id, kode, nama, sub: [
     *       { id, kode, nama, pagu_anggaran, sisa_pagu,
     *         uraian_master: [   <-- uraian belanja dari master admin
     *             { kode_rekening, uraian, anggaran,
     *               akumulasi_spj_sebelumnya,
     *               jumlah_periode_ini_excel,   <-- nilai awal dari Excel (boleh null)
     *               tanggal_input }
     *         ]
     *       }
     *   ] }
     * ]
     * tanggal_input = kapan admin memasukkan/mengubah baris itu (string siap tampil,
     * contoh "21 Nov 2026, 14:05").
     */
    $masterKegiatan = $masterKegiatan ?? [];

    $bagianUser = optional(auth()->user()->bagian)->nama
        ?? (is_string(auth()->user()->bagian) ? auth()->user()->bagian : '-');

    // Daftar dokumen per baris Uraian Belanja, dikelompokkan per kategori.
    // [ { kategori: 'DOKUMEN TRANSAKSI', items: [ { key, nama, deskripsi, wajib, untuk }, ... ] }, ... ]
    // `untuk` (opsional) = jenis SPJ yang memakai dokumen ini, mis. ['GU'], ['LS'] atau ['GU','LS'].
    // Item tanpa `untuk` dianggap berlaku untuk GU dan LS.
    $daftarDokumenUraian = $daftarDokumenUraian ?? [];

    // Jenis SPJ terpilih (GU / LS). Default GU supaya perilaku lama tidak berubah.
    $jenisSpjAwal = strtoupper(old('jenis_spj', 'GU'));
    if (!in_array($jenisSpjAwal, ['GU', 'LS'], true)) {
        $jenisSpjAwal = 'GU';
    }

    $tidakAdaKegiatan = count($masterKegiatan) === 0;
@endphp

<style>
.spj-create-wrapper{--c-primary:#2457d6;--c-primary-600:#1d47b3;--c-primary-50:#eef3ff;--c-primary-100:#dbe6ff;--c-ink:#14213d;--c-text:#334155;--c-muted:#7a8699;--c-line:#e4e9f1;--c-line-soft:#eff2f7;--c-field:#c5d0e3;--c-surface:#fff;--c-surface-2:#f6f8fc;--c-ok:#0f9d6b;--c-ok-bg:#e8f8f1;--c-ok-line:#b7ead4;--c-warn:#c2410c;--c-warn-bg:#fff4e8;--c-warn-line:#fcd9b0;--c-danger:#dc2626;--c-danger-bg:#fdecec;--c-danger-line:#f8c4c4;--r-card:20px;--r-block:16px;--r-field:11px;--r-chip:999px;--shadow-card:0 1px 2px rgba(20,33,61,.04),0 8px 24px -8px rgba(20,33,61,.08);--shadow-pop:0 24px 60px -12px rgba(20,33,61,.30);padding:32px 30px 48px;max-width:1300px;margin:0 auto;width:100%;color:var(--c-text)}
body:has(.spj-create-wrapper) .container{max-width:100%!important;width:100%}
.spj-create-wrapper h3{color:var(--c-ink);letter-spacing:-.02em;font-size:26px}
@media (prefers-reduced-motion:reduce){.spj-create-wrapper *{transition:none!important;animation:none!important}}

/* KARTU */
.spj-create-card{background:var(--c-surface);border:1px solid var(--c-line);border-radius:var(--r-card);box-shadow:var(--shadow-card);overflow:hidden;margin-bottom:24px}
.spj-section-header{padding:20px 26px 18px;border-bottom:1px solid var(--c-line-soft);background:linear-gradient(180deg,#fbfcff 0%,#fff 100%)}
.spj-section-title{margin:0;font-size:17px;font-weight:700;color:var(--c-ink);letter-spacing:-.01em;vertical-align:middle}
.spj-section-subtitle{margin:6px 0 0 46px;font-size:13px;line-height:1.55;color:var(--c-muted)}
.spj-section-number{width:34px;height:34px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;background:var(--c-primary);color:#fff;font-weight:700;font-size:14px;margin-right:12px;vertical-align:middle;box-shadow:0 6px 14px -6px rgba(36,87,214,.6)}
.spj-section-body{padding:26px;min-width:0}

/* FORM */
.spj-create-wrapper .form-label{font-weight:600;font-size:13px;color:var(--c-ink);margin-bottom:7px}
.spj-create-wrapper .form-control,.spj-create-wrapper .form-select{min-height:44px;border-radius:var(--r-field);border:1px solid var(--c-field);background-color:var(--c-surface);color:var(--c-ink);font-size:14px;transition:border-color .15s ease,box-shadow .15s ease,background-color .15s ease}
.spj-create-wrapper .form-control:hover:not([readonly]),.spj-create-wrapper .form-select:hover{border-color:#a9b9d6}
.spj-create-wrapper .form-control:focus,.spj-create-wrapper .form-select:focus{border-color:var(--c-primary);box-shadow:0 0 0 4px rgba(36,87,214,.12);outline:none}
/* Field terkunci: biru muda, supaya jelas beda dari background kartu */
.spj-create-wrapper .form-control[readonly]{background-color:#e3ecff;color:var(--c-ink);font-weight:600;border:1px solid #b5c8f0;cursor:default}
.spj-create-wrapper .form-control[readonly]:focus{box-shadow:none;border-color:#b5c8f0}
.spj-create-wrapper .form-control:disabled{background-color:var(--c-surface-2);cursor:not-allowed}
.jenis-spj-hint{margin-top:8px;font-size:12px;line-height:1.55;color:var(--c-muted)}

/* TOMBOL */
.spj-create-wrapper .btn{font-weight:600;transition:background-color .15s ease,border-color .15s ease,box-shadow .15s ease,transform .15s ease,color .15s ease}
.spj-create-wrapper .btn:focus-visible{outline:3px solid rgba(36,87,214,.35);outline-offset:2px}
.spj-create-wrapper .btn-primary{background:var(--c-primary);border-color:var(--c-primary);box-shadow:0 6px 16px -8px rgba(36,87,214,.8)}
.spj-create-wrapper .btn-primary:hover,.spj-create-wrapper .btn-primary:focus{background:var(--c-primary-600);border-color:var(--c-primary-600);transform:translateY(-1px)}
.spj-create-wrapper .btn-primary:active{transform:translateY(0)}
.spj-create-wrapper .btn-primary:disabled{background:#9fb3e6;border-color:#9fb3e6;box-shadow:none;transform:none}
.spj-create-wrapper .btn-light{background:var(--c-surface);border:1px solid var(--c-line);color:var(--c-text)}
.spj-create-wrapper .btn-light:hover{background:var(--c-surface-2);border-color:#c9d3e3}
.spj-create-wrapper .btn-outline-primary{color:var(--c-primary);border-color:var(--c-primary-100);background:var(--c-primary-50)}
.spj-create-wrapper .btn-outline-primary:hover{background:var(--c-primary);border-color:var(--c-primary);color:#fff}
.spj-create-wrapper .btn-outline-primary:disabled{opacity:.5}
.spj-create-wrapper .btn-outline-danger{color:var(--c-danger);border-color:var(--c-danger-line);background:var(--c-danger-bg)}
.spj-create-wrapper .btn-outline-danger:hover{background:var(--c-danger);border-color:var(--c-danger);color:#fff}
.btn-add{border-radius:10px;font-size:12.5px;font-weight:600;white-space:nowrap;padding:8px 14px}
.btn-delete{width:36px;height:36px;padding:0;border-radius:10px;display:inline-flex;align-items:center;justify-content:center}
.btn-add-kegiatan,.btn-add-more{border-radius:var(--r-field);border:1.5px dashed #bccaea;color:var(--c-primary);font-size:13px;font-weight:600;background:transparent;padding:11px 14px}
.btn-add-more{margin-top:14px}
.btn-add-kegiatan:hover,.btn-add-more:hover{background:var(--c-primary-50);border-color:var(--c-primary);color:var(--c-primary)}
.btn-add-kegiatan:disabled,.btn-add-more:disabled{opacity:.5;cursor:not-allowed}

/* ALERT */
.spj-create-wrapper .alert{border-radius:var(--r-block);border-width:1px;font-size:13.5px}
.kegiatan-not-set-alert{display:flex;gap:14px;align-items:flex-start;border:1px solid var(--c-warn-line);background:var(--c-warn-bg);color:#8a3a0c;border-radius:var(--r-block);padding:18px 20px;font-size:13.5px;line-height:1.55;margin-bottom:4px}
.kegiatan-not-set-alert i{margin-top:3px;color:var(--c-warn)}

/* KEGIATAN */
.kegiatan-blocks-list{display:flex;flex-direction:column;gap:20px;min-width:0}
.kegiatan-block{border:1px solid var(--c-line);border-radius:var(--r-block);padding:20px;background:var(--c-surface-2);min-width:0}
.kegiatan-block-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:16px}
.kegiatan-block-head-left{display:flex;align-items:center;gap:10px}
.kegiatan-block-number{min-width:28px;height:28px;padding:0 6px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;background:var(--c-ink);color:#fff;font-size:12px;font-weight:700;font-variant-numeric:tabular-nums}
.kegiatan-block-title{font-size:14px;font-weight:700;color:var(--c-ink);text-transform:none;letter-spacing:-.005em}

/* SUB KEGIATAN */
.sub-kegiatan-wrap{border-left:2px solid var(--c-primary-100);margin-left:8px;padding:18px 0 0 22px;margin-top:8px;min-width:0}
.sub-list-label{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;color:var(--c-ink);font-size:13.5px;font-weight:600;margin-bottom:14px}
.sub-list-label-left{display:flex;align-items:center;gap:8px}
.sub-list-count{min-width:24px;height:24px;padding:0 8px;border-radius:var(--r-chip);display:inline-flex;align-items:center;justify-content:center;background:var(--c-primary-50);color:var(--c-primary);font-size:11.5px;font-weight:700}
.sub-card-list{display:flex;flex-direction:column;gap:14px;min-width:0}
.sub-card{border:1px solid var(--c-line);border-radius:14px;padding:20px;background:var(--c-surface);box-shadow:0 1px 2px rgba(20,33,61,.03);min-width:0}
.sub-card-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px}
.sub-card-number{display:inline-flex;align-items:center;justify-content:center;min-width:28px;height:28px;padding:0 6px;border-radius:8px;background:var(--c-primary-50);color:var(--c-primary);font-size:12px;font-weight:700;font-variant-numeric:tabular-nums}
.sub-card-row{display:grid;gap:14px;margin-bottom:14px;min-width:0}
.sub-card-row>*{min-width:0}
.sub-card-row:last-child{margin-bottom:0}
.sub-card-row.row-kode-nama{grid-template-columns:minmax(140px,.9fr) minmax(0,2fr)}
.sub-card-row.row-single{grid-template-columns:minmax(0,1fr)}
.sub-card small.form-label{display:block}
@media (max-width:620px){.sub-card-row.row-kode-nama{grid-template-columns:minmax(0,1fr)}}

/* SISA PAGU */
.sisa-pagu-info{display:none;margin-top:10px;padding:10px 14px;border-radius:var(--r-field);font-size:12.5px;font-weight:600;line-height:1.5}
.sisa-pagu-info.is-visible{display:block}
.sisa-pagu-info.is-ok{background:var(--c-ok-bg);color:#0b7a53;border:1px solid var(--c-ok-line)}
.sisa-pagu-info.is-warning{background:var(--c-warn-bg);color:var(--c-warn);border:1px solid var(--c-warn-line)}
/* Netral: sisa pagu tersedia, tapi belum ada nominal yang diajukan */
.sisa-pagu-info.is-info{background:var(--c-primary-50);color:var(--c-primary-600);border:1px solid var(--c-primary-100)}
/* Pagu belum diisi admin / sisa pagu habis: Sub Kegiatan belum bisa diajukan */
.sisa-pagu-info.is-unset{background:var(--c-danger-bg);color:var(--c-danger);border:1px solid var(--c-danger-line)}
.rp-group{display:flex;align-items:stretch}
.rp-prefix{display:flex;align-items:center;padding:0 13px;border:1px solid var(--c-field);border-right:0;border-radius:var(--r-field) 0 0 var(--r-field);background:#e3ecff;color:var(--c-primary-600);font-size:12px;font-weight:700}
.spj-create-wrapper .rp-group .form-control{border-radius:0 var(--r-field) var(--r-field) 0;text-align:right;font-weight:600;font-variant-numeric:tabular-nums}

/* URAIAN BELANJA */
.uraian-belanja-block{border-top:1px solid var(--c-line-soft);padding-top:18px;margin-top:6px}
.uraian-belanja-block .btn-ambil-anggaran,.uraian-belanja-block .btn-tambah-baris-uraian{border-radius:10px;font-size:12.5px;font-weight:600;white-space:nowrap}
.uraian-belanja-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.uraian-belanja-status{min-height:16px;margin-bottom:10px}
.uraian-belanja-status.is-error{color:var(--c-danger)!important;font-weight:600}
.uraian-belanja-status.is-success{color:var(--c-ok)!important;font-weight:600}
.uraian-belanja-empty{font-size:12.5px;line-height:1.6;color:var(--c-muted);background:var(--c-surface-2);border:1.5px dashed #d4dcea;border-radius:var(--r-block);padding:22px 16px;text-align:center}
.uraian-belanja-total-hint{font-size:12px;color:var(--c-primary);margin-top:8px}
.uraian-belanja-note{font-size:12px;color:var(--c-muted);margin-top:10px}
.uraian-belanja-table-wrap{width:100%;max-width:100%;border:1px solid var(--c-line);border-radius:14px;overflow-x:auto;overflow-y:hidden;background:var(--c-surface)}
.uraian-belanja-table-wrap::-webkit-scrollbar{height:8px}
.uraian-belanja-table-wrap::-webkit-scrollbar-thumb{background:#cbd5e6;border-radius:8px}
table.ub-table{width:100%;min-width:1180px;table-layout:fixed;font-size:13px;border-collapse:collapse;margin-bottom:0}
table.ub-table th{background:var(--c-surface-2);font-size:12px;font-weight:600;text-transform:none;letter-spacing:normal;color:#5f6b7e;text-align:left;padding:12px;border-bottom:1px solid var(--c-line);white-space:normal;word-break:break-word;vertical-align:bottom}
table.ub-table td{padding:8px 10px;border-bottom:1px solid var(--c-line-soft);vertical-align:middle}
table.ub-table tbody tr{transition:background-color .12s ease}
table.ub-table tbody tr:hover{background:#fafbfe}
/* URUTAN KOLOM: 1 Kode Rekening | 2 Dokumen | 3 Uraian | 4 Anggaran | 5 Realisasi Sebelumnya | 6 Realisasi Periode Ini | 7 Sisa Anggaran | 8 Aksi */
table.ub-table th:nth-child(1),table.ub-table td:nth-child(1){width:170px}
table.ub-table th:nth-child(2),table.ub-table td:nth-child(2){width:100px}
table.ub-table th:nth-child(4),table.ub-table td:nth-child(4),table.ub-table th:nth-child(5),table.ub-table td:nth-child(5),table.ub-table th:nth-child(6),table.ub-table td:nth-child(6),table.ub-table th:nth-child(7),table.ub-table td:nth-child(7){width:150px}
table.ub-table th:nth-child(8),table.ub-table td:nth-child(8){width:72px}
table.ub-table tbody tr:last-child td{border-bottom:0}
table.ub-table th.text-end,table.ub-table td.text-end{text-align:right}
table.ub-table th.text-center,table.ub-table td.text-center{text-align:center}
.ub-input{width:100%;min-height:36px;font-size:12.5px;border-radius:9px;border:1px solid var(--c-line);padding:6px 10px;background:var(--c-surface);color:var(--c-ink);box-sizing:border-box;transition:border-color .15s ease,background-color .15s ease,box-shadow .15s ease}
.ub-input.text-end{text-align:right;font-variant-numeric:tabular-nums}
.ub-input[readonly]{background:#e3ecff;border-color:#b5c8f0;color:var(--c-ink);font-weight:600;cursor:default}
/* Kolom yang boleh diisi pengaju (Realisasi Periode Ini; pada baris manual semua kolom isian) */
.ub-input.is-edit{border-color:var(--c-primary);background:var(--c-surface);box-shadow:0 0 0 3px rgba(36,87,214,.10)}
.ub-input.is-edit:focus{outline:none;box-shadow:0 0 0 4px rgba(36,87,214,.18)}
.ub-tgl{display:block;margin-top:4px;font-size:11.5px;line-height:1.4;color:var(--c-muted)}
.ub-tgl.is-manual{color:var(--c-primary);font-weight:600}
.btn-hapus-baris-uraian{width:32px;height:32px;padding:0;border-radius:9px;display:inline-flex;align-items:center;justify-content:center}

/* DOKUMEN PER BARIS (kolom ke-2) */
.uraian-dokumen-cell{display:flex;align-items:center;justify-content:center;gap:12px}
.uraian-dokumen-badge{position:relative;width:32px;height:32px;border-radius:9px;border:1px solid var(--c-line);background:var(--c-surface-2);cursor:pointer;display:inline-flex;align-items:center;justify-content:center;padding:0;flex:0 0 auto;transition:background-color .15s ease,border-color .15s ease}
.uraian-dokumen-badge:hover{background:var(--c-primary-50);border-color:var(--c-primary-100)}
.uraian-dokumen-badge svg{width:15px;height:15px;stroke:#5f6b7e}
.uraian-dokumen-badge .uraian-dokumen-count{position:absolute;top:-7px;right:-10px;min-width:22px;height:17px;padding:0 4px;border-radius:var(--r-chip);font-size:9.5px;font-weight:700;line-height:15px;text-align:center;background:var(--c-surface);color:#5f6b7e;border:1px solid var(--c-line)}
.uraian-dokumen-badge.is-partial .uraian-dokumen-count{background:var(--c-warn-bg);color:var(--c-warn);border-color:var(--c-warn-line)}
.uraian-dokumen-badge.is-complete{background:var(--c-ok-bg);border-color:var(--c-ok-line)}
.uraian-dokumen-badge.is-complete svg{stroke:var(--c-ok)}
.uraian-dokumen-badge.is-complete .uraian-dokumen-count{background:var(--c-ok);color:#fff;border-color:var(--c-ok)}

/* MODAL */
.uraian-dokumen-modal{display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);-webkit-backdrop-filter:blur(4px);backdrop-filter:blur(4px);z-index:1080;align-items:center;justify-content:center;padding:20px}
.uraian-dokumen-modal.is-open{display:flex;animation:modalFade .18s ease-out 1}
.uraian-dokumen-modal.is-open .uraian-dokumen-modal-box{animation:modalPop .22s cubic-bezier(.2,.9,.3,1) 1}
@keyframes modalFade{from{opacity:0}to{opacity:1}}
@keyframes modalPop{from{opacity:0;transform:translateY(12px) scale(.98)}to{opacity:1;transform:translateY(0) scale(1)}}
.uraian-dokumen-modal-box{background:var(--c-surface);border-radius:22px;width:min(660px,calc(100vw - 40px));max-height:min(88vh,740px);display:flex;flex-direction:column;overflow:hidden;box-shadow:var(--shadow-pop)}
.uraian-dokumen-modal-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;padding:20px 24px;border-bottom:1px solid var(--c-line-soft)}
.uraian-dokumen-modal-title{font-weight:700;font-size:17px;color:var(--c-ink);letter-spacing:-.01em}
.uraian-dokumen-modal-subtitle{font-size:12.5px;color:var(--c-muted);margin-top:3px}
.uraian-dokumen-modal-body{padding:18px 24px;overflow-y:auto;background:var(--c-surface-2)}
.uraian-dokumen-modal-foot{padding:14px 24px;border-top:1px solid var(--c-line-soft);display:flex;justify-content:flex-end;background:var(--c-surface)}
.uraian-dokumen-modal-add{padding:14px 24px 16px;border-top:1px solid var(--c-line-soft);background:var(--c-surface)}
.dokumen-add-label{font-size:12.5px;font-weight:600;color:var(--c-ink);margin-bottom:8px}
.dokumen-add-row{display:flex;gap:8px;align-items:stretch}
.dokumen-add-row .form-control{flex:1 1 auto;min-width:0;min-height:40px;font-size:13px}
.dokumen-add-row .btn{flex:0 0 auto;white-space:nowrap;border-radius:var(--r-field);font-size:12.5px;font-weight:600}
.dokumen-add-hint{margin-top:8px;font-size:11.5px;line-height:1.55;color:var(--c-muted)}
.dokumen-add-status{margin-top:6px;font-size:12px;font-weight:600;min-height:16px;color:#5f6b7e}
.dokumen-add-status.is-error{color:var(--c-danger)}
.dokumen-add-status.is-success{color:var(--c-ok)}
.dokumen-modal-empty{text-align:center;padding:40px 20px;color:var(--c-muted)}
.dokumen-modal-empty i.fa-folder-open{font-size:28px;color:#c3cddf;margin-bottom:12px;display:inline-block}
.dokumen-modal-empty-title{font-weight:700;font-size:14px;color:var(--c-ink);margin-bottom:6px}
.dokumen-modal-empty-text{font-size:12.5px;line-height:1.6;max-width:420px;margin:0 auto}
.dokumen-category{overflow:hidden;border:1px solid var(--c-line);border-radius:14px;margin-bottom:14px;background:var(--c-surface)}
.dokumen-category:last-child{margin-bottom:0}
.dokumen-category-header{display:flex;align-items:center;justify-content:space-between;padding:11px 16px;background:var(--c-surface);border-bottom:1px solid var(--c-line-soft)}
.dokumen-category-title{font-size:13px;font-weight:700;color:var(--c-ink);letter-spacing:0;text-transform:capitalize}
.dokumen-category-count{font-size:11.5px;font-weight:700;color:var(--c-primary);background:var(--c-primary-50);padding:3px 9px;border-radius:var(--r-chip);font-variant-numeric:tabular-nums}
.dokumen-user-row{display:flex;align-items:center;gap:14px;padding:13px 16px;border-bottom:1px solid var(--c-line-soft);background:var(--c-surface);transition:background-color .12s ease}
.dokumen-user-row:hover{background:#fafbfe}
.dokumen-user-row:last-child{border-bottom:0}
.dokumen-user-row.is-baru{animation:dokumenBaruFlash 1.6s ease-out 1}
@keyframes dokumenBaruFlash{0%{background:var(--c-primary-100)}100%{background:var(--c-surface)}}
.dokumen-user-check-wrap{flex:0 0 22px;display:flex;align-items:center;justify-content:center}
.dokumen-user-check{width:19px;height:19px;cursor:pointer;accent-color:var(--c-primary)}
.dokumen-user-info{min-width:0;flex:1}
.dokumen-user-name{font-size:13.5px;font-weight:600;color:var(--c-ink)}
.dokumen-user-description{margin-top:3px;font-size:11.5px;line-height:1.5;color:var(--c-muted)}
.dokumen-user-status{min-width:62px;padding:5px 10px;border-radius:var(--r-chip);text-align:center;font-size:11px;font-weight:700;background:var(--c-surface-2);color:#5f6b7e}
.dokumen-user-status.is-ada{background:var(--c-ok-bg);color:#0b7a53}
.dokumen-user-status.is-belum{background:var(--c-warn-bg);color:var(--c-warn)}
.dokumen-qty-stepper{display:flex;align-items:center;gap:4px;flex:0 0 auto;padding:3px;border:1px solid var(--c-line);border-radius:10px;background:var(--c-surface-2)}
.dokumen-qty-stepper button{width:26px;height:26px;border-radius:7px;border:0;background:var(--c-surface);color:var(--c-ink);font-weight:700;line-height:1;box-shadow:0 1px 2px rgba(20,33,61,.08);transition:background-color .12s ease,color .12s ease}
.dokumen-qty-stepper button:hover{background:var(--c-primary);color:#fff}
.dokumen-qty-value{min-width:22px;text-align:center;font-size:12.5px;font-weight:700;color:var(--c-ink);font-variant-numeric:tabular-nums}
.dokumen-summary-badge{display:inline-flex;align-items:center;justify-content:center;padding:6px 13px;border-radius:var(--r-chip);font-size:12px;font-weight:700;background:var(--c-warn-bg);color:var(--c-warn);border:1px solid var(--c-warn-line);white-space:nowrap}
.dokumen-summary-badge.is-complete{background:var(--c-ok-bg);color:#0b7a53;border-color:var(--c-ok-line)}

/* RINGKASAN */
.ringkasan-anggaran-label{font-size:13px;font-weight:700;color:var(--c-ink);text-transform:none;letter-spacing:0;margin:28px 0 12px 0;padding-top:22px;border-top:1px solid var(--c-line-soft)}
.total-box{border-radius:var(--r-block);background:var(--c-surface-2);padding:18px 22px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px}
.total-box strong{color:var(--c-ink);font-size:22px;font-weight:700;letter-spacing:-.02em;font-variant-numeric:tabular-nums}
.total-box-group{display:flex;gap:14px;flex-wrap:wrap}
.total-box-group .total-box{flex:1 1 260px;border:1px solid var(--c-primary-100);background:var(--c-primary-50);border-left:4px solid var(--c-primary)}
.total-box-group .total-box .fw-semibold{color:#3d4e73;font-size:13.5px}

/* SUBMIT */
.submit-area{display:flex;justify-content:flex-end;align-items:center;gap:10px;padding:18px 26px;border-top:0;background:var(--c-surface)}
.submit-area .btn{min-height:44px;border-radius:var(--r-field);padding-left:22px;padding-right:22px}

/* RESPONSIVE */
@media (max-width:560px){.dokumen-user-row{flex-wrap:wrap}.dokumen-add-row{flex-direction:column}}
@media (max-width:768px){
.spj-create-wrapper{padding:20px 12px 32px}
.spj-section-header{padding:16px 18px}
.spj-section-subtitle{margin-left:0}
.spj-section-body{padding:16px}
.kegiatan-block{padding:14px}
.sub-card{padding:14px}
.sub-kegiatan-wrap{margin-left:2px;padding-left:14px}
.submit-area{flex-direction:column}
.submit-area button,.submit-area a{width:100%}
.uraian-dokumen-modal-box{max-height:92vh}
}
</style>

<div class="spj-create-wrapper">

    {{-- =====================================================
         HEADER HALAMAN
         Data anggaran diambil dari master yang sudah diisi admin.
         Baris uraian juga bisa ditambah/dihapus manual lewat tabel.
    ====================================================== --}}

    <div class="mb-4">

        <h3 class="fw-bold mb-1">
            Ajukan SPJ
        </h3>

        <p class="text-muted mb-0">
            Pilih jenis SPJ (GU atau LS) terlebih dahulu. Anggaran diambil dari master yang diisi admin.
            Pada baris dari master, Anda hanya mengisi Realisasi SPJ Periode Ini. Jika perlu, uraian
            belanja bisa ditambah manual lewat tombol "Tambah Baris".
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

                    <div class="col-md-4">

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
                            required
                        >

                    </div>

                    <div class="col-md-4">

                        <label class="form-label" for="jenisSpj">
                            Jenis SPJ
                            <span class="text-danger">*</span>
                        </label>

                        <select
                            name="jenis_spj"
                            id="jenisSpj"
                            class="form-select"
                            data-prev="{{ $jenisSpjAwal }}"
                            required
                        >
                            <option value="GU" {{ $jenisSpjAwal === 'GU' ? 'selected' : '' }}>GU (Ganti Uang)</option>
                            <option value="LS" {{ $jenisSpjAwal === 'LS' ? 'selected' : '' }}>LS (Langsung)</option>
                        </select>

                        <div class="jenis-spj-hint" id="hintJenisSpj"></div>

                    </div>

                    <div class="col-md-4">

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
             SECTION C - PENERIMA PEMBAYARAN (HANYA UNTUK LS)
             LS dibayar langsung ke rekening pihak ketiga (vendor/pegawai),
             jadi data penerima wajib. Pada GU section ini disembunyikan
             dan semua inputnya disabled supaya tidak ikut terkirim.
        ====================================================== --}}

        <div class="spj-create-card d-none" id="sectionPenerimaLs">

            <div class="spj-section-header">

                <span class="spj-section-number">
                    C
                </span>

                <span class="spj-section-title">
                    Penerima Pembayaran
                </span>

                <p class="spj-section-subtitle">
                    Dana SPJ LS ditransfer langsung ke rekening di bawah ini, bukan ke rekening Bendahara.
                </p>

            </div>

            <div class="spj-section-body">

                <div class="row g-3">

                    <div class="col-md-6">

                        <label class="form-label" for="penerimaNama">
                            Nama Penerima (Vendor / Pegawai)
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            name="penerima_nama"
                            id="penerimaNama"
                            class="form-control"
                            maxlength="150"
                            value="{{ old('penerima_nama') }}"
                            data-wajib="1"
                            disabled
                        >

                    </div>

                    <div class="col-md-6">

                        <label class="form-label" for="penerimaNpwp">
                            NPWP
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            name="penerima_npwp"
                            id="penerimaNpwp"
                            class="form-control"
                            maxlength="30"
                            value="{{ old('penerima_npwp') }}"
                            data-wajib="1"
                            disabled
                        >

                    </div>

                    <div class="col-md-4">

                        <label class="form-label" for="penerimaBank">
                            Bank
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            name="penerima_bank"
                            id="penerimaBank"
                            class="form-control"
                            maxlength="50"
                            value="{{ old('penerima_bank') }}"
                            data-wajib="1"
                            disabled
                        >

                    </div>

                    <div class="col-md-4">

                        <label class="form-label" for="penerimaRekening">
                            No. Rekening
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            inputmode="numeric"
                            name="penerima_rekening"
                            id="penerimaRekening"
                            class="form-control"
                            maxlength="50"
                            value="{{ old('penerima_rekening') }}"
                            data-wajib="1"
                            disabled
                        >

                    </div>

                    <div class="col-md-4">

                        <label class="form-label" for="penerimaAtasNama">
                            Atas Nama Rekening
                        </label>

                        <input
                            type="text"
                            name="penerima_atas_nama"
                            id="penerimaAtasNama"
                            class="form-control"
                            maxlength="150"
                            value="{{ old('penerima_atas_nama') }}"
                            disabled
                        >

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

            <div class="uraian-dokumen-modal-add">

                <div class="dokumen-add-label">
                    Dokumen belum ada di daftar?
                </div>

                <div class="dokumen-add-row">

                    <input
                        type="text"
                        id="inputDokumenBaru"
                        class="form-control"
                        placeholder="Ketik nama dokumen, mis. Surat Tugas"
                        maxlength="150"
                        autocomplete="off"
                    >

                    <button
                        type="button"
                        class="btn btn-outline-primary"
                        id="btnTambahDokumenBaru"
                    >
                        <i class="fa fa-plus me-1"></i>
                        Tambah Dokumen
                    </button>

                </div>

                <div class="dokumen-add-hint">
                    Dokumen baru masuk ke kategori "LAINNYA" dan akan muncul di daftar
                    semua baris uraian, serta di halaman detail dan verifikasi SPJ.
                    Pastikan nama sudah benar sebelum menambah.
                </div>

                <div class="dokumen-add-status" id="dokumenBaruStatus"></div>

            </div>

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

        if (value === null || value === undefined || value === '') {
            return 0;
        }

        if (typeof value === 'number') {
            return value;
        }

        let text = String(value)
            .replace(/Rp/gi, '')
            .replace(/\s/g, '')
            .trim();

        if (text.includes('.') && text.includes(',')) {

            if (text.lastIndexOf(',') > text.lastIndexOf('.')) {
                text = text.replace(/\./g, '').replace(',', '.');
            } else {
                text = text.replace(/,/g, '');
            }

        } else if (text.includes(',')) {

            const parts = text.split(',');

            if (parts.length > 2 || parts[parts.length - 1].length === 3) {
                text = text.replace(/,/g, '');
            } else {
                text = text.replace(',', '.');
            }

        } else if (text.includes('.')) {

            const parts = text.split('.');

            if (parts.length > 2 || parts[parts.length - 1].length === 3) {
                text = text.replace(/\./g, '');
            }

        }

        const result = parseFloat(text.replace(/[^0-9.-]/g, ''));

        return Number.isNaN(result) ? 0 : result;

    }


    function formatRupiah(value) {

        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0
        }).format(parseNumber(value));

    }


    // Angka polos berpemisah ribuan untuk tampilan di kolom (tanpa "Rp").
    function fmtAngka(value) {

        return Math.round(Number(value) || 0).toLocaleString('id-ID');

    }


    /* =========================================================
       JENIS SPJ (GU / LS)
       Dipakai untuk: memfilter daftar dokumen, menampilkan Section C
       (Penerima), dan dikirim ke server lewat field jenis_spj.
    ========================================================= */

    const jenisSpjSelect = document.getElementById('jenisSpj');
    const hintJenisSpj = document.getElementById('hintJenisSpj');
    const sectionPenerimaLs = document.getElementById('sectionPenerimaLs');

    function jenisAktif() {

        return (jenisSpjSelect && jenisSpjSelect.value === 'LS') ? 'LS' : 'GU';

    }


    /* =========================================================
       HELPER PAGU
       - angkaServer : angka dari server (titik = desimal), JANGAN lewat
         parseNumber yang menebak format Indonesia.
       - bulatkan    : bulatkan 2 desimal supaya selisih floating point
         tidak memicu "melebihi" palsu.
       - cekPagu     : SATU-SATUNYA tempat yang menentukan status pagu,
         dipakai indikator di layar DAN submit guard.

       Status cekPagu():
         none         : Sub Kegiatan belum dipilih
         empty        : pagu master belum diisi admin (0 / null)
         habis        : sisa pagu sudah Rp 0 (atau minus), tidak bisa diajukan
         tanpa_uraian : master kosong DAN belum ada baris manual di tabel
         kosong       : sisa pagu masih ada, tapi belum ada nominal diajukan
         over         : nominal diajukan melebihi sisa pagu
         ok           : nominal > 0 dan masih dalam batas sisa pagu
    ========================================================= */

    function angkaServer(value) {

        if (value === null || value === undefined || value === '') {
            return null;
        }

        const n = Number(value);

        return Number.isFinite(n) ? n : null;

    }


    function bulatkan(n) {

        return Math.round((Number(n) || 0) * 100) / 100;

    }


    function cekPagu(card) {

        const subId = card.querySelector('.sub-kegiatan-id')?.value;
        const pagu = angkaServer(card.dataset.subPagu);
        const sisa = angkaServer(card.dataset.subSisa);

        const nominal = bulatkan(
            parseNumber(card.querySelector('.sub-diajukan')?.value)
        );

        // Sub Kegiatan belum dipilih: belum ada yang dibandingkan.
        if (!subId) {
            return { status: 'none', nominal: nominal, sisa: sisa };
        }

        // Pagu master belum diisi admin (0 / null): BELUM BOLEH diajukan.
        // Backend (SpjController::store) menolak hal yang sama.
        if (pagu === null || pagu <= 0 || sisa === null) {
            return { status: 'empty', nominal: nominal, sisa: sisa };
        }

        const sisaBulat = bulatkan(sisa);

        // Sisa pagu sudah habis (Rp 0 atau minus): tidak ada yang bisa diajukan.
        if (sisaBulat <= 0) {
            return { status: 'habis', nominal: nominal, sisa: sisaBulat };
        }

        // Admin belum memasukkan uraian belanja DAN pengaju belum menambah
        // baris manual: tidak ada baris yang bisa diisi.
        if (
            card.dataset.subUraianCount === '0' &&
            card.querySelectorAll('.uraian-belanja-tbody tr').length === 0
        ) {
            return { status: 'tanpa_uraian', nominal: nominal, sisa: sisaBulat };
        }

        // Belum ada nominal diajukan: jangan dinyatakan "aman" dulu.
        if (nominal <= 0) {
            return { status: 'kosong', nominal: nominal, sisa: sisaBulat };
        }

        return {
            status: nominal > sisaBulat ? 'over' : 'ok',
            nominal: nominal,
            sisa: sisaBulat
        };

    }


    /* =========================================================
       TANGGAL PENGAJUAN - BISA DIGANTI
       Default-nya hari ini (jam lokal perangkat). Kalau kosong
       (mis. dihapus), otomatis diisi lagi dengan hari ini.
    ========================================================= */

    const tanggalPengajuanInput = document.getElementById('tanggalPengajuan');

    if (tanggalPengajuanInput) {

        const sekarang = new Date();

        // Tanggal lokal (BUKAN toISOString, yang memakai UTC sehingga
        // sebelum jam 07.00 WIB bisa menghasilkan tanggal kemarin).
        const hariIni = [
            sekarang.getFullYear(),
            String(sekarang.getMonth() + 1).padStart(2, '0'),
            String(sekarang.getDate()).padStart(2, '0')
        ].join('-');

        if (!tanggalPengajuanInput.value) {
            tanggalPengajuanInput.value = hariIni;
        }

        tanggalPengajuanInput.addEventListener('blur', function () {
            if (!this.value) {
                this.value = hariIni;
            }
        });

    }


    /* =========================================================
       DOKUMEN PER BARIS URAIAN BELANJA (DATA MASTER + TOTAL)
       Daftar dokumen difilter menurut jenis SPJ aktif lewat
       field `untuk` pada tiap item (tanpa `untuk` = GU dan LS).
    ========================================================= */

    // Dari controller: [ { kategori, items: [ { key, nama, deskripsi, wajib, untuk }, ... ] }, ... ]
    // `let` karena dokumen baru dari modal langsung dimasukkan tanpa reload.
    let daftarDokumenUraian = @json($daftarDokumenUraian ?? []);

    if (!Array.isArray(daftarDokumenUraian)) {
        daftarDokumenUraian = [];
    }

    const URL_TAMBAH_DOKUMEN_MASTER = "{{ route('spj.dokumen-master.store') }}";

    const CSRF_TOKEN = '{{ csrf_token() }}';

    let TOTAL_ITEM_DOKUMEN = 0;


    // Apakah item dokumen berlaku untuk jenis SPJ yang sedang dipilih.
    function dokumenUntukJenisAktif(item) {

        const untuk = item && item.untuk;

        if (!Array.isArray(untuk) || untuk.length === 0) {
            return true;
        }

        return untuk.map(u => String(u).toUpperCase()).includes(jenisAktif());

    }


    // Daftar dokumen yang sudah difilter menurut jenis SPJ. Kategori yang
    // kosong setelah difilter dibuang supaya tidak tampil sebagai kotak kosong.
    function daftarDokumenAktif() {

        return daftarDokumenUraian
            .map(function (grup) {

                return {
                    kategori: grup.kategori,
                    items: (grup.items || []).filter(dokumenUntukJenisAktif)
                };

            })
            .filter(grup => grup.items.length > 0);

    }


    function hitungTotalItemDokumen() {

        TOTAL_ITEM_DOKUMEN = daftarDokumenAktif().reduce(
            (sum, grup) => sum + grup.items.length,
            0
        );

    }


    // Jumlah dokumen berstatus "ada" yang termasuk daftar aktif.
    function hitungDokumenLengkap(state) {

        const aktif = new Set();

        daftarDokumenAktif().forEach(function (grup) {
            grup.items.forEach(item => aktif.add(String(item.key)));
        });

        return Object.keys(state || {}).filter(function (key) {
            return aktif.has(String(key)) && state[key] && state[key].ada;
        }).length;

    }

    hitungTotalItemDokumen();


    const ICON_DOKUMEN =
        '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>';


    /* =========================================================
       BAGIAN B - KEGIATAN & SUB KEGIATAN
    ========================================================= */

    const kegiatanBlocksContainer = document.getElementById('kegiatanBlocksContainer');
    const totalDiajukanText = document.getElementById('totalDiajukanText');
    const btnSubmitSpj = document.getElementById('btnSubmitSpj');

    const masterKegiatan = @json($masterKegiatan ?? []);
    window.__mk = masterKegiatan;
    let kegiatanBlockIndex = 0;


    function getKegiatanById(id) {

        return masterKegiatan.find(item => Number(item.id) === Number(id));

    }


    function getSubById(kegiatan, id) {

        if (!kegiatan || !Array.isArray(kegiatan.sub)) {
            return null;
        }

        return kegiatan.sub.find(item => Number(item.id) === Number(id));

    }


    function getSelectedKegiatanIds(exceptSelect = null) {

        return [...kegiatanBlocksContainer.querySelectorAll('.kegiatan-select')]
            .filter(select => select !== exceptSelect)
            .map(select => Number(select.value))
            .filter(id => id > 0);

    }


    function populateKegiatanSelect(select, selectedId = '') {

        const usedIds = getSelectedKegiatanIds(select);

        select.innerHTML = '<option value="">-- Pilih Kegiatan --</option>';

        masterKegiatan.forEach(function (kegiatan) {

            const id = Number(kegiatan.id);

            if (usedIds.includes(id) && id !== Number(selectedId)) {
                return;
            }

            const option = document.createElement('option');

            option.value = id;
            option.textContent = `${kegiatan.kode || ''} - ${kegiatan.nama || ''}`.trim();
            option.dataset.kode = kegiatan.kode || '';
            option.dataset.nama = kegiatan.nama || '';

            select.appendChild(option);

        });

        if (selectedId !== '' && getKegiatanById(selectedId)) {
            select.value = selectedId;
        }

    }


    function refreshKegiatanSelects() {

        kegiatanBlocksContainer.querySelectorAll('.kegiatan-block').forEach(function (block) {

            const select = block.querySelector('.kegiatan-select');

            populateKegiatanSelect(select, select.value);

        });

    }


    function updateKegiatanFields(block) {

        const select = block.querySelector('.kegiatan-select');
        const hiddenId = block.querySelector('.kegiatan-id');
        const kode = block.querySelector('.kegiatan-kode');
        const nama = block.querySelector('.kegiatan-nama');

        const kegiatan = getKegiatanById(select.value);

        if (!kegiatan) {

            hiddenId.value = '';
            kode.value = '';
            nama.value = '';

            clearAllSubCards(block);

            return;

        }

        hiddenId.value = kegiatan.id;
        kode.value = kegiatan.kode || '';
        nama.value = kegiatan.nama || '';

        clearAllSubCards(block);

        tambahSubKegiatan(block);

        refreshSubSelect(block);

    }


    function clearAllSubCards(block) {

        block.querySelector('.sub-card-list').innerHTML = '';

        block.dataset.subIndex = '0';

        updateSubCount(block);

    }


    function resetSubCardInfo(card) {

        const sisaInfo = card.querySelector('.sisa-pagu-info');
        const btnAmbil = card.querySelector('.btn-ambil-anggaran');
        const btnTambahBaris = card.querySelector('.btn-tambah-baris-uraian');

        card.dataset.subPagu = '';
        card.dataset.subSisa = '';
        card.dataset.subUraianCount = '';

        sisaInfo.textContent = '';
        sisaInfo.classList.remove('is-visible', 'is-ok', 'is-warning', 'is-info', 'is-unset');

        if (btnAmbil) {
            btnAmbil.disabled = true;
        }

        if (btnTambahBaris) {
            btnTambahBaris.disabled = true;
        }

    }


    function refreshSubSelect(block) {

        const kegiatan = getKegiatanById(block.querySelector('.kegiatan-select').value);

        block.querySelectorAll('.sub-card').forEach(function (card) {

            const select = card.querySelector('.sub-select');
            const hiddenId = card.querySelector('.sub-kegiatan-id');
            const kode = card.querySelector('.sub-kode');
            const nama = card.querySelector('.sub-nama');

            const selectedId = hiddenId.value || select.value;

            select.innerHTML = '<option value="">-- Pilih Sub Kegiatan --</option>';

            if (!kegiatan) {

                hiddenId.value = '';
                kode.value = '';
                nama.value = '';

                resetSubCardInfo(card);

                return;

            }

            const usedSubIds = [...block.querySelectorAll('.sub-select')]
                .filter(item => item !== select)
                .map(item => Number(item.value))
                .filter(id => id > 0);

            (kegiatan.sub || []).forEach(function (sub) {

                const id = Number(sub.id);

                if (usedSubIds.includes(id) && id !== Number(selectedId)) {
                    return;
                }

                const option = document.createElement('option');

                option.value = id;
                option.textContent = `${sub.kode || ''} - ${sub.nama || ''}`.trim();

                // Pagu belum diisi admin: pilihan dinonaktifkan.
                if ((Number(sub.pagu_anggaran) || 0) <= 0) {
                    option.textContent += ' (pagu belum diisi admin)';
                    option.disabled = true;
                }

                option.dataset.kode = sub.kode || '';
                option.dataset.nama = sub.nama || '';
                option.dataset.pagu = sub.pagu_anggaran ?? 0;
                option.dataset.sisa = sub.sisa_pagu ?? '';

                select.appendChild(option);

            });

            if (selectedId && getSubById(kegiatan, selectedId)) {

                select.value = selectedId;

                applySubSelection(card);

            }

        });

    }


    /* =========================================================
       INDIKATOR SISA PAGU (REAL-TIME)
       Status dari cekPagu(): none | empty | habis | tanpa_uraian | kosong | over | ok
    ========================================================= */

    function updateSisaPaguInfo(card) {

        const sisaInfo = card.querySelector('.sisa-pagu-info');

        if (!sisaInfo) {
            return;
        }

        const hasil = cekPagu(card);

        sisaInfo.classList.remove('is-ok', 'is-warning', 'is-info', 'is-unset');

        if (hasil.status === 'none') {

            sisaInfo.textContent = '';
            sisaInfo.classList.remove('is-visible');

            return;

        }

        if (hasil.status === 'empty') {

            sisaInfo.textContent =
                'Pagu Anggaran untuk Sub Kegiatan ini belum diisi admin, sehingga belum bisa diajukan. Hubungi admin untuk mengisi pagu terlebih dahulu.';

            sisaInfo.classList.add('is-visible', 'is-unset');

            return;

        }

        if (hasil.status === 'habis') {

            sisaInfo.textContent =
                'Sisa Pagu Anggaran untuk Sub Kegiatan ini sudah ' + formatRupiah(hasil.sisa) +
                ', sehingga belum bisa diajukan. Hubungi admin jika pagu perlu ditambah atau data anggaran belum diisi.';

            sisaInfo.classList.add('is-visible', 'is-unset');

            return;

        }

        if (hasil.status === 'tanpa_uraian') {

            sisaInfo.textContent =
                'Sisa Pagu Anggaran tersedia: ' + formatRupiah(hasil.sisa) +
                ', tetapi admin belum memasukkan uraian belanja untuk Sub Kegiatan ini. ' +
                'Klik "Tambah Baris" untuk mengetik uraian belanja secara manual.';

            sisaInfo.classList.add('is-visible', 'is-warning');

            return;

        }

        if (hasil.status === 'kosong') {

            sisaInfo.textContent =
                'Sisa Pagu Anggaran tersedia: ' + formatRupiah(hasil.sisa) +
                '. Isi Realisasi SPJ Periode Ini pada uraian belanja untuk menentukan nominal pengajuan.';

            sisaInfo.classList.add('is-visible', 'is-info');

            return;

        }

        if (hasil.status === 'over') {

            sisaInfo.innerHTML =
                '⚠️ Nominal diajukan (' + formatRupiah(hasil.nominal) +
                ') melebihi sisa pagu (' + formatRupiah(hasil.sisa) + ').';

            sisaInfo.classList.add('is-visible', 'is-warning');

            return;

        }

        sisaInfo.textContent =
            'Nominal yang diajukan masih dalam batas Sisa Pagu Anggaran (' +
            formatRupiah(hasil.sisa) + ').';

        sisaInfo.classList.add('is-visible', 'is-ok');

    }


    function applySubSelection(card) {

        const block = card.closest('.kegiatan-block');

        const kegiatan = getKegiatanById(block.querySelector('.kegiatan-select').value);

        const select = card.querySelector('.sub-select');
        const hiddenId = card.querySelector('.sub-kegiatan-id');
        const kode = card.querySelector('.sub-kode');
        const nama = card.querySelector('.sub-nama');
        const btnAmbil = card.querySelector('.btn-ambil-anggaran');
        const btnTambahBaris = card.querySelector('.btn-tambah-baris-uraian');

        const sub = getSubById(kegiatan, select.value);

        if (!sub) {

            hiddenId.value = '';
            kode.value = '';
            nama.value = '';

            resetSubCardInfo(card);

            return;

        }

        hiddenId.value = sub.id;
        kode.value = sub.kode || '';
        nama.value = sub.nama || '';

        // Simpan pagu & sisa pagu dari server di dataset card supaya bisa
        // dibandingkan setiap kali Pagu Diajukan berubah.
        card.dataset.subPagu = sub.pagu_anggaran ?? 0;
        card.dataset.subSisa =
            (sub.sisa_pagu !== null && sub.sisa_pagu !== undefined)
                ? sub.sisa_pagu
                : '';

        const jumlahUraianMaster = Array.isArray(sub.uraian_master) ? sub.uraian_master.length : 0;

        card.dataset.subUraianCount = String(jumlahUraianMaster);

        // Tidak ada uraian dari admin: "Ambil Data Anggaran" dinonaktifkan,
        // tapi "Tambah Baris" tetap aktif supaya bisa diketik manual.
        if (btnAmbil) {
            btnAmbil.disabled = jumlahUraianMaster === 0;
        }

        if (btnTambahBaris) {
            btnTambahBaris.disabled = false;
        }

        if (jumlahUraianMaster === 0) {

            setUraianStatus(
                card,
                'Data master belum tersedia. Admin belum memasukkan anggaran untuk Sub Kegiatan ini. Gunakan "Tambah Baris" untuk mengisi uraian belanja secara manual.',
                'error'
            );

        }

        updateSisaPaguInfo(card);

    }


    /* =========================================================
       URAIAN BELANJA - DATA MASTER ADMIN + BARIS MANUAL
       ---------------------------------------------------------
       Tidak ada import Excel. Baris diambil dari master lewat tombol
       "Ambil Data Anggaran", dan boleh ditambah manual lewat
       "Tambah Baris" serta dihapus per baris lewat kolom Aksi.

       Baris dari master:
         Kode Rekening, Uraian, Anggaran, Realisasi Sebelumnya TERKUNCI;
         hanya Realisasi Periode Ini yang diisi pengaju.
       Baris manual (is_manual = 1):
         semua kolom isian bisa diketik, kecuali Sisa Anggaran (otomatis).

       Sisa Anggaran = Anggaran - Realisasi Sebelumnya - Realisasi Periode Ini
       Urutan tampilan: Kode Rekening | Dokumen | Uraian | Anggaran |
       Realisasi Sebelumnya | Realisasi Periode Ini | Sisa Anggaran | Aksi.
    ========================================================= */

    const KOLOM_URAIAN = [
        { key: 'kode_rekening', label: 'Kode Rekening', editable: false, manualEditable: true, numeric: false, computed: false, placeholder: 'Kode rekening' },
        { key: 'uraian', label: 'Uraian', editable: false, manualEditable: true, numeric: false, computed: false, placeholder: 'Uraian belanja' },
        { key: 'anggaran', label: 'Anggaran', editable: false, manualEditable: true, numeric: true, computed: false },
        { key: 'akumulasi_spj_sebelumnya', label: 'Realisasi SPJ Sebelumnya', editable: false, manualEditable: true, numeric: true, computed: false },
        { key: 'jumlah_spj_periode_ini', label: 'Realisasi SPJ Periode Ini', editable: true, manualEditable: true, numeric: true, computed: false },
        { key: 'sisa_anggaran', label: 'Sisa Anggaran', editable: false, manualEditable: false, numeric: true, computed: true },
    ];

    // Kolom Dokumen disisipkan di indeks ini (1 = tepat setelah Kode Rekening).
    const DOKUMEN_KOLOM_POSISI = 1;


    function renderUraianBelanjaEmpty(card) {

        card.querySelector('.uraian-belanja-tbody').innerHTML = '';

        card.querySelector('.uraian-belanja-table-wrap').classList.add('d-none');

        const emptyEl = card.querySelector('.uraian-belanja-empty');

        if (emptyEl) {
            emptyEl.classList.remove('d-none');
        }

    }


    // Dipanggil saat Sub Kegiatan diganti: tabel dikosongkan, tombol harus diklik lagi.
    function resetUraian(card) {

        renderUraianBelanjaEmpty(card);

        setUraianStatus(card, '');

        const hint = card.querySelector('.uraian-belanja-total-hint');

        if (hint) {
            hint.textContent = '';
        }

        updatePaguDariUraian(card);

    }


    function reindexUraianBelanja(card) {

        const block = card.closest('.kegiatan-block');
        const kIndex = block.dataset.kIndex;
        const sIndex = card.dataset.subIndex;

        card.querySelectorAll('.uraian-belanja-tbody tr').forEach(function (tr, uIndex) {

            const base = `kegiatans[${kIndex}][sub_kegiatans][${sIndex}][uraian_belanja][${uIndex}]`;

            KOLOM_URAIAN.forEach(function (kolom) {

                const input = tr.querySelector(`[data-kolom="${kolom.key}"]`);

                if (input) {
                    input.name = `${base}[${kolom.key}]`;
                }

            });

            const dokumenInput = tr.querySelector('.uraian-dokumen-json');

            if (dokumenInput) {
                dokumenInput.name = `${base}[dokumen_json]`;
            }

            const manualFlag = tr.querySelector('.uraian-manual-flag');

            if (manualFlag) {
                manualFlag.name = `${base}[is_manual]`;
            }

        });

    }


    // Sisa Anggaran per baris (otomatis).
    function hitungSisaAnggaranRow(tr) {

        const sisaInput = tr.querySelector('[data-kolom="sisa_anggaran"]');

        if (!sisaInput) {
            return;
        }

        const ambil = key => parseNumber(tr.querySelector(`[data-kolom="${key}"]`)?.value);

        const sisa =
            ambil('anggaran') -
            ambil('akumulasi_spj_sebelumnya') -
            ambil('jumlah_spj_periode_ini');

        sisaInput.value = fmtAngka(sisa);
        sisaInput.title = fmtAngka(sisa);

    }


    function tandaiSisaAnggaranMinus(card) {

        card.querySelectorAll('.uraian-belanja-tbody tr').forEach(function (tr) {

            const input = tr.querySelector('[data-kolom="sisa_anggaran"]');

            if (!input) {
                return;
            }

            const minus = parseNumber(input.value) < 0;

            input.classList.toggle('text-danger', minus);
            input.classList.toggle('fw-bold', minus);

        });

    }


    // Pagu Diajukan = total Realisasi Periode Ini semua baris.
    function updatePaguDariUraian(card) {

        card.querySelectorAll('.uraian-belanja-tbody tr').forEach(hitungSisaAnggaranRow);

        const totalAnggaran = [...card.querySelectorAll('.uraian-belanja-tbody tr')]
            .reduce(function (sum, tr) {

                return sum + parseNumber(
                    tr.querySelector('[data-kolom="jumlah_spj_periode_ini"]')?.value
                );

            }, 0);

        const paguInput = card.querySelector('.sub-diajukan');
        const hint = card.querySelector('.uraian-belanja-total-hint');

        // Dibulatkan ke rupiah utuh.
        const totalBulat = Math.round(totalAnggaran);

        if (paguInput) {
            paguInput.value = fmtAngka(totalBulat);
        }

        if (hint) {

            hint.textContent = totalBulat > 0
                ? `Pagu Diajukan otomatis mengikuti total Realisasi SPJ Periode Ini (${formatRupiah(totalBulat)}).`
                : '';

        }

        tandaiSisaAnggaranMinus(card);

        updateSisaPaguInfo(card);

        updateTotal();

    }


    function buatBarisUraianKosong() {

        return {
            kode_rekening: '',
            uraian: '',
            anggaran: '',
            akumulasi_spj_sebelumnya: '',
            jumlah_spj_periode_ini: '',
            sisa_anggaran: '',
            tanggal_input: '',
            dokumen_json: '{}',
            is_manual: '0',
        };

    }


    function renderUraianBelanja(card, rows) {

        const tbody = card.querySelector('.uraian-belanja-tbody');
        const wrap = card.querySelector('.uraian-belanja-table-wrap');
        const emptyEl = card.querySelector('.uraian-belanja-empty');

        tbody.innerHTML = '';

        if (!Array.isArray(rows) || rows.length === 0) {

            renderUraianBelanjaEmpty(card);

            return;

        }

        rows.forEach(function (row) {
            tambahBarisUraian(card, row, false);
        });

        wrap.classList.remove('d-none');

        if (emptyEl) {
            emptyEl.classList.add('d-none');
        }

        reindexUraianBelanja(card);

        updatePaguDariUraian(card);

    }


    function tambahBarisUraian(card, data = {}, reindex = true) {

        const rowData = { ...buatBarisUraianKosong(), ...data };

        const isManual = String(rowData.is_manual) === '1' || rowData.is_manual === true;

        const tbody = card.querySelector('.uraian-belanja-tbody');
        const wrap = card.querySelector('.uraian-belanja-table-wrap');
        const emptyEl = card.querySelector('.uraian-belanja-empty');

        // Tanggal admin memasukkan baris ini (hanya untuk baris dari master).
        // Kalau tidak ikut terkirim (mis. restore old input), cari lagi dari master.
        let tanggalInput = rowData.tanggal_input;

        if (!isManual && !tanggalInput) {

            const block = card.closest('.kegiatan-block');

            const kegiatan = getKegiatanById(block.querySelector('.kegiatan-select').value);

            const sub = getSubById(kegiatan, card.querySelector('.sub-kegiatan-id')?.value);

            const cocok = ((sub && sub.uraian_master) || []).find(
                u => String(u.kode_rekening) === String(rowData.kode_rekening) &&
                     String(u.uraian) === String(rowData.uraian)
            );

            tanggalInput = cocok ? (cocok.tanggal_input || '') : '';

        }

        const tr = document.createElement('tr');

        if (isManual) {
            tr.classList.add('ub-row-manual');
        }

        const tdArr = KOLOM_URAIAN.map(function (kolom) {

            const alignClass = kolom.numeric ? 'text-end' : '';

            // Baris master: hanya kolom editable. Baris manual: semua kolom manualEditable.
            const dapatDiedit = kolom.editable || (isManual && kolom.manualEditable);

            let nilaiKolom = rowData[kolom.key];

            if (kolom.numeric) {

                // Angka dari server bisa desimal: bulatkan lalu format.
                nilaiKolom = (nilaiKolom === '' || nilaiKolom === null || nilaiKolom === undefined)
                    ? ''
                    : fmtAngka(parseNumber(nilaiKolom));

                // Kolom isian dengan nilai kosong/0 ditampilkan kosong.
                if (dapatDiedit && parseNumber(nilaiKolom) === 0) {
                    nilaiKolom = '';
                }

            }

            let attr;

            if (!dapatDiedit) {
                attr = 'readonly tabindex="-1"';
            } else if (kolom.numeric) {
                attr = 'inputmode="numeric" autocomplete="off" placeholder="0"';
            } else {
                attr = `autocomplete="off" maxlength="255" placeholder="${escapeHtml(kolom.placeholder || '')}"`;
            }

            const editClass = dapatDiedit ? 'is-edit' : '';

            const numericAttr = kolom.numeric ? 'data-numeric="1"' : '';

            // Keterangan di bawah Uraian: tanggal admin, atau penanda baris manual.
            let tglHtml = '';

            if (kolom.key === 'uraian') {

                if (isManual) {
                    tglHtml = '<span class="ub-tgl is-manual">Diinput manual</span>';
                } else if (tanggalInput) {
                    tglHtml = `<span class="ub-tgl">Terakhir diisi: ${escapeHtml(tanggalInput)}</span>`;
                }

            }

            return `
                <td>
                    <input
                        type="text"
                        class="ub-input ${alignClass} ${editClass}"
                        data-kolom="${kolom.key}"
                        ${numericAttr}
                        value="${escapeHtml(nilaiKolom)}"
                        title="${escapeHtml(nilaiKolom)}"
                        ${attr}
                    >
                    ${tglHtml}
                </td>
            `;

        });

        const dokumenStateAwal = rowData.dokumen_json
            ? (typeof rowData.dokumen_json === 'string'
                ? rowData.dokumen_json
                : JSON.stringify(rowData.dokumen_json))
            : '{}';

        // Sel Dokumen: badge kelengkapan + input hidden penyimpan state.
        const dokumenTd = `
            <td class="text-center">

                <div class="uraian-dokumen-cell">

                    <button
                        type="button"
                        class="uraian-dokumen-badge is-empty btn-buka-dokumen-row"
                        title="Kelengkapan dokumen baris ini"
                    >
                        ${ICON_DOKUMEN}
                        <span class="uraian-dokumen-count">0/${TOTAL_ITEM_DOKUMEN}</span>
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

        tdArr.splice(DOKUMEN_KOLOM_POSISI, 0, dokumenTd);

        // Sel Aksi (paling kanan): hapus baris + penanda baris manual untuk server.
        const aksiTd = `
            <td class="text-center">

                <button
                    type="button"
                    class="btn btn-outline-danger btn-hapus-baris-uraian"
                    title="Hapus baris ini"
                >
                    <i class="fa fa-trash"></i>
                </button>

                <input
                    type="hidden"
                    class="uraian-manual-flag"
                    value="${isManual ? '1' : '0'}"
                >

            </td>
        `;

        tdArr.push(aksiTd);

        tr.innerHTML = tdArr.join('');

        tbody.appendChild(tr);

        hitungSisaAnggaranRow(tr);

        perbaruiBadgeDokumenRow(tr, parseDokumenStateAman(dokumenStateAwal));

        wrap.classList.remove('d-none');

        if (emptyEl) {
            emptyEl.classList.add('d-none');
        }

        if (reindex) {

            reindexUraianBelanja(card);

            updatePaguDariUraian(card);

        }

        return tr;

    }


    // Tambah baris kosong yang bisa diketik manual.
    function tambahBarisManual(card) {

        if (!card.querySelector('.sub-kegiatan-id')?.value) {

            alert('Pilih Kegiatan dan Sub Kegiatan terlebih dahulu.');

            return;

        }

        const tr = tambahBarisUraian(card, { is_manual: '1' });

        // Status "data master belum tersedia" tidak relevan lagi setelah ada baris.
        const statusEl = card.querySelector('.uraian-belanja-status');

        if (statusEl && statusEl.classList.contains('is-error')) {
            setUraianStatus(card, '');
        }

        const pertama = tr.querySelector('[data-kolom="kode_rekening"]');

        if (pertama) {
            pertama.focus();
        }

        tr.scrollIntoView({ block: 'nearest', behavior: 'smooth' });

    }


    // Hapus satu baris uraian (baris master maupun manual).
    function hapusBarisUraian(card, tr) {

        const periodeIni = parseNumber(
            tr.querySelector('[data-kolom="jumlah_spj_periode_ini"]')?.value
        );

        if (
            periodeIni > 0 &&
            !confirm('Hapus baris ini? Realisasi Periode Ini yang sudah diisi pada baris ini akan hilang.')
        ) {
            return;
        }

        tr.remove();

        if (card.querySelectorAll('.uraian-belanja-tbody tr').length === 0) {

            renderUraianBelanjaEmpty(card);

            setUraianStatus(card, '');

        } else {

            reindexUraianBelanja(card);

        }

        updatePaguDariUraian(card);

    }


    function setUraianStatus(card, message, type = 'muted') {

        const statusEl = card.querySelector('.uraian-belanja-status');

        if (!statusEl) {
            return;
        }

        statusEl.textContent = message || '';

        statusEl.classList.remove('is-error', 'is-success');

        if (type === 'error') {
            statusEl.classList.add('is-error');
        } else if (type === 'success') {
            statusEl.classList.add('is-success');
        }

    }


    /* =========================================================
       AMBIL DATA ANGGARAN DARI MASTER ADMIN
       Data diambil dari master yang sudah diisi admin
       (sub.uraian_master), bukan dari file pengaju.

       Realisasi SPJ Periode Ini diisi otomatis dari kolom Excel master
       (u.jumlah_periode_ini_excel) kalau ada. Pengaju tetap boleh
       mengubahnya; server memakai angka yang dikirim form.
    ========================================================= */

    function ambilDataAnggaran(card) {

        const block = card.closest('.kegiatan-block');

        const kegiatan = getKegiatanById(block.querySelector('.kegiatan-select').value);

        const sub = getSubById(kegiatan, card.querySelector('.sub-kegiatan-id')?.value);

        if (!sub) {

            alert('Pilih Kegiatan dan Sub Kegiatan terlebih dahulu.');

            return;

        }

        const rows = Array.isArray(sub.uraian_master) ? sub.uraian_master : [];

        if (rows.length === 0) {

            setUraianStatus(
                card,
                'Data master belum tersedia. Admin belum memasukkan anggaran untuk Sub Kegiatan ini. Gunakan "Tambah Baris" untuk mengisi uraian belanja secara manual.',
                'error'
            );

            return;

        }

        // Muat ulang mengganti SEMUA baris (isian, baris manual, dan baris yang
        // sudah dihapus akan kembali dari master): minta konfirmasi.
        const barisSekarang = [...card.querySelectorAll('.uraian-belanja-tbody tr')];

        const adaYangTerganti = barisSekarang.some(function (tr) {

            return parseNumber(tr.querySelector('[data-kolom="jumlah_spj_periode_ini"]')?.value) > 0 ||
                   tr.querySelector('.uraian-manual-flag')?.value === '1';

        });

        if (
            adaYangTerganti &&
            !confirm('Memuat ulang data akan mengganti semua baris, termasuk Realisasi Periode Ini yang sudah Anda isi dan baris manual. Lanjutkan?')
        ) {
            return;
        }

        renderUraianBelanja(card, rows.map(function (u) {

            return {
                kode_rekening: u.kode_rekening,
                uraian: u.uraian,
                anggaran: u.anggaran,
                akumulasi_spj_sebelumnya: u.akumulasi_spj_sebelumnya ?? 0,
                jumlah_spj_periode_ini: u.jumlah_periode_ini_excel ?? '',
                tanggal_input: u.tanggal_input || '',
                dokumen_json: '{}',
                is_manual: '0',
            };

        }));

        const adaDariExcel = rows.some(u => parseNumber(u.jumlah_periode_ini_excel) > 0);

        setUraianStatus(
            card,
            adaDariExcel
                ? `${rows.length} baris uraian belanja dimuat dari master admin. Realisasi SPJ Periode Ini sudah terisi dari Excel, silakan periksa dan ubah bila perlu.`
                : `${rows.length} baris uraian belanja dimuat dari master admin. Isi Realisasi SPJ Periode Ini.`,
            'success'
        );

    }


    function tambahSubKegiatan(block, data = {}) {

        const kIndex = block.dataset.kIndex;

        const sIndex = Number(block.dataset.subIndex || 0);

        block.dataset.subIndex = String(sIndex + 1);

        const card = document.createElement('div');

        card.className = 'sub-card';

        card.dataset.subIndex = sIndex;

        // Header tabel: kolom Dokumen di posisi ke-2 dan Aksi di paling kanan,
        // sama dengan urutan sel di tambahBarisUraian().
        const thArr = KOLOM_URAIAN.map(function (kolom) {

            const alignClass = kolom.numeric ? 'text-end' : '';

            return `<th class="${alignClass}">${escapeHtml(kolom.label)}</th>`;

        });

        thArr.splice(DOKUMEN_KOLOM_POSISI, 0, '<th class="text-center">Dokumen</th>');

        thArr.push('<th class="text-center">Aksi</th>');

        const theadCols = thArr.join('');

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

                    <select class="form-select sub-select" required>
                        <option value="">-- Pilih Sub Kegiatan --</option>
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

                    <small class="form-label">Kode Sub Kegiatan</small>

                    <input
                        type="text"
                        name="kegiatans[${kIndex}][sub_kegiatans][${sIndex}][kode]"
                        class="form-control sub-kode"
                        readonly
                    >

                </div>

                <div>

                    <small class="form-label">Nama Sub Kegiatan</small>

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

                        <span class="rp-prefix">Rp</span>

                        <input
                            type="text"
                            inputmode="numeric"
                            name="kegiatans[${kIndex}][sub_kegiatans][${sIndex}][anggaran_diajukan]"
                            class="form-control sub-diajukan"
                            value="${escapeHtml(data.anggaran_diajukan || '0')}"
                            readonly
                        >

                    </div>

                    <div class="uraian-belanja-total-hint"></div>

                </div>

            </div>


            <div class="sub-card-row row-single uraian-belanja-block">

                <div>

                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">

                        <small class="form-label mb-0">Uraian Belanja</small>

                        <div class="uraian-belanja-actions">

                            <button
                                type="button"
                                class="btn btn-outline-primary btn-sm btn-tambah-baris-uraian"
                                disabled
                            >
                                <i class="fa fa-plus me-1"></i>
                                Tambah Baris
                            </button>

                            <button
                                type="button"
                                class="btn btn-outline-primary btn-sm btn-ambil-anggaran"
                                disabled
                            >
                                <i class="fa fa-download me-1"></i>
                                Ambil Data Anggaran
                            </button>

                        </div>

                    </div>

                    <div class="uraian-belanja-status text-muted small"></div>

                    <div class="uraian-belanja-empty">
                        Belum ada uraian belanja. Pilih Sub Kegiatan, lalu klik "Ambil Data Anggaran" untuk memuat data dari master admin, atau "Tambah Baris" untuk mengetik manual.
                    </div>

                    <div class="uraian-belanja-table-wrap d-none">

                        <table class="ub-table mb-0">

                            <thead>
                                <tr>${theadCols}</tr>
                            </thead>

                            <tbody class="uraian-belanja-tbody"></tbody>

                        </table>

                    </div>

                    <div class="uraian-belanja-note">
                        Pada baris dari master, Kode Rekening, Uraian, Anggaran, dan Realisasi Sebelumnya terkunci;
                        hanya Realisasi SPJ Periode Ini yang bisa diisi. Baris yang ditambah lewat "Tambah Baris"
                        bisa diketik penuh. Gunakan tombol tempat sampah untuk menghapus baris.
                    </div>

                </div>

            </div>

        `;

        block.querySelector('.sub-card-list').appendChild(card);

        const subSelect = card.querySelector('.sub-select');

        const oldSubId = data.sub_kegiatan_id || data.id || '';

        if (oldSubId) {
            card.querySelector('.sub-kegiatan-id').value = oldSubId;
        }

        refreshSubSelect(block);

        if (oldSubId) {

            subSelect.value = oldSubId;

            applySubSelection(card);

        }

        // Restore uraian belanja dari old() (mis. setelah validasi gagal).
        const oldUraian = Array.isArray(data.uraian_belanja) ? data.uraian_belanja : [];

        if (oldUraian.length > 0) {
            renderUraianBelanja(card, oldUraian);
        } else {
            renderUraianBelanjaEmpty(card);
        }

        updateSubCount(block);

        updateTotal();

    }


    function updateSubCount(block) {

        const count = block.querySelectorAll('.sub-card').length;

        const badge = block.querySelector('.sub-list-count');

        if (badge) {
            badge.textContent = count;
        }

    }


    function tambahKegiatanBlock(data = {}) {

        const kIndex = kegiatanBlockIndex++;

        const block = document.createElement('div');

        block.className = 'kegiatan-block';

        block.dataset.kIndex = kIndex;

        block.dataset.subIndex = '0';

        block.innerHTML = `

            <div class="kegiatan-block-head">

                <div class="kegiatan-block-head-left">

                    <span class="kegiatan-block-number"></span>

                    <span class="kegiatan-block-title">Kegiatan</span>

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

                    <select class="form-select kegiatan-select" required>
                        <option value="">-- Pilih Kegiatan --</option>
                    </select>

                    <input
                        type="hidden"
                        name="kegiatans[${kIndex}][kegiatan_id]"
                        class="kegiatan-id"
                        value=""
                    >

                </div>

                <div class="col-md-4">

                    <label class="form-label">Kode Kegiatan</label>

                    <input
                        type="text"
                        name="kegiatans[${kIndex}][kode_kegiatan]"
                        class="form-control kegiatan-kode"
                        readonly
                    >

                </div>

                <div class="col-md-8">

                    <label class="form-label">Nama Kegiatan</label>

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

                        <span>Sub Kegiatan dari Kegiatan Ini</span>

                        <span class="sub-list-count">0</span>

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

        kegiatanBlocksContainer.appendChild(block);

        const kegiatanSelect = block.querySelector('.kegiatan-select');

        populateKegiatanSelect(kegiatanSelect, data.kegiatan_id || '');

        if (data.kegiatan_id) {

            kegiatanSelect.value = data.kegiatan_id;

            updateKegiatanFields(block);

            const oldSubs = Array.isArray(data.sub_kegiatans) ? data.sub_kegiatans : [];

            clearAllSubCards(block);

            oldSubs.forEach(subData => tambahSubKegiatan(block, subData));

            if (oldSubs.length === 0) {
                tambahSubKegiatan(block);
            }

        }

        refreshKegiatanSelects();

        refreshSubSelect(block);

        refreshAllNumbers();

        updateTotal();

    }


    function refreshAllNumbers() {

        kegiatanBlocksContainer.querySelectorAll('.kegiatan-block').forEach(function (block, blockIndex) {

            const number = block.querySelector('.kegiatan-block-number');

            if (number) {
                number.textContent = String(blockIndex + 1).padStart(2, '0');
            }

            block.querySelectorAll('.sub-card').forEach(function (card, subIndex) {

                const numberEl = card.querySelector('.sub-card-number');

                if (numberEl) {
                    numberEl.textContent = String(subIndex + 1).padStart(2, '0');
                }

            });

            updateSubCount(block);

        });

    }


    function updateTotal() {

        let total = 0;

        kegiatanBlocksContainer.querySelectorAll('.sub-diajukan').forEach(function (input) {
            total += parseNumber(input.value);
        });

        if (totalDiajukanText) {
            totalDiajukanText.textContent = formatRupiah(total);
        }

        if (btnSubmitSpj) {

            btnSubmitSpj.disabled =
                masterKegiatan.length === 0 ||
                kegiatanBlocksContainer.querySelectorAll('.kegiatan-block').length === 0;

        }

    }


    /* =========================================================
       MODAL DOKUMEN PER BARIS URAIAN BELANJA
    ========================================================= */

    const uraianDokumenModal = document.getElementById('uraianDokumenModal');
    const uraianDokumenModalSubtitle = document.getElementById('uraianDokumenModalSubtitle');
    const uraianDokumenModalBadge = document.getElementById('uraianDokumenModalBadge');
    const uraianDokumenModalBody = document.getElementById('uraianDokumenModalBody');
    const btnSelesaiDokumenModal = document.getElementById('btnSelesaiDokumenModal');
    const inputDokumenBaru = document.getElementById('inputDokumenBaru');
    const btnTambahDokumenBaru = document.getElementById('btnTambahDokumenBaru');
    const dokumenBaruStatus = document.getElementById('dokumenBaruStatus');

    let dokumenModalActiveRow = null;

    let dokumenModalState = {};


    function parseDokumenStateAman(text) {

        try {

            const hasil = JSON.parse(text || '{}');

            return (hasil && typeof hasil === 'object') ? hasil : {};

        } catch (e) {

            return {};

        }

    }


    function bacaStateDokumenRow(tr) {

        const input = tr.querySelector('.uraian-dokumen-json');

        if (!input || !input.value) {
            return {};
        }

        return parseDokumenStateAman(input.value);

    }


    function perbaruiBadgeDokumenRow(tr, state) {

        const badge = tr.querySelector('.uraian-dokumen-badge');
        const countEl = tr.querySelector('.uraian-dokumen-count');

        if (!badge) {
            return;
        }

        // Hanya dokumen yang berlaku untuk jenis SPJ aktif yang dihitung.
        const checked = hitungDokumenLengkap(state);

        if (countEl) {
            countEl.textContent = `${checked}/${TOTAL_ITEM_DOKUMEN}`;
        }

        badge.classList.remove('is-empty', 'is-partial', 'is-complete');

        if (checked === 0) {
            badge.classList.add('is-empty');
        } else if (TOTAL_ITEM_DOKUMEN > 0 && checked === TOTAL_ITEM_DOKUMEN) {
            badge.classList.add('is-complete');
        } else {
            badge.classList.add('is-partial');
        }

    }


    // Dipanggil setelah ada dokumen baru atau jenis SPJ berubah:
    // penyebut (x/TOTAL) SEMUA baris ikut diperbarui.
    function refreshSemuaBadgeDokumen() {

        document.querySelectorAll('.uraian-belanja-tbody tr').forEach(function (tr) {
            perbaruiBadgeDokumenRow(tr, bacaStateDokumenRow(tr));
        });

    }


    function perbaruiBadgeModalDokumen() {

        const checked = hitungDokumenLengkap(dokumenModalState);

        uraianDokumenModalBadge.textContent = `${checked} / ${TOTAL_ITEM_DOKUMEN} Lengkap`;

        uraianDokumenModalBadge.classList.toggle(
            'is-complete',
            TOTAL_ITEM_DOKUMEN > 0 && checked === TOTAL_ITEM_DOKUMEN
        );

    }


    function renderIsiModalDokumen(keyBaru = null) {

        const daftarAktif = daftarDokumenAktif();

        if (daftarAktif.length === 0) {

            uraianDokumenModalBody.innerHTML = `
                <div class="dokumen-modal-empty">
                    <i class="fa fa-folder-open"></i>
                    <div class="dokumen-modal-empty-title">
                        Daftar dokumen masih kosong
                    </div>
                    <div class="dokumen-modal-empty-text">
                        Belum ada jenis dokumen untuk SPJ ${escapeHtml(jenisAktif())}. Tambahkan dokumen pertama
                        lewat kolom "Dokumen belum ada di daftar?" di bawah.
                    </div>
                </div>
            `;

            perbaruiBadgeModalDokumen();

            return;

        }

        uraianDokumenModalBody.innerHTML = daftarAktif.map(function (grup) {

            const items = grup.items || [];

            const checkedInGrup = items.filter(
                item => (dokumenModalState[item.key] || {}).ada
            ).length;

            const rowsHtml = items.map(function (item) {

                const state = dokumenModalState[item.key] ||
                    { ada: false, jumlah: item.default_jumlah || 1 };

                const barisBaru =
                    keyBaru !== null && String(item.key) === String(keyBaru)
                        ? ' is-baru'
                        : '';

                return `
                    <div class="dokumen-user-row${barisBaru}" data-dokumen-item="${escapeHtml(item.key)}">

                        <label class="dokumen-user-check-wrap mb-0">
                            <input type="checkbox" class="dokumen-user-check" ${state.ada ? 'checked' : ''}>
                        </label>

                        <div class="dokumen-user-info">
                            <div class="dokumen-user-name">
                                ${escapeHtml(item.nama)}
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

            }).join('');

            return `
                <div class="dokumen-category">
                    <div class="dokumen-category-header">
                        <span class="dokumen-category-title">${escapeHtml(grup.kategori)}</span>
                        <span class="dokumen-category-count">${checkedInGrup} / ${items.length}</span>
                    </div>
                    ${rowsHtml}
                </div>
            `;

        }).join('');

        perbaruiBadgeModalDokumen();

    }


    function setDokumenBaruStatus(message, type = 'muted') {

        dokumenBaruStatus.textContent = message || '';

        dokumenBaruStatus.classList.remove('is-error', 'is-success');

        if (type === 'error') {
            dokumenBaruStatus.classList.add('is-error');
        } else if (type === 'success') {
            dokumenBaruStatus.classList.add('is-success');
        }

    }


    function bukaModalDokumen(tr) {

        dokumenModalActiveRow = tr;

        dokumenModalState = bacaStateDokumenRow(tr);

        const noBaris = [...tr.parentElement.children].indexOf(tr) + 1;

        const uraianInput = tr.querySelector('[data-kolom="uraian"]');

        uraianDokumenModalSubtitle.textContent =
            `Baris ${noBaris} - ${uraianInput?.value || '(Tanpa uraian)'}`;

        inputDokumenBaru.value = '';

        setDokumenBaruStatus('');

        renderIsiModalDokumen();

        uraianDokumenModal.classList.add('is-open');

    }


    function tutupModalDokumen() {

        uraianDokumenModal.classList.remove('is-open');

        dokumenModalActiveRow = null;

        dokumenModalState = {};

    }


    /* =========================================================
       TAMBAH JENIS DOKUMEN BARU DARI MODAL
       POST ke SpjController::storeDokumenMaster. Server membuat dokumen
       baru (kategori LAINNYA), memakai yang sudah ada (sudah_ada = true),
       atau menolak kalau dokumen itu dinonaktifkan admin.
       Field jenis_spj ikut dikirim; server boleh memakainya untuk mengisi
       `untuk` pada dokumen baru, atau mengabaikannya.
    ========================================================= */

    function tambahDokumenBaru() {

        if (!dokumenModalActiveRow) {
            return;
        }

        const nama = (inputDokumenBaru.value || '').replace(/\s+/g, ' ').trim();

        if (nama === '') {

            setDokumenBaruStatus('Nama dokumen wajib diisi.', 'error');

            inputDokumenBaru.focus();

            return;

        }

        btnTambahDokumenBaru.disabled = true;

        setDokumenBaruStatus('Menambahkan dokumen...');

        fetch(URL_TAMBAH_DOKUMEN_MASTER, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ nama: nama, jenis_spj: jenisAktif() })
        })
        .then(function (res) {

            return res.json()
                .catch(function () { return {}; })
                .then(function (json) {

                    if (!res.ok || !json || !json.success) {

                        let pesan = (json && json.message) || 'Dokumen gagal ditambahkan.';

                        if (json && json.errors) {

                            const pertama = Object.values(json.errors)[0];

                            if (pertama && pertama[0]) {
                                pesan = pertama[0];
                            }

                        }

                        throw new Error(pesan);

                    }

                    return json;

                });

        })
        .then(function (json) {

            const item = json.item || {};

            const key = String(item.key);

            const kategori = (item.kategori || 'LAINNYA').toString();

            // Cari grup kategori (tanpa membedakan huruf besar/kecil), buat baru kalau belum ada.
            let grup = daftarDokumenUraian.find(
                g => String(g.kategori).toUpperCase() === kategori.toUpperCase()
            );

            if (!grup) {

                grup = { kategori: kategori, items: [] };

                daftarDokumenUraian.push(grup);

            }

            if (!Array.isArray(grup.items)) {
                grup.items = [];
            }

            const sudahDiDaftar = daftarDokumenUraian.some(
                g => (g.items || []).some(i => String(i.key) === key)
            );

            if (!sudahDiDaftar) {

                grup.items.push({
                    key: key,
                    nama: item.nama || nama,
                    deskripsi: item.deskripsi || '',
                    wajib: !!item.wajib,
                    default_jumlah: item.default_jumlah || 1,
                    // Tanpa info dari server: berlaku untuk GU dan LS supaya tidak hilang dari daftar.
                    untuk: Array.isArray(item.untuk) && item.untuk.length > 0
                        ? item.untuk
                        : ['GU', 'LS']
                });

            }

            hitungTotalItemDokumen();

            // Otomatis dicentang untuk baris yang sedang dibuka.
            dokumenModalState[key] = {
                ada: true,
                jumlah: Math.max(1, (dokumenModalState[key] || {}).jumlah || 1)
            };

            renderIsiModalDokumen(key);

            refreshSemuaBadgeDokumen();

            inputDokumenBaru.value = '';

            setDokumenBaruStatus(
                json.sudah_ada
                    ? `Dokumen "${item.nama || nama}" sudah ada di daftar, sudah dicentang untuk baris ini.`
                    : `Dokumen "${item.nama || nama}" berhasil ditambahkan dan dicentang untuk baris ini.`,
                'success'
            );

            const barisBaru = uraianDokumenModalBody.querySelector(
                `[data-dokumen-item="${key.replace(/"/g, '')}"]`
            );

            if (barisBaru) {
                barisBaru.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            }

        })
        .catch(function (error) {

            setDokumenBaruStatus(error.message || 'Dokumen gagal ditambahkan.', 'error');

        })
        .finally(function () {

            btnTambahDokumenBaru.disabled = false;

        });

    }


    btnTambahDokumenBaru.addEventListener('click', tambahDokumenBaru);


    inputDokumenBaru.addEventListener('keydown', function (event) {

        if (event.key === 'Enter') {

            event.preventDefault();

            tambahDokumenBaru();

        }

    });


    uraianDokumenModalBody.addEventListener('click', function (event) {

        const itemRow = event.target.closest('[data-dokumen-item]');

        if (!itemRow) {
            return;
        }

        const key = itemRow.dataset.dokumenItem;

        if (!dokumenModalState[key]) {
            dokumenModalState[key] = { ada: false, jumlah: 1 };
        }

        if (event.target.classList.contains('dokumen-user-check')) {

            dokumenModalState[key].ada = event.target.checked;

        } else if (event.target.classList.contains('btn-qty-plus')) {

            dokumenModalState[key].jumlah = (dokumenModalState[key].jumlah || 1) + 1;

            dokumenModalState[key].ada = true;

        } else if (event.target.classList.contains('btn-qty-min')) {

            dokumenModalState[key].jumlah = Math.max(0, (dokumenModalState[key].jumlah || 1) - 1);

            if (dokumenModalState[key].jumlah === 0) {
                dokumenModalState[key].ada = false;
            }

        } else {

            return;

        }

        renderIsiModalDokumen();

    });


    btnSelesaiDokumenModal.addEventListener('click', function () {

        if (dokumenModalActiveRow) {

            const input = dokumenModalActiveRow.querySelector('.uraian-dokumen-json');

            if (input) {
                input.value = JSON.stringify(dokumenModalState);
            }

            perbaruiBadgeDokumenRow(dokumenModalActiveRow, dokumenModalState);

        }

        tutupModalDokumen();

    });


    uraianDokumenModal.addEventListener('click', function (event) {

        if (event.target === uraianDokumenModal) {
            tutupModalDokumen();
        }

    });


    /* =========================================================
       JENIS SPJ: TAMPILKAN/SEMBUNYIKAN SECTION C & FILTER DOKUMEN
       ---------------------------------------------------------
       GU : Section C disembunyikan, inputnya disabled (tidak terkirim).
       LS : Section C tampil, field bertanda data-wajib jadi required.
       Ganti jenis: checklist dokumen yang tidak berlaku untuk jenis baru
       dibuang dari state tiap baris (dengan konfirmasi bila ada yang
       sudah dicentang), lalu badge x/total dihitung ulang.
    ========================================================= */

    const HINT_JENIS_SPJ = {
        GU: 'GU: belanja memakai kas UP dulu, nota dikumpulkan, lalu diajukan untuk penggantian. Masuk bundling GU.',
        LS: 'LS: tagihan diajukan lebih dulu dan dibayar langsung ke rekening vendor/pegawai. Tidak memengaruhi saldo UP dan tidak masuk bundling GU.'
    };


    function terapkanJenisSpj() {

        const isLs = jenisAktif() === 'LS';

        if (hintJenisSpj) {
            hintJenisSpj.textContent = HINT_JENIS_SPJ[jenisAktif()];
        }

        if (sectionPenerimaLs) {

            sectionPenerimaLs.classList.toggle('d-none', !isLs);

            sectionPenerimaLs.querySelectorAll('input').forEach(function (input) {

                input.disabled = !isLs;

                input.required = isLs && input.dataset.wajib === '1';

            });

        }

        hitungTotalItemDokumen();

        refreshSemuaBadgeDokumen();

    }


    // Kunci dokumen yang berlaku untuk jenis SPJ aktif.
    function kunciDokumenAktif() {

        const aktif = new Set();

        daftarDokumenAktif().forEach(function (grup) {
            grup.items.forEach(item => aktif.add(String(item.key)));
        });

        return aktif;

    }


    // Dokumen yang sudah dicentang tetapi TIDAK berlaku untuk jenis yang akan dipakai.
    function hitungDokumenTerbuangSaatGanti(jenisBaru) {

        const jenisLama = jenisSpjSelect.value;

        // Hitung daftar aktif untuk jenis baru tanpa mengubah select.
        jenisSpjSelect.value = jenisBaru;

        const aktifBaru = kunciDokumenAktif();

        jenisSpjSelect.value = jenisLama;

        let terbuang = 0;

        document.querySelectorAll('.uraian-belanja-tbody tr').forEach(function (tr) {

            const state = bacaStateDokumenRow(tr);

            Object.keys(state).forEach(function (key) {

                if (state[key] && state[key].ada && !aktifBaru.has(String(key))) {
                    terbuang++;
                }

            });

        });

        return terbuang;

    }


    function bersihkanStateDokumenNonAktif() {

        const aktif = kunciDokumenAktif();

        document.querySelectorAll('.uraian-belanja-tbody tr').forEach(function (tr) {

            const input = tr.querySelector('.uraian-dokumen-json');

            if (!input) {
                return;
            }

            const state = parseDokumenStateAman(input.value);

            const bersih = {};

            Object.keys(state).forEach(function (key) {

                if (aktif.has(String(key))) {
                    bersih[key] = state[key];
                }

            });

            input.value = JSON.stringify(bersih);

        });

    }


    if (jenisSpjSelect) {

        jenisSpjSelect.dataset.prev = jenisSpjSelect.value;

        jenisSpjSelect.addEventListener('change', function () {

            const jenisBaru = this.value;

            const terbuang = hitungDokumenTerbuangSaatGanti(jenisBaru);

            if (
                terbuang > 0 &&
                !confirm(
                    'Ada ' + terbuang + ' centang dokumen yang tidak berlaku untuk SPJ ' + jenisBaru +
                    ' dan akan dihapus dari checklist. Lanjutkan?'
                )
            ) {

                this.value = this.dataset.prev || 'GU';

                return;

            }

            this.dataset.prev = jenisBaru;

            terapkanJenisSpj();

            bersihkanStateDokumenNonAktif();

            refreshSemuaBadgeDokumen();

        });

    }


    /* =========================================================
       EVENT BAGIAN B
    ========================================================= */

    kegiatanBlocksContainer.addEventListener('change', function (event) {

        const target = event.target;

        if (target.classList.contains('kegiatan-select')) {

            updateKegiatanFields(target.closest('.kegiatan-block'));

            refreshKegiatanSelects();

            refreshAllNumbers();

            return;

        }

        if (target.classList.contains('sub-select')) {

            const card = target.closest('.sub-card');

            // Ganti Sub Kegiatan: tabel dikosongkan, tombol harus diklik lagi.
            resetUraian(card);

            applySubSelection(card);

            refreshSubSelect(target.closest('.kegiatan-block'));

            updateTotal();

        }

    });


    kegiatanBlocksContainer.addEventListener('input', function (event) {

        const target = event.target;

        // Kolom angka yang bisa diketik: Realisasi Periode Ini (semua baris)
        // serta Anggaran dan Realisasi Sebelumnya (khusus baris manual).
        if (target.matches('.uraian-belanja-tbody input.is-edit[data-numeric="1"]')) {

            const digit = target.value.replace(/\D/g, '');

            target.value = digit ? Number(digit).toLocaleString('id-ID') : '';

            target.title = target.value;

            updatePaguDariUraian(target.closest('.sub-card'));

            return;

        }

        // Kolom teks baris manual (Kode Rekening, Uraian).
        if (target.matches('.uraian-belanja-tbody input.is-edit[data-kolom]')) {

            target.title = target.value;

        }

    });


    kegiatanBlocksContainer.addEventListener('click', function (event) {

        const addSubButton = event.target.closest('.btn-trigger-tambah-sub');
        const deleteSubButton = event.target.closest('.btn-hapus-sub');
        const deleteKegiatanButton = event.target.closest('.btn-hapus-kegiatan');
        const btnAmbil = event.target.closest('.btn-ambil-anggaran');
        const btnTambahBaris = event.target.closest('.btn-tambah-baris-uraian');
        const btnHapusBaris = event.target.closest('.btn-hapus-baris-uraian');
        const btnBukaDokumen = event.target.closest('.btn-buka-dokumen-row');

        if (btnBukaDokumen) {

            bukaModalDokumen(btnBukaDokumen.closest('tr'));

            return;

        }

        if (btnHapusBaris) {

            hapusBarisUraian(
                btnHapusBaris.closest('.sub-card'),
                btnHapusBaris.closest('tr')
            );

            return;

        }

        if (btnTambahBaris) {

            tambahBarisManual(btnTambahBaris.closest('.sub-card'));

            return;

        }

        if (btnAmbil) {

            ambilDataAnggaran(btnAmbil.closest('.sub-card'));

            return;

        }

        if (addSubButton) {

            const block = addSubButton.closest('.kegiatan-block');

            if (block.querySelector('.kegiatan-select').value) {

                tambahSubKegiatan(block);

                refreshSubSelect(block);

                refreshAllNumbers();

            }

            return;

        }

        if (deleteSubButton) {

            const card = deleteSubButton.closest('.sub-card');

            const block = card.closest('.kegiatan-block');

            card.remove();

            if (block.querySelectorAll('.sub-card').length === 0) {
                tambahSubKegiatan(block);
            }

            refreshSubSelect(block);

            refreshAllNumbers();

            updateTotal();

            return;

        }

        if (deleteKegiatanButton) {

            deleteKegiatanButton.closest('.kegiatan-block').remove();

            refreshKegiatanSelects();

            refreshAllNumbers();

            updateTotal();

        }

    });


    document.querySelectorAll('.btn-trigger-tambah-kegiatan').forEach(function (button) {

        button.addEventListener('click', function () {

            if (masterKegiatan.length === 0) {
                return;
            }

            tambahKegiatanBlock();

        });

    });


    // Terapkan jenis SPJ SEBELUM baris di-restore, supaya penyebut x/total
    // pada badge dokumen sudah sesuai jenis (mis. setelah validasi gagal).
    terapkanJenisSpj();


    /* =========================================================
       RESTORE OLD INPUT BAGIAN B
    ========================================================= */

    const oldKegiatans = @json(old('kegiatans', []));

    if (Array.isArray(oldKegiatans) && oldKegiatans.length > 0) {

        oldKegiatans.forEach(function (data) {

            if (data && data.kegiatan_id) {
                tambahKegiatanBlock(data);
            }

        });

    } else if (masterKegiatan.length > 0) {

        tambahKegiatanBlock();

    }

    refreshAllNumbers();

    updateTotal();


    /* =========================================================
       SUBMIT GUARD
    ========================================================= */

    const formSpj = document.getElementById('formSpj');


    // Kolom angka ditampilkan berformat ribuan (48.000.000). Sebelum dikirim
    // dikembalikan ke angka polos supaya server menerima 48000000.
    function bersihkanAngkaSebelumKirim() {

        formSpj.querySelectorAll('.sub-diajukan').forEach(function (input) {
            input.value = String(Math.round(parseNumber(input.value)));
        });

        formSpj.querySelectorAll('.uraian-belanja-tbody input[data-kolom]').forEach(function (input) {

            const def = KOLOM_URAIAN.find(item => item.key === input.dataset.kolom);

            if (def && def.numeric) {
                input.value = String(Math.round(parseNumber(input.value)));
            }

        });

    }


    if (formSpj) {

        formSpj.addEventListener('submit', function (event) {

            const blocks = [...kegiatanBlocksContainer.querySelectorAll('.kegiatan-block')];

            if (blocks.length === 0) {

                event.preventDefault();

                alert('Minimal satu Kegiatan harus dipilih.');

                return;

            }

            let valid = true;

            blocks.forEach(function (block) {

                const kegiatanId = block.querySelector('.kegiatan-id')?.value;

                const subCards = [...block.querySelectorAll('.sub-card')];

                if (!kegiatanId || subCards.length === 0) {

                    valid = false;

                    return;

                }

                subCards.forEach(function (card) {

                    if (!card.querySelector('.sub-kegiatan-id')?.value) {
                        valid = false;
                    }

                });

            });

            if (!valid) {

                event.preventDefault();

                alert('Pastikan semua Kegiatan dan Sub Kegiatan sudah dipilih dengan benar.');

                return;

            }


            // =========================================================
            // KHUSUS LS: DATA PENERIMA PEMBAYARAN WAJIB LENGKAP
            // Dana LS ditransfer langsung ke rekening pihak ketiga, jadi
            // nama, NPWP, bank, dan nomor rekening tidak boleh kosong.
            // =========================================================
            if (jenisAktif() === 'LS') {

                const penerimaKurang = [];

                sectionPenerimaLs.querySelectorAll('input[data-wajib="1"]').forEach(function (input) {

                    if ((input.value || '').trim() === '') {

                        const label = sectionPenerimaLs.querySelector(`label[for="${input.id}"]`);

                        penerimaKurang.push(
                            label ? label.textContent.replace('*', '').replace(/\s+/g, ' ').trim() : input.name
                        );

                    }

                });

                if (penerimaKurang.length > 0) {

                    event.preventDefault();

                    alert(
                        'Data Penerima Pembayaran (SPJ LS) belum lengkap. Lengkapi:\n- ' +
                        penerimaKurang.join('\n- ')
                    );

                    return;

                }

            }


            // =========================================================
            // BLOKIR LEBIH DULU: PAGU KOSONG / SISA PAGU HABIS
            // Diperiksa sebelum cek uraian, supaya pengaju tidak terjebak
            // pada Sub Kegiatan yang memang tidak bisa diajukan. Memakai
            // cekPagu() yang SAMA dengan indikator di layar. Backend tetap
            // memvalidasi ulang.
            // =========================================================
            const subPaguKosong = [];
            const subSisaHabis = [];
            const subTanpaUraian = [];

            blocks.forEach(function (block) {

                block.querySelectorAll('.sub-card').forEach(function (card) {

                    const hasil = cekPagu(card);

                    const nama = card.querySelector('.sub-nama')?.value || 'Sub Kegiatan tanpa nama';

                    if (hasil.status === 'empty') {
                        subPaguKosong.push(nama);
                    } else if (hasil.status === 'habis') {
                        subSisaHabis.push(nama);
                    } else if (hasil.status === 'tanpa_uraian') {
                        subTanpaUraian.push(nama);
                    }

                });

            });

            if (subPaguKosong.length > 0) {

                event.preventDefault();

                Swal.fire({

                    icon: 'error',

                    title: 'Pagu Anggaran Belum Diisi',

                    html:
                        '<p class="text-start">Pengajuan tidak bisa dikirim karena Pagu Anggaran ' +
                        'pada Sub Kegiatan berikut belum diisi oleh admin:</p>' +
                        '<ul class="text-start mb-0 ps-3">' +
                        subPaguKosong.map(function (nama) {
                            return '<li class="mb-1"><strong>' + escapeHtml(nama) + '</strong></li>';
                        }).join('') +
                        '</ul>' +
                        '<p class="text-start mt-3 mb-0">Hubungi admin untuk mengisi pagu terlebih dahulu.</p>',

                    confirmButtonText: 'OK',

                    confirmButtonColor: '#dc3545',

                });

                return;

            }

            if (subSisaHabis.length > 0) {

                event.preventDefault();

                Swal.fire({

                    icon: 'error',

                    title: 'Sisa Pagu Anggaran Habis',

                    html:
                        '<p class="text-start">Pengajuan tidak bisa dikirim karena Sisa Pagu Anggaran ' +
                        'pada Sub Kegiatan berikut sudah Rp 0:</p>' +
                        '<ul class="text-start mb-0 ps-3">' +
                        subSisaHabis.map(function (nama) {
                            return '<li class="mb-1"><strong>' + escapeHtml(nama) + '</strong></li>';
                        }).join('') +
                        '</ul>' +
                        '<p class="text-start mt-3 mb-0">Hapus Sub Kegiatan tersebut dari pengajuan, ' +
                        'atau hubungi admin jika pagu perlu ditambah.</p>',

                    confirmButtonText: 'OK',

                    confirmButtonColor: '#dc3545',

                });

                return;

            }


            if (subTanpaUraian.length > 0) {

                event.preventDefault();

                Swal.fire({

                    icon: 'error',

                    title: 'Uraian Belanja Belum Ada',

                    html:
                        '<p class="text-start">Pengajuan tidak bisa dikirim karena belum ada uraian belanja ' +
                        '(admin belum memasukkan anggaran dan belum ada baris manual) pada Sub Kegiatan berikut:</p>' +
                        '<ul class="text-start mb-0 ps-3">' +
                        subTanpaUraian.map(function (nama) {
                            return '<li class="mb-1"><strong>' + escapeHtml(nama) + '</strong></li>';
                        }).join('') +
                        '</ul>' +
                        '<p class="text-start mt-3 mb-0">Klik "Tambah Baris" untuk mengetik uraian belanja manual, ' +
                        'hapus Sub Kegiatan tersebut dari pengajuan, atau hubungi admin untuk mengisi anggaran.</p>',

                    confirmButtonText: 'OK',

                    confirmButtonColor: '#dc3545',

                });

                return;

            }


            // =========================================================
            // URAIAN BELANJA HARUS SUDAH ADA & REALISASI DIISI
            // =========================================================
            const subBelumDimuat = [];
            const subBelumIsi = [];

            blocks.forEach(function (block) {

                block.querySelectorAll('.sub-card').forEach(function (card) {

                    const namaSub = card.querySelector('.sub-nama')?.value || 'Sub Kegiatan tanpa nama';

                    if (card.querySelectorAll('.uraian-belanja-tbody tr').length === 0) {

                        subBelumDimuat.push(namaSub);

                        return;

                    }

                    if (parseNumber(card.querySelector('.sub-diajukan')?.value) <= 0) {
                        subBelumIsi.push(namaSub);
                    }

                });

            });

            if (subBelumDimuat.length > 0) {

                event.preventDefault();

                alert(
                    'Klik "Ambil Data Anggaran" atau "Tambah Baris" untuk mengisi uraian belanja pada Sub Kegiatan berikut:\n- ' +
                    subBelumDimuat.join('\n- ')
                );

                return;

            }

            if (subBelumIsi.length > 0) {

                event.preventDefault();

                alert(
                    'Isi Realisasi SPJ Periode Ini minimal pada satu baris untuk Sub Kegiatan berikut:\n- ' +
                    subBelumIsi.join('\n- ')
                );

                return;

            }


            // =========================================================
            // BARIS MANUAL: URAIAN WAJIB DIISI & ANGGARAN > 0
            // =========================================================
            const barisManualKurang = [];

            blocks.forEach(function (block) {

                block.querySelectorAll('.sub-card').forEach(function (card) {

                    const namaSub = card.querySelector('.sub-nama')?.value || 'Sub Kegiatan tanpa nama';

                    card.querySelectorAll('.uraian-belanja-tbody tr').forEach(function (tr, index) {

                        if (tr.querySelector('.uraian-manual-flag')?.value !== '1') {
                            return;
                        }

                        const uraian = (tr.querySelector('[data-kolom="uraian"]')?.value || '').trim();

                        const anggaran = parseNumber(tr.querySelector('[data-kolom="anggaran"]')?.value);

                        if (uraian === '' || anggaran <= 0) {
                            barisManualKurang.push(`${namaSub} - baris ${index + 1}`);
                        }

                    });

                });

            });

            if (barisManualKurang.length > 0) {

                event.preventDefault();

                alert(
                    'Baris manual harus punya Uraian dan Anggaran lebih dari 0. Lengkapi atau hapus baris berikut:\n- ' +
                    barisManualKurang.join('\n- ')
                );

                return;

            }


            // =========================================================
            // BLOKIR: NOMINAL MELEBIHI SISA ANGGARAN
            // =========================================================
            const subOverBudget = [];

            blocks.forEach(function (block) {

                block.querySelectorAll('.sub-card').forEach(function (card) {

                    const hasil = cekPagu(card);

                    if (hasil.status !== 'over') {
                        return;
                    }

                    subOverBudget.push({
                        nama: card.querySelector('.sub-nama')?.value || 'Sub Kegiatan tanpa nama',
                        diajukan: formatRupiah(hasil.nominal),
                        sisa: formatRupiah(hasil.sisa),
                    });

                });

            });

            if (subOverBudget.length > 0) {

                event.preventDefault();

                const daftarHtml =
                    '<ul class="text-start mb-0 ps-3">' +
                    subOverBudget.map(function (item) {
                        return (
                            '<li class="mb-1"><strong>' + escapeHtml(item.nama) + '</strong><br>' +
                            'Diajukan: ' + item.diajukan + ' &mdash; Sisa pagu: ' + item.sisa + '</li>'
                        );
                    }).join('') +
                    '</ul>';

                Swal.fire({

                    icon: 'error',

                    title: 'Pagu Anggaran Tidak Mencukupi',

                    html:
                        '<p class="text-start">Pengajuan tidak bisa dikirim karena Pagu Anggaran ' +
                        'pada Sub Kegiatan berikut tidak mencukupi:</p>' +
                        daftarHtml +
                        '<p class="text-start mt-3 mb-0">Silakan kurangi Realisasi Periode Ini sesuai sisa pagu di atas.</p>',

                    confirmButtonText: 'OK, Saya Perbaiki',

                    confirmButtonColor: '#dc3545',

                });

                return;

            }


            // Semua pemeriksaan lolos: buang centang dokumen yang tidak berlaku
            // untuk jenis SPJ ini, kembalikan angka ke format polos, lalu kirim.
            bersihkanStateDokumenNonAktif();

            bersihkanAngkaSebelumKirim();

            if (btnSubmitSpj) {

                btnSubmitSpj.disabled = true;

                btnSubmitSpj.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Memproses...';

            }

        });

    }

});

</script>

@endsection