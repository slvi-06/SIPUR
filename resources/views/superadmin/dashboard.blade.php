@extends('layouts.app')

@section('title', 'Dashboard Super Admin - SIPUR')

@section('content')

@php
    // Format rupiah; angka negatif ditulis -Rp ...
    $rp = function ($angka) {
        $angka = (float) $angka;

        return ($angka < 0 ? '-' : '') . 'Rp ' . number_format(abs($angka), 0, ',', '.');
    };

    $totalAnggaran = (float) ($totalAnggaran ?? 0);
    $sisa          = (float) ($sisaAnggaran ?? 0);

    // =====================================================
    // INFO UANG PERSEDIAAN (UP)
    // Variabel dari controller: $modalUp, $saldoUp, $guKe
    // Kalau belum dikirim, semuanya dianggap 0 (kartu tetap tampil)
    // =====================================================
    $batasGu    = 70; // persen pemakaian UP untuk memicu pengajuan GU

    $modalUp    = (float) ($modalUp ?? 0);
    $saldoUp    = (float) ($saldoUp ?? 0);
    $guKe       = (int) ($guKe ?? 0);

    $terpakaiUp = $modalUp > 0
        ? round((($modalUp - $saldoUp) / $modalUp) * 100, 1)
        : 0;

    $terpakaiUp = max(0, min($terpakaiUp, 100));

    $upBelumAda = $modalUp <= 0;
    $siapGu     = !$upBelumAda && $terpakaiUp >= $batasGu;

    // Warna status: hijau (<50%), kuning (50-69%), merah (>=70%)
    $upWarna = $terpakaiUp >= $batasGu
        ? 'danger'
        : ($terpakaiUp >= 50 ? 'warning' : 'success');
@endphp

<style>

    /* =====================================================
       DASHBOARD SUPER ADMIN
    ===================================================== */

    .admin-dashboard-wrapper {
        padding-bottom: 30px;
    }

    .sipur-card {
        border: none;
        border-radius: 14px;
        transition: all .2s ease;
        overflow: hidden;
    }

    .sipur-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 22px rgba(0,0,0,.08);
    }

    .sipur-icon {
        width: 55px;
        height: 55px;
        min-width: 55px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 12px;

        font-size: 22px;

        flex-shrink: 0;
    }

    .stat-text-wrap {
        min-width: 0;
        flex: 1;
    }

    .stat-text-wrap p {
        color: #6c757d;
        font-size: 14px;
        margin-bottom: 5px;
    }

    .stat-number {
        font-size: 21px;
        font-weight: 700;
        word-break: break-word;
    }

    /* Varian card lebih kecil (Total Admin & Admin Aktif) */
    .sipur-card-sm {
        min-height: 95px;
        padding: 18px !important;
    }

    .sipur-card-sm .sipur-icon {
        width: 42px;
        height: 42px;
        min-width: 42px;
        font-size: 17px;
        border-radius: 10px;
    }

    .sipur-card-sm .stat-number {
        font-size: 18px;
    }

    .sipur-card-sm .stat-text-wrap p {
        font-size: 12.5px;
        margin-bottom: 3px;
    }


    /* =====================================================
       CARD COLORS
    ===================================================== */

    .stat-card-primary {
        background: #e7f1ff;
    }

    .stat-card-success {
        background: #e7f7ef;
    }

    .stat-card-danger {
        background: #fdecec;
    }

    .stat-card-warning {
        background: #fff6e0;
    }

    .stat-card-purple {
        background: #f1eafe;
    }


    /* =====================================================
       RINGKASAN ANGGARAN (Total & Sisa, ditengah)
    ===================================================== */

    .summary-anggaran-row {
        min-height: 120px;
    }


    /* =====================================================
       INFO UANG PERSEDIAAN (UP)
    ===================================================== */

    .up-badge {
        display: inline-block;
        padding: 6px 14px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .up-badge-success {
        background: #d1f0e0;
        color: #146c43;
    }

    .up-badge-warning {
        background: #ffe9b3;
        color: #8a5a00;
    }

    .up-badge-danger {
        background: #fbd5d5;
        color: #b02a37;
    }

    .up-badge-muted {
        background: #e9ecef;
        color: #6c757d;
    }

    .up-mini-label {
        color: #6c757d;
        font-size: 13px;
        margin-bottom: 2px;
    }

    .up-mini-value {
        font-size: 18px;
        font-weight: 700;
        word-break: break-word;
    }

    .up-progress {
        position: relative;
        height: 12px;
        background: rgba(0,0,0,.08);
        border-radius: 999px;
    }

    .up-progress-fill {
        height: 100%;
        border-radius: 999px;
        transition: width .5s ease;
    }

    .up-progress-fill.up-fill-success {
        background: #198754;
    }

    .up-progress-fill.up-fill-warning {
        background: #f5a300;
    }

    .up-progress-fill.up-fill-danger {
        background: #dc3545;
    }

    .up-progress-mark {
        position: absolute;
        top: -4px;
        width: 2px;
        height: 20px;
        background: #495057;
        border-radius: 2px;
    }

    .up-progress-mark-label {
        position: absolute;
        top: 22px;
        transform: translateX(-50%);
        font-size: 11px;
        color: #495057;
        white-space: nowrap;
    }

    .up-progress-wrap {
        padding-bottom: 20px;
    }


    /* =====================================================
       HEADER
    ===================================================== */

    .dashboard-title {
        font-size: 23px;
        font-weight: 700;
        color: #212529;
    }

    .dashboard-subtitle {
        font-size: 14px;
        color: #6c757d;
    }


    /* =====================================================
       NOTIFICATION
    ===================================================== */

    .notification-button {
        width: 43px;
        height: 43px;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 10px;
    }

    .notif-badge {
        position: absolute;

        top: -4px;
        right: -4px;

        min-width: 18px;
        height: 18px;

        padding: 0 5px;

        display: flex;
        align-items: center;
        justify-content: center;

        font-size: 10px;
    }

    .notification-card {
        max-height: 380px;
        overflow-y: auto;
    }

    .notification-item {
        padding: 14px 0;
        border-bottom: 1px solid #eeeeee;
    }

    .notification-item:last-child {
        border-bottom: none;
    }

    .notification-dot {
        width: 10px;
        height: 10px;

        background: #0d6efd;

        border-radius: 50%;

        display: inline-block;

        margin-right: 9px;

        flex-shrink: 0;
    }

    .empty-notification {
        padding: 45px 15px;

        text-align: center;

        color: #999;
    }


    /* =====================================================
       PANEL
    ===================================================== */

    .dashboard-panel {
        background: #f8f9fa;

        border-radius: 14px;

        padding: 24px;
    }

    .panel-title {
        font-size: 16px;
        font-weight: 700;
    }


    /* =====================================================
       CHART
    ===================================================== */

    .chart-wrapper {
        position: relative;

        width: 100%;
        height: 320px;
    }


    /* =====================================================
       LEGEND (disamakan dengan halaman Laporan)
    ===================================================== */

    .dashboard-legend {
        display: flex;
        align-items: center;
        gap: 20px;
        margin-bottom: 15px;
        flex-wrap: wrap;
    }

    .dashboard-legend-item {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 11px;
        color: #666;
    }

    .dashboard-legend-dot {
        width: 10px;
        height: 10px;
        border-radius: 3px;
    }

    .dashboard-dot-pagu {
        background: #20d9c5;
    }

    .dashboard-dot-realisasi {
        background: #20e64d;
    }


    /* =====================================================
       TABLE
    ===================================================== */

    .pending-table th,
    .pending-table td {
        vertical-align: middle;
        white-space: nowrap;
    }


    /* =====================================================
       RESPONSIVE
    ===================================================== */

    @media (max-width: 768px) {

        .dashboard-title {
            font-size: 19px;
        }

        .dashboard-subtitle {
            font-size: 13px;
        }

        .stat-number {
            font-size: 18px;
        }

        .up-mini-value {
            font-size: 16px;
        }

        .chart-wrapper {
            height: 270px;
        }

    }

</style>


<div class="admin-dashboard-wrapper">


    <!-- =====================================================
         HEADER
    ===================================================== -->

    <div class="container-fluid pt-4 px-4">

        <div class="d-flex align-items-center justify-content-between mb-4">

            <div>

                <h5 class="dashboard-title mb-1">
                    Dashboard Super Admin
                </h5>

                <p class="dashboard-subtitle mb-0">
                    Selamat datang di Sistem Informasi Penatausahaan dan Realisasi  Anggaran
                </p>

            </div>


            <!-- NOTIFICATION -->

            <div class="position-relative">

                <button
                    type="button"
                    class="btn btn-light notification-button position-relative"
                    data-bs-toggle="modal"
                    data-bs-target="#notificationModal"
                >

                    <i class="fa fa-bell text-primary"></i>


                    @if($pendingUsers->count() > 0)

                        <span class="notif-badge badge rounded-pill bg-danger">

                            {{ $pendingUsers->count() }}

                        </span>

                    @endif

                </button>

            </div>

        </div>

    </div>



    <!-- =====================================================
         STATISTIK (Total Anggaran & Sisa Anggaran, ditengah)
         Hanya menampilkan. Pagu diinput di halaman Kegiatan & Dokumen.
    ===================================================== -->

    <div class="container-fluid px-4">

        @if(session('status'))

            <div class="alert alert-success">

                {{ session('status') }}

            </div>

        @endif

        <div class="row g-4 justify-content-center summary-anggaran-row">


            <!-- TOTAL ANGGARAN -->

            <div class="col-sm-10 col-lg-5">

                <div class="stat-card-primary rounded p-4 d-flex align-items-center sipur-card h-100">

                    <div class="sipur-icon bg-primary text-white">

                        <i class="fa fa-money-bill-wave"></i>

                    </div>


                    <div class="ms-3 stat-text-wrap">

                        <p>
                            Total Anggaran SETDA
                        </p>

                        <h5 class="mb-0 stat-number">

                            Rp {{ number_format($totalAnggaran, 0, ',', '.') }}

                        </h5>

                    </div>

                </div>

            </div>



            <!-- SISA ANGGARAN -->

            <div class="col-sm-10 col-lg-5">

                <div class="{{ $sisa < 0 ? 'stat-card-danger' : 'stat-card-success' }} rounded p-4 d-flex align-items-center sipur-card h-100">

                    <div class="sipur-icon bg-{{ $sisa < 0 ? 'danger' : 'success' }} text-white">

                        <i class="fa fa-wallet"></i>

                    </div>


                    <div class="ms-3 stat-text-wrap">

                        <p>
                            Sisa Anggaran
                        </p>

                        <h5 class="mb-0 stat-number">

                            <span class="{{ $sisa < 0 ? 'text-danger' : '' }}">{{ $rp($sisa) }}</span>

                        </h5>

                    </div>

                </div>

            </div>

        </div>



        <!-- =====================================================
             INFO UANG PERSEDIAAN (UP)
             Kas tunai bendahara. Terpisah dari Sisa Anggaran (pagu).
        ===================================================== -->

        <div class="row g-4 justify-content-center mt-0">

            <div class="col-sm-10 col-lg-10">

                <div class="{{ $upBelumAda ? 'stat-card-primary' : 'stat-card-' . $upWarna }} rounded p-4 sipur-card">

                    <!-- Judul + status -->

                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">

                        <div class="d-flex align-items-center">

                            <div class="sipur-icon {{ $upBelumAda ? 'bg-secondary' : 'bg-' . $upWarna }} text-white">

                                <i class="fa fa-coins"></i>

                            </div>


                            <div class="ms-3">

                                <h6 class="mb-0 fw-bold">
                                    Uang Persediaan (UP)
                                </h6>

                                <small class="text-muted">
                                    Penyediaan Dana yang dipegang bendahara
                                </small>

                            </div>

                        </div>


                        @if($upBelumAda)

                            <span class="up-badge up-badge-muted">
                                UP belum diatur
                            </span>

                        @elseif($siapGu)

                            <span class="up-badge up-badge-danger">
                                Siap Ajukan GU
                            </span>

                        @else

                            <span class="up-badge up-badge-{{ $upWarna }}">
                                {{ $upWarna === 'warning' ? 'Mendekati batas GU' : 'Aman' }}
                            </span>

                        @endif

                    </div>


                    <!-- Angka ringkas -->

                    <div class="row g-3 mb-4">

                        <div class="col-6 col-md-3">

                            <div class="up-mini-label">
                                Modal UP
                            </div>

                            <div class="up-mini-value">
                                {{ $rp($modalUp) }}
                            </div>

                        </div>


                        <div class="col-6 col-md-3">

                            <div class="up-mini-label">
                                Saldo Kas UP
                            </div>

                            <div class="up-mini-value">
                                {{ $rp($saldoUp) }}
                            </div>

                        </div>


                        <div class="col-6 col-md-3">

                            <div class="up-mini-label">
                                Terpakai
                            </div>

                            <div class="up-mini-value">
                                {{ rtrim(rtrim(number_format($terpakaiUp, 1, ',', '.'), '0'), ',') }}%
                            </div>

                        </div>


                        <div class="col-6 col-md-3">

                            <div class="up-mini-label">
                                Pengajuan GU tahun ini
                            </div>

                            <div class="up-mini-value">
                                {{ $guKe > 0 ? 'GU ke-' . $guKe : 'Belum ada' }}
                            </div>

                        </div>

                    </div>


                    <!-- Progress pemakaian UP -->

                    <div class="up-progress-wrap">

                        <div class="up-progress">

                            <div
                                class="up-progress-fill up-fill-{{ $upWarna }}"
                                style="width: {{ $terpakaiUp }}%;"
                            ></div>

                            <span
                                class="up-progress-mark"
                                style="left: {{ $batasGu }}%;"
                            ></span>

                            <span
                                class="up-progress-mark-label"
                                style="left: {{ $batasGu }}%;"
                            >
                                Batas GU {{ $batasGu }}%
                            </span>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>



    <!-- =====================================================
         GRAFIK + AKTIVITAS
    ===================================================== -->

    <div class="container-fluid px-4 mt-4">

        <div class="row g-4">


            <!-- GRAFIK -->

            <div class="col-sm-12 col-xl-8">

                <div class="dashboard-panel">

                    <div class="mb-1">

                        <h6 class="panel-title mb-0">

                            Grafik Pagu dan Realisasi

                        </h6>

                        <p class="text-muted small mb-3">

                            Perbandingan anggaran dan realisasi berdasarkan kegiatan

                        </p>

                    </div>


                    <div class="dashboard-legend">

                        <div class="dashboard-legend-item">

                            <span class="dashboard-legend-dot dashboard-dot-pagu"></span>

                            Pagu

                        </div>


                        <div class="dashboard-legend-item">

                            <span class="dashboard-legend-dot dashboard-dot-realisasi"></span>

                            Realisasi

                        </div>

                    </div>


                    <div class="chart-wrapper">

                        <canvas id="realisasi-anggaran"></canvas>

                    </div>

                </div>

            </div>



            <!-- AKTIVITAS -->

            <div class="col-sm-12 col-xl-4">

                <div class="dashboard-panel">

                    <div class="d-flex align-items-center justify-content-between mb-4">

                        <h6 class="panel-title mb-0">

                            Aktivitas Terbaru

                        </h6>


                        <span class="badge bg-primary">

                            Terbaru

                        </span>

                    </div>


                    @if(($aktivitasTerbaru ?? collect())->count() > 0)

                        @foreach($aktivitasTerbaru as $aktivitas)

                            <div class="notification-item">

                                <div class="d-flex align-items-start">

                                    <span class="notification-dot mt-2"></span>


                                    <div>

                                        <p class="mb-1 small">

                                            {{ $aktivitas['keterangan'] }}

                                        </p>


                                        <small class="text-muted">

                                            {{ optional($aktivitas['waktu'])->diffForHumans() }}

                                        </small>

                                    </div>

                                </div>

                            </div>

                        @endforeach

                    @else

                        <div class="empty-notification">

                            <i class="fa fa-check-circle fa-2x mb-3 text-success"></i>

                            <p class="mb-0">

                                Tidak ada aktivitas baru.

                            </p>

                        </div>

                    @endif

                </div>

            </div>

        </div>

    </div>



    <!-- =====================================================
         DATA ADMIN (pembeda Dashboard Super Admin)
    ===================================================== -->

    <div class="container-fluid px-4 mt-4">

        <div class="row g-4 justify-content-center">


            <!-- TOTAL ADMIN -->

            <div class="col-sm-6 col-xl-3">

                <div class="stat-card-purple rounded p-4 d-flex align-items-center sipur-card sipur-card-sm">

                    <div class="sipur-icon" style="background:#8b5cf6;color:#fff;">

                        <i class="fa fa-user-shield"></i>

                    </div>


                    <div class="ms-3 stat-text-wrap">

                        <p>
                            Total Admin
                        </p>

                        <h5 class="mb-0 stat-number">
                            {{ $totalAdmin ?? 0 }}
                        </h5>

                    </div>

                </div>

            </div>



            <!-- ADMIN AKTIF -->

            <div class="col-sm-6 col-xl-3">

                <div class="stat-card-success rounded p-4 d-flex align-items-center sipur-card sipur-card-sm">

                    <div class="sipur-icon bg-success text-white">

                        <i class="fa fa-user-check"></i>

                    </div>


                    <div class="ms-3 stat-text-wrap">

                        <p>
                            Admin Aktif
                        </p>

                        <h5 class="mb-0 stat-number">
                            {{ $adminAktif ?? 0 }}
                        </h5>

                    </div>

                </div>

            </div>

        </div>


        <div class="dashboard-panel mt-4">

            <div class="d-flex align-items-center justify-content-between mb-4">

                <h6 class="panel-title mb-0">

                    Daftar Admin

                </h6>


                @if(\Illuminate\Support\Facades\Route::has('superadmin.admins'))

                    <a
                        href="{{ route('superadmin.admins') }}"
                        class="btn btn-sm btn-primary"
                    >

                        Lihat Semua

                    </a>

                @endif

            </div>


            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle mb-0 pending-table">

                    <thead>

                        <tr class="text-dark">

                            <th
                                class="text-center"
                                style="width: 7%;"
                            >
                                No
                            </th>

                            <th>
                                NIP
                            </th>

                            <th>
                                Nama
                            </th>

                            <th>
                                Bagian
                            </th>

                            <th>
                                Email
                            </th>

                            <th class="text-center">
                                Status
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        @forelse(($daftarAdmin ?? collect()) as $index => $admin)

                            <tr>

                                <td class="text-center">

                                    {{ $index + 1 }}

                                </td>


                                <td>

                                    {{ $admin->nip }}

                                </td>


                                <td>

                                    {{ $admin->name }}

                                </td>


                                <td>

                                    {{ $admin->bagian }}

                                </td>


                                <td>

                                    {{ $admin->email }}

                                </td>


                                <td class="text-center">

                                    @if($admin->status === 'active')

                                        <span class="badge bg-success px-3 py-2">

                                            Aktif

                                        </span>

                                    @else

                                        <span class="badge bg-secondary px-3 py-2">

                                            {{ ucfirst($admin->status) }}

                                        </span>

                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="6"
                                    class="text-center py-4"
                                >

                                    Belum ada data admin.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </div>



    <!-- =====================================================
         USER MENUNGGU PERSETUJUAN
    ===================================================== -->

    <div class="container-fluid px-4 mt-4">

        <div class="dashboard-panel">

            <div class="d-flex align-items-center justify-content-between mb-4">

                <h6 class="panel-title mb-0">

                    User Menunggu Persetujuan

                </h6>


                <a
                    href="{{ route('admin.users') }}"
                    class="btn btn-sm btn-primary"
                >

                    Lihat Semua

                </a>

            </div>


            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle mb-0 pending-table">

                    <thead>

                        <tr class="text-dark">

                            <th
                                class="text-center"
                                style="width: 7%;"
                            >
                                No
                            </th>

                            <th>
                                NIP
                            </th>

                            <th>
                                Nama
                            </th>

                            <th>
                                Bagian
                            </th>

                            <th>
                                Email
                            </th>

                            <th class="text-center">
                                Status
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        @forelse($pendingUsers->take(5) as $index => $user)

                            <tr>

                                <td class="text-center">

                                    {{ $index + 1 }}

                                </td>


                                <td>

                                    {{ $user->nip }}

                                </td>


                                <td>

                                    {{ $user->name }}

                                </td>


                                <td>

                                    {{ $user->bagian }}

                                </td>


                                <td>

                                    {{ $user->email }}

                                </td>


                                <td class="text-center">

                                    <span class="badge bg-warning text-dark px-3 py-2">

                                        Menunggu Persetujuan

                                    </span>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="6"
                                    class="text-center py-4"
                                >

                                    Tidak ada user yang menunggu persetujuan.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>



<!-- =====================================================
     MODAL NOTIFIKASI
===================================================== -->

<div
    class="modal fade"
    id="notificationModal"
    tabindex="-1"
    aria-labelledby="notificationModalLabel"
    aria-hidden="true"
>

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">


            <div class="modal-header">

                <h5
                    class="modal-title"
                    id="notificationModalLabel"
                >

                    <i class="fa fa-bell text-primary me-2"></i>

                    Notifikasi

                </h5>


                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                ></button>

            </div>


            <div class="modal-body notification-card">

                @forelse($pendingUsers as $user)

                    <div class="notification-item">

                        <div class="d-flex">

                            <span class="notification-dot mt-2"></span>


                            <div>

                                <h6 class="mb-1">

                                    Pendaftaran Akun Baru

                                </h6>


                                <p class="mb-1">

                                    <strong>
                                        {{ $user->name }}
                                    </strong>

                                    baru saja mendaftarkan akun.

                                </p>


                                <small class="text-muted">

                                    NIP:
                                    {{ $user->nip }}

                                    <br>

                                    Bagian:
                                    {{ $user->bagian }}

                                </small>

                            </div>

                        </div>

                    </div>

                @empty

                    <div class="empty-notification">

                        <i class="fa fa-bell-slash fa-2x mb-3"></i>

                        <p class="mb-0">

                            Tidak ada notifikasi baru.

                        </p>

                    </div>

                @endforelse

            </div>


            <div class="modal-footer">

                <a
                    href="{{ route('admin.users') }}"
                    class="btn btn-primary"
                >

                    Kelola User

                </a>


                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal"
                >

                    Tutup

                </button>

            </div>

        </div>

    </div>

</div>



<!-- =====================================================
     CHART JS
     Grafik Pagu dan Realisasi per Kegiatan
     (disamakan dengan halaman Laporan)
===================================================== -->

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>

document.addEventListener('DOMContentLoaded', function () {

    const canvas = document.getElementById('realisasi-anggaran');

    if (!canvas) {
        return;
    }

    if (typeof Chart === 'undefined') {

        console.error('Chart.js belum tersedia.');

        return;

    }

    let labels = @json($chartLabels ?? []);
    let pagu = @json($chartPagu ?? []);
    let realisasi = @json($chartRealisasi ?? []);

    if (!Array.isArray(labels)) {
        labels = [];
    }

    if (!Array.isArray(pagu)) {
        pagu = [];
    }

    if (!Array.isArray(realisasi)) {
        realisasi = [];
    }

    pagu = pagu.map(function (value) {
        return Number(value) || 0;
    });

    realisasi = realisasi.map(function (value) {
        return Number(value) || 0;
    });

    new Chart(canvas, {

        type: 'bar',

        data: {

            labels: labels,

            datasets: [

                {
                    label: 'Pagu Diajukan',

                    data: pagu,

                    backgroundColor: '#20d9c5',

                    borderRadius: 5,

                    borderSkipped: false
                },


                {
                    label: 'Realisasi',

                    data: realisasi,

                    backgroundColor: '#20e64d',

                    borderRadius: 5,

                    borderSkipped: false
                }

            ]

        },

        options: {

            responsive: true,

            maintainAspectRatio: false,

            interaction: {

                mode: 'index',

                intersect: false

            },

            plugins: {

                legend: {

                    display: false

                },

                tooltip: {

                    callbacks: {

                        label: function (context) {

                            const value = Number(context.raw || 0);

                            return context.dataset.label + ': Rp ' + value.toLocaleString('id-ID');

                        }

                    }

                }

            },

            scales: {

                x: {

                    grid: {

                        display: false

                    },

                    ticks: {

                        color: '#555',

                        font: {

                            size: 10

                        },

                        maxRotation: 45,

                        minRotation: 0

                    }

                },

                y: {

                    beginAtZero: true,

                    grid: {

                        color: 'rgba(0,0,0,.06)'

                    },

                    ticks: {

                        color: '#555',

                        font: {

                            size: 10

                        },

                        callback: function (value) {

                            const number = Number(value);

                            if (number >= 1000000000) {

                                return 'Rp ' + (number / 1000000000).toFixed(1) + ' M';

                            }

                            if (number >= 1000000) {

                                return 'Rp ' + (number / 1000000).toFixed(0) + ' Jt';

                            }

                            if (number >= 1000) {

                                return 'Rp ' + (number / 1000).toFixed(0) + ' Rb';

                            }

                            return 'Rp ' + number;

                        }

                    }

                }

            }

        }

    });

});

</script>

@endsection