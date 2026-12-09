@extends('layouts.app')

@section('title', 'Dashboard User - SIPUR')

@section('content')

<style>

/* =========================================================
   DASHBOARD USER SIPUR
========================================================= */

.user-dashboard {
    padding: 25px 25px 10px;
}


/* =========================================================
   HEADER DASHBOARD
========================================================= */

.dashboard-header {
    background: #ffffff;
    border-radius: 12px;
    padding: 22px 25px;
    margin-bottom: 22px;
    border: 1px solid #edf0f5;
    box-shadow: 0 3px 15px rgba(0, 0, 0, 0.04);
}

.dashboard-header h4 {
    font-weight: 700;
    color: #1f2937;
    margin-bottom: 5px;
}

.dashboard-header p {
    margin-bottom: 0;
    color: #6b7280;
}

.user-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    background: #0d9bf2;
    color: #ffffff;

    padding: 9px 16px;
    border-radius: 8px;

    font-size: 13px;
    font-weight: 600;

    white-space: nowrap;
}


/* =========================================================
   HEADER ACTION
========================================================= */

.dashboard-header-actions {
    display: flex;
    align-items: center;
    gap: 9px;
}


.dashboard-btn-ajukan {
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
}


/* =========================================================
   INFO BANNER (pengganti tombol Ajukan SPJ Baru)
========================================================= */

.dashboard-info-banner {
    display: flex;
    align-items: flex-start;
    gap: 10px;

    background: #eaf5fd;
    border: 1px solid #cfe6f7;
    color: #135685;

    padding: 13px 16px;
    border-radius: 10px;

    font-size: 12.5px;
    line-height: 1.5;

    margin: 0 22px 18px;
}

.dashboard-info-banner i {
    font-size: 15px;
    margin-top: 1px;
    color: #0d9bf2;
}


/* =========================================================
   STATISTIC CARD
========================================================= */

.stat-card {
    position: relative;

    border: none;
    border-radius: 18px;

    overflow: hidden;

    height: 100%;

    transition: all 0.2s ease;

    box-shadow: 0 8px 22px rgba(0, 0, 0, 0.10);
}

.stat-card:hover {
    transform: translateY(-3px);

    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.16);
}

/* lingkaran dekoratif */
.stat-card::before {
    content: '';

    position: absolute;

    top: -70px;
    right: -50px;

    width: 190px;
    height: 190px;

    border-radius: 50%;

    background: rgba(255, 255, 255, 0.10);
}

.stat-card::after {
    content: '';

    position: absolute;

    bottom: -55px;
    right: 55px;

    width: 110px;
    height: 110px;

    border-radius: 50%;

    background: rgba(255, 255, 255, 0.08);
}

.stat-card .card-body {
    position: relative;
    z-index: 1;

    padding: 20px 22px 18px;
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;

    margin-bottom: 22px;
}

.stat-icon {
    width: 52px;
    height: 52px;

    border-radius: 14px;

    display: flex;
    align-items: center;
    justify-content: center;

    background: rgba(255, 255, 255, 0.20);
    border: 1px solid rgba(255, 255, 255, 0.28);

    color: #ffffff;

    font-size: 20px;
}

.stat-tag {
    background: rgba(255, 255, 255, 0.22);

    color: #ffffff;

    font-size: 10.5px;
    font-weight: 600;

    padding: 5px 11px;

    border-radius: 20px;

    white-space: nowrap;
}

.stat-title {
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.3px;
    text-transform: uppercase;

    color: #ffffff;

    margin-bottom: 2px;
}

.stat-number {
    font-size: 34px;
    font-weight: 700;

    color: #ffffff;

    line-height: 1.15;
}

.stat-label {
    font-size: 11.5px;

    color: rgba(255, 255, 255, 0.88);

    margin-top: 4px;
}


/* =========================================================
   WARNA STATISTIK (soft & elegan)
========================================================= */

/* Total SPJ - deep teal */
.stat-total {
    background: linear-gradient(135deg, #2f93a3 0%, #1f7886 100%);
}

/* Belum Diperiksa - amber keemasan */
.stat-pending {
    background: linear-gradient(135deg, #c99a43 0%, #a8802f 100%);
}

/* Revisi - terracotta */
.stat-revisi {
    background: linear-gradient(135deg, #dc6552 0%, #c24b39 100%);
}

/* Disetujui - navy slate */
.stat-spmgu {
    background: linear-gradient(135deg, #4a6a94 0%, #34506f 100%);
}

/* Tahap SPMGU - hijau tua (forest) */
.stat-cair {
    background: linear-gradient(135deg, #2d7352 0%, #1c5439 100%);
}


/* =========================================================
   DATA CARD
========================================================= */

.data-card {
    background: #ffffff;

    border: none;

    border-radius: 12px;

    box-shadow: 0 3px 15px rgba(0, 0, 0, 0.06);

    overflow: hidden;
}


/* =========================================================
   DATA CARD HEADER
========================================================= */

.data-card-header {
    padding: 18px 22px;

    border-bottom: 1px solid #edf0f5;

    background: #ffffff;
}

.data-card-header h6 {
    margin: 0;

    font-size: 16px;

    font-weight: 700;

    color: #1f2937;
}

.data-card-header small {
    color: #6b7280;
}


/* =========================================================
   ACTION DATA SPJ
========================================================= */

.dashboard-table-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}


/* =========================================================
   SEARCH
========================================================= */

.dashboard-search {
    width: 260px;
    height: 38px;

    border: 1px solid #dfe5ec;

    border-radius: 7px;

    padding: 0 38px 0 12px;

    font-size: 12px;

    outline: none;
}

.dashboard-search:focus {
    border-color: #0d9bf2;

    box-shadow:
        0 0 0 2px rgba(13, 155, 242, 0.08);
}

.search-wrapper {
    position: relative;
}

.search-wrapper i {
    position: absolute;

    right: 12px;
    top: 11px;

    color: #8b95a1;

    font-size: 14px;
}


/* =========================================================
   TABLE
========================================================= */

.dashboard-table {
    width: 100%;

    margin-bottom: 0;
}

.dashboard-table thead th {
    background: #f8fafc;

    color: #52606d;

    font-size: 11px;

    font-weight: 700;

    text-transform: uppercase;

    border-bottom: 1px solid #e8edf3;

    padding: 13px 14px;

    white-space: nowrap;
}

.dashboard-table tbody td {
    padding: 13px 14px;

    font-size: 12px;

    color: #374151;

    vertical-align: middle;

    border-bottom: 1px solid #eef1f5;
}

.dashboard-table tbody tr:last-child td {
    border-bottom: none;
}

.dashboard-table tbody tr:hover {
    background: #fafcff;
}


/* =========================================================
   KODE REKENING
========================================================= */

.kode-badge {
    display: inline-block;

    background: #eaf6ff;

    color: #0789d8;

    padding: 6px 9px;

    border-radius: 6px;

    font-weight: 700;

    font-size: 11px;
}


/* =========================================================
   STATUS BADGE
========================================================= */

.status-badge {
    display: inline-flex;

    align-items: center;

    gap: 5px;

    padding: 5px 10px;

    border-radius: 20px;

    font-size: 10px;

    font-weight: 700;

    white-space: nowrap;
}

.status-badge i {
    font-size: 7px;
}


/* MENUNGGU */

.status-menunggu {
    background: #fff1cc;

    color: #9a6b00;
}


/* REVISI */

.status-revisi {
    background: #ffe1dd;

    color: #d92d20;
}


/* SPMGU */

.status-spmgu {
    background: #dff7e7;

    color: #16803c;
}


/* CAIR */

.status-cair {
    background: #dfffd0;

    color: #238800;
}


/* DEFAULT */

.status-default {
    background: #eef2f7;

    color: #596574;
}


/* =========================================================
   TOMBOL AKSI (Lihat Detail & Export per baris)
========================================================= */

.dashboard-row-actions {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}

.btn-lihat-detail {
    display: inline-flex;

    align-items: center;

    gap: 5px;

    padding: 6px 12px;

    border-radius: 15px;

    font-size: 10px;

    font-weight: 600;

    text-decoration: none;

    background: #ffffff;

    color: #333333;

    border: 1px solid #9ca1a6;

    transition: 0.15s ease;

    white-space: nowrap;
}

.btn-lihat-detail:hover {
    background: #f5f6f7;

    color: #222222;

    transform: translateY(-1px);
}

.btn-export-row {
    background: #ecfdf3;

    color: #16803c;

    border: 1px solid #c9f0d8;
}

.btn-export-row:hover {
    background: #28a745;

    color: #ffffff;

    border-color: #28a745;
}


/* =========================================================
   EMPTY DATA
========================================================= */

.empty-data {
    text-align: center;

    padding: 45px 20px !important;

    color: #8a94a3 !important;
}

.empty-data i {
    font-size: 35px;

    margin-bottom: 10px;

    display: block;

    color: #b7c0cc;
}


/* =========================================================
   INFO SISTEM
========================================================= */

.dashboard-info {
    background: #ffffff;

    border-radius: 10px;

    padding: 14px 18px;

    margin-top: 20px;

    border: 1px solid #edf0f5;

    color: #6b7280;

    font-size: 12px;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 992px) {

    .user-dashboard {
        padding: 20px 15px 10px;
    }

    .dashboard-header {
        padding: 18px;
    }

    .dashboard-table-actions {
        width: 100%;
    }

    .dashboard-table-actions .search-wrapper {
        flex: 1;
    }

    .dashboard-search {
        width: 100%;
    }

}


/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 576px) {

    .stat-number {
        font-size: 23px;
    }

    .stat-icon {
        width: 38px;
        height: 38px;

        font-size: 15px;
    }

    .dashboard-table {
        min-width: 780px;
    }

    .table-responsive {
        overflow-x: auto;
    }

    .dashboard-table-actions {
        width: 100%;

        display: grid;

        grid-template-columns: 1fr;
    }

    .dashboard-table-actions .search-wrapper {
        grid-column: 1 / -1;

        width: 100%;
    }

    .dashboard-info-banner {
        margin: 0 15px 16px;
    }

}

</style>


<div class="container-fluid user-dashboard">


    {{-- =====================================================
         HEADER DASHBOARD
    ====================================================== --}}

    <div class="dashboard-header">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">


            {{-- JUDUL --}}

            <div>

                <h4>
                    Dashboard User
                </h4>

                <p>

                    Selamat datang,

                    <strong>
                        {{ auth()->user()->name ?? auth()->user()->nama ?? 'User' }}
                    </strong>

                    👋

                </p>

            </div>


            {{-- USER BADGE --}}

            <span class="user-badge">

                <i class="fa fa-user me-1"></i>

                User

            </span>

        </div>

    </div>



    {{-- =====================================================
         FLASH MESSAGE
    ====================================================== --}}

    @if(session('success'))

        <div
            class="alert alert-success alert-dismissible fade show"
            role="alert"
        >

            <i class="fa fa-check-circle me-1"></i>

            {{ session('success') }}

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
            ></button>

        </div>

    @endif


    @if(session('error'))

        <div
            class="alert alert-danger alert-dismissible fade show"
            role="alert"
        >

            <i class="fa fa-exclamation-circle me-1"></i>

            {{ session('error') }}

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
            ></button>

        </div>

    @endif



    {{-- =====================================================
         VALIDATION ERROR
    ====================================================== --}}

    @if($errors->any())

        <div
            class="alert alert-danger alert-dismissible fade show"
            role="alert"
        >

            <div class="fw-bold mb-1">

                <i class="fa fa-exclamation-triangle me-1"></i>

                Terjadi kesalahan

            </div>

            <ul class="mb-0">

                @foreach($errors->all() as $error)

                    <li>
                        {{ $error }}
                    </li>

                @endforeach

            </ul>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
            ></button>

        </div>

    @endif



    {{-- =====================================================
         STATISTIK SPJ
    ====================================================== --}}

    <div class="row g-3 mb-4">


        <div class="col-6 col-md-4 col-xl">

            <div class="card stat-card stat-total">

                <div class="card-body">

                    <div class="stat-top">

                        <div class="stat-icon">
                            <i class="fa fa-file-invoice"></i>
                        </div>

                        <span class="stat-tag">Data SPJ</span>

                    </div>

                    <div class="stat-title">
                        Total SPJ
                    </div>

                    <div class="stat-number">
                        {{ $totalSpj ?? 0 }}
                    </div>

                    <div class="stat-label">
                        Seluruh dokumen SPJ
                    </div>

                </div>

            </div>

        </div>


        <div class="col-6 col-md-4 col-xl">

            <div class="card stat-card stat-pending">

                <div class="card-body">

                    <div class="stat-top">

                        <div class="stat-icon">
                            <i class="fa fa-clock"></i>
                        </div>

                        <span class="stat-tag">Perlu dicek</span>

                    </div>

                    <div class="stat-title">
                        Belum Diperiksa
                    </div>

                    <div class="stat-number">
                        {{ $belumDiperiksa ?? 0 }}
                    </div>

                    <div class="stat-label">
                        SPJ menunggu pemeriksaan
                    </div>

                </div>

            </div>

        </div>


        <div class="col-6 col-md-4 col-xl">

            <div class="card stat-card stat-revisi">

                <div class="card-body">

                    <div class="stat-top">

                        <div class="stat-icon">
                            <i class="fa fa-edit"></i>
                        </div>

                        <span class="stat-tag">Perbaikan</span>

                    </div>

                    <div class="stat-title">
                        Revisi
                    </div>

                    <div class="stat-number">
                        {{ $revisi ?? 0 }}
                    </div>

                    <div class="stat-label">
                        SPJ perlu diperbaiki
                    </div>

                </div>

            </div>

        </div>


        <div class="col-6 col-md-4 col-xl">

            <div class="card stat-card stat-spmgu">

                <div class="card-body">

                    <div class="stat-top">

                        <div class="stat-icon">
                            <i class="fa fa-check"></i>
                        </div>

                        <span class="stat-tag">Selesai dicek</span>

                    </div>

                    <div class="stat-title">
                        Disetujui
                    </div>

                    <div class="stat-number">
                        {{ $disetujui ?? $disetujui ?? 0 }}
                    </div>

                    <div class="stat-label">
                        SPJ telah disetujui
                    </div>

                </div>

            </div>

        </div>


        <div class="col-6 col-md-4 col-xl">

            <div class="card stat-card stat-cair">

                <div class="card-body">

                    <div class="stat-top">

                        <div class="stat-icon">
                            <i class="fa fa-money-bill-wave"></i>
                        </div>

                        <span class="stat-tag">Proses</span>

                    </div>

                    <div class="stat-title">
                        Tahap SPMGU
                    </div>

                    <div class="stat-number">
                        {{ $cair ?? 0 }}
                    </div>

                    <div class="stat-label">
                        SPJ tahap SPMGU
                    </div>

                </div>

            </div>

        </div>

    </div>



    {{-- =====================================================
         DATA KEGIATAN SPJ
    ====================================================== --}}

    <div class="data-card">


        {{-- =================================================
             HEADER TABLE
        ================================================== --}}

        <div class="data-card-header">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">


                {{-- JUDUL --}}

                <div>

                    <h6>

                        <i class="fa fa-list-alt text-primary me-2"></i>

                        Data Kegiatan SPJ

                    </h6>

                    <small>
                        Monitoring status kegiatan dan SPJ
                    </small>

                </div>


                {{-- ACTION --}}

                <div class="dashboard-table-actions">


                    {{-- AJUKAN SPJ --}}

                    <a
                        href="{{ route('spj.create') }}"
                        class="btn btn-primary btn-sm dashboard-btn-ajukan"
                    >
                        <i class="fa fa-plus me-1"></i>
                        Ajukan SPJ
                    </a>


                    {{-- SEARCH --}}

                    <div class="search-wrapper">

                        <input
                            type="text"
                            id="searchDashboard"
                            class="dashboard-search"
                            placeholder="Cari kode / nama kegiatan..."
                            autocomplete="off"
                        >

                        <i class="fa fa-search"></i>

                    </div>

                </div>

            </div>

        </div>



        {{-- =================================================
             TABLE
        ================================================== --}}

        <div class="table-responsive">

            <table
                class="table dashboard-table"
                id="dashboardTable"
            >

                <thead>

                    <tr>

                        <th style="width: 60px;">
                            No
                        </th>

                        <th>
                            Kode Rekening
                        </th>

                        <th>
                            Nama Kegiatan
                        </th>

                        <th style="width: 150px;">
                            Progress
                        </th>

                        <th style="width: 210px;">
                            Aksi
                        </th>

                    </tr>

                </thead>


                <tbody>


                    @forelse(($spjs ?? []) as $index => $spj)

                        @php

                            /*
                            |--------------------------------------------------------------------------
                            | STATUS
                            |--------------------------------------------------------------------------
                            */

                            $status = strtolower(
                                trim(
                                    $spj->status ?? 'menunggu'
                                )
                            );


                            $statusClass = 'status-default';

                            $statusText = 'Menunggu';


                            /*
                            |--------------------------------------------------------------------------
                            | MENUNGGU
                            |--------------------------------------------------------------------------
                            */

                            if (
                                $status === 'menunggu'
                                || str_contains($status, 'pending')
                            ) {

                                $statusClass = 'status-menunggu';

                                $statusText = 'Menunggu';

                            }


                            /*
                            |--------------------------------------------------------------------------
                            | REVISI
                            |--------------------------------------------------------------------------
                            */

                            elseif (
                                $status === 'revisi'
                                || str_contains($status, 'revisi')
                            ) {

                                $statusClass = 'status-revisi';

                                $statusText = 'Revisi';

                            }


                            /*
                            |--------------------------------------------------------------------------
                            | SPMGU (ditampilkan sebagai "Disetujui")
                            |--------------------------------------------------------------------------
                            */

                            elseif (
                                $status === 'disetujui'
                                || $status === 'spmgu'
                                || str_contains($status, 'setuju')
                                || str_contains($status, 'spmgu')
                            ) {

                                $statusClass = 'status-spmgu';

                                $statusText = 'Disetujui';

                            }


                            /*
                            |--------------------------------------------------------------------------
                            | CAIR (ditampilkan sebagai "Proses SPMGU")
                            |--------------------------------------------------------------------------
                            */

                            elseif (
                                $status === 'cair'
                                || str_contains($status, 'cair')
                            ) {

                                $statusClass = 'status-cair';

                                $statusText = 'Tahap SPMGU';

                            }

                        @endphp


                        <tr class="dashboard-row">


                            {{-- NO --}}

                            <td>
                                {{ $index + 1 }}
                            </td>


                            {{-- KODE REKENING --}}

                            <td>

                                <span class="kode-badge">

                                    {{ optional(
                                        optional($spj->subKegiatan)->kegiatan
                                    )->kode_rekening ?? '-' }}

                                </span>

                            </td>


                            {{-- NAMA KEGIATAN --}}

                            <td>

                                <strong>

                                    {{ optional(
                                        optional($spj->subKegiatan)->kegiatan
                                    )->nama_kegiatan ?? '-' }}

                                </strong>

                            </td>


                            {{-- STATUS --}}

                            <td>

                                <span class="status-badge {{ $statusClass }}">

                                    @if($statusText === 'Disetujui')

                                        <i class="fa fa-check"></i>

                                    @elseif($statusText === 'Revisi')

                                        <i class="fa fa-exclamation"></i>

                                    @elseif($statusText === 'Tahap SPMGU')

                                        <i class="fa fa-money-bill-wave"></i>

                                    @else

                                        <i class="fa fa-clock"></i>

                                    @endif

                                    {{ $statusText }}

                                </span>

                            </td>


                            {{-- AKSI --}}

                            <td>

                                <div class="dashboard-row-actions">

                                    <a
                                        href="{{ route('spj.show', $spj->id) }}"
                                        class="btn-lihat-detail"
                                        title="Lihat detail progress SPJ"
                                    >

                                        <i class="fa fa-eye"></i>

                                        Detail

                                    </a>

                                    <a
                                        href="{{ route('spj.export', ['ids' => [$spj->id]]) }}"
                                        class="btn-lihat-detail btn-export-row"
                                        title="Export SPJ ini ke Excel"
                                    >

                                        <i class="fa fa-file-excel"></i>

                                        Export

                                    </a>

                                </div>

                            </td>

                        </tr>


                    @empty


                        <tr>

                            <td
                                colspan="5"
                                class="empty-data"
                            >

                                <i class="fa fa-folder-open"></i>

                                Belum ada data kegiatan SPJ.

                            </td>

                        </tr>


                    @endforelse


                </tbody>

            </table>

        </div>



        {{-- =================================================
             FOOTER TABLE
        ================================================== --}}

        <div
            class="px-3 py-3 border-top"
            style="font-size: 11px; color: #7b8794;"
        >

            Menampilkan

            <strong>
                {{ isset($spjs) ? $spjs->count() : 0 }}
            </strong>

            data kegiatan

        </div>

    </div>



    
{{-- =========================================================
     SEARCH TABLE
========================================================= --}}

<script>

document.addEventListener('DOMContentLoaded', function () {

    const searchInput =
        document.getElementById('searchDashboard');

    const rows =
        document.querySelectorAll('.dashboard-row');


    if (!searchInput) {
        return;
    }


    searchInput.addEventListener('keyup', function () {

        const keyword =
            this.value.toLowerCase().trim();


        rows.forEach(function (row) {

            const text =
                row.textContent.toLowerCase();


            if (text.includes(keyword)) {

                row.style.display = '';

            } else {

                row.style.display = 'none';

            }

        });

    });

});

</script>


{{-- =========================================================
     AUTO CLOSE ALERT
========================================================= --}}

<script>

document.addEventListener('DOMContentLoaded', function () {

    setTimeout(function () {

        document
            .querySelectorAll('.alert-dismissible')
            .forEach(function (alert) {

                if (
                    typeof bootstrap !== 'undefined'
                    && bootstrap.Alert
                ) {

                    const bsAlert =
                        bootstrap.Alert.getOrCreateInstance(alert);

                    bsAlert.close();

                }

            });

    }, 5000);

});

</script>

@endsection