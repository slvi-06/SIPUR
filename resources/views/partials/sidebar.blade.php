{{-- =========================================================
     SIDEBAR SIPUR
     Menu otomatis berdasarkan role
========================================================= --}}

@php
    $sidebarUser = auth()->user();

    $dashboardRoute = 'login';

    if ($sidebarUser) {
        if ($sidebarUser->role === 'admin') {
            $dashboardRoute = 'admin.dashboard';
        } elseif ($sidebarUser->role === 'super_admin') {
            $dashboardRoute = 'superadmin.dashboard';
        } else {
            $dashboardRoute = 'dashboard';
        }
    }
@endphp

@if($sidebarUser)

<div class="sidebar pe-4 pb-3">

    <nav class="navbar bg-light navbar-light">

        <a href="{{ route($dashboardRoute) }}" class="navbar-brand mx-4 mb-4">

            <div class="sidebar-brand">

                <div class="sidebar-logo-wrapper">
                    <img
                        src="{{ asset('assets/images/logo_setda.png') }}"
                        alt="Logo Kabupaten Tegal"
                        class="sidebar-logo"
                        onerror="this.style.display='none';"
                    >
                </div>

                <div class="sidebar-brand-text">
                    <div class="sidebar-instansi">SEKRETARIAT DAERAH</div>
                    <div class="sidebar-kabupaten">KABUPATEN TEGAL</div>
                </div>

            </div>

        </a>

        <div class="navbar-nav w-100">

            <a href="{{ route($dashboardRoute) }}" class="nav-item nav-link {{ request()->routeIs('admin.dashboard', 'superadmin.dashboard', 'dashboard') ? 'active' : '' }}">
                <i class="fa fa-tachometer-alt me-2"></i>
                Dashboard
            </a>

            @if($sidebarUser->role === 'super_admin')
                <a href="{{ route('superadmin.admins') }}" class="nav-item nav-link {{ request()->routeIs('superadmin.admins*') ? 'active' : '' }}">
                    <i class="fa fa-user-shield me-2"></i>
                    Data Admin
                </a>
            @endif

            @if($sidebarUser->isAdminOrAbove())
                <a href="{{ route('admin.users') }}" class="nav-item nav-link {{ request()->routeIs('admin.users*') ? 'active' : '' }}">
                    <i class="fa fa-users me-2"></i>
                    Data User
                </a>
            @endif

            @if($sidebarUser->isAdminOrAbove())
                <a href="{{ route('admin.anggaran.index') }}" class="nav-item nav-link {{ request()->routeIs('admin.anggaran.*') ? 'active' : '' }}">
                    <i class="fa fa-money-bill-wave me-2"></i>
                    Kegiatan & Dokumen
                </a>
            @else
                <a href="{{ route('user.anggaran.index') }}" class="nav-item nav-link {{ request()->routeIs('user.anggaran.*') ? 'active' : '' }}">
                    <i class="fa fa-money-bill-wave me-2"></i>
                    Kegiatan & Dokumen
                </a>
            @endif

            @if($sidebarUser->isAdminOrAbove())
                <a href="{{ route('spj.index') }}" class="nav-item nav-link {{ request()->routeIs('spj.*') ? 'active' : '' }}">
                    <i class="fa fa-file-invoice me-2"></i>
                    Kegiatan SPJ
                </a>
            @endif

            {{-- SPJ jenis LS (Langsung):
                 - admin / super admin : semua bagian
                 - user                : hanya bagiannya sendiri (data dikunci di controller) --}}
            @if($sidebarUser->isAdminOrAbove() && Route::has('admin.spj.ls'))
                <a href="{{ route('admin.spj.ls') }}" class="nav-item nav-link {{ request()->routeIs('admin.spj.ls') ? 'active' : '' }}">
                    <i class="fa fa-money-check-alt me-2"></i>
                    SPJ LS
                </a>
            @elseif(! $sidebarUser->isAdminOrAbove() && Route::has('user.spj.ls'))
                <a href="{{ route('user.spj.ls') }}" class="nav-item nav-link {{ request()->routeIs('user.spj.ls') ? 'active' : '' }}">
                    <i class="fa fa-money-check-alt me-2"></i>
                    SPJ LS
                </a>
            @endif

            {{-- SPJ yang sudah sampai tahap SPMGU:
                 - admin / super admin : semua bagian
                 - user                : hanya bagiannya sendiri (data dikunci di controller) --}}
            @if($sidebarUser->isAdminOrAbove())
                <a href="{{ route('admin.spj.spmgu') }}" class="nav-item nav-link {{ request()->routeIs('admin.spj.spmgu') ? 'active' : '' }}">
                    <i class="fa fa-file-signature me-2"></i>
                    SPJ SPMGU
                </a>
            @else
                <a href="{{ route('user.spj.spmgu') }}" class="nav-item nav-link {{ request()->routeIs('user.spj.spmgu') ? 'active' : '' }}">
                    <i class="fa fa-file-signature me-2"></i>
                    SPJ SPMGU
                </a>
            @endif

            @if($sidebarUser->isAdminOrAbove())
                <a href="{{ route('admin.laporan.index') }}" class="nav-item nav-link {{ request()->routeIs('admin.laporan.*') ? 'active' : '' }}">
                    <i class="fa fa-chart-bar me-2"></i>
                    Laporan
                </a>
            @else
                <a href="{{ route('user.laporan.index') }}" class="nav-item nav-link {{ request()->routeIs('user.laporan.*') ? 'active' : '' }}">
                    <i class="fa fa-chart-bar me-2"></i>
                    Laporan
                </a>
            @endif

            <div class="sidebar-section-title">
                <span>SISTEM</span>
            </div>

            <form action="{{ route('logout') }}" method="POST" class="m-0 p-0">
                @csrf
                <button type="submit" class="nav-item nav-link border-0 bg-transparent w-100 text-start">
                    <i class="fa fa-sign-out-alt me-2"></i>
                    Logout
                </button>
            </form>

        </div>

    </nav>

</div>

@endif


<style>

    .sidebar-brand {
        display: flex;
        align-items: center;
        width: 100%;
        min-height: 62px;
    }

    .sidebar-logo-wrapper {
        width: 52px;
        height: 58px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 11px;
    }

    .sidebar-logo {
        width: 52px !important;
        height: 52px !important;
        object-fit: contain;
        display: block;
    }

    .sidebar-brand-text {
        display: flex;
        flex-direction: column;
        justify-content: center;
        line-height: 1.15;
        min-width: 0;
    }

    .sidebar-instansi {
        color: #0d9bf2;
        font-size: 14px;
        font-weight: 700;
        letter-spacing: 0.15px;
        white-space: nowrap;
        margin-bottom: 4px;
    }

    .sidebar-kabupaten {
        color: #6c757d;
        font-size: 12px;
        font-weight: 600;
        letter-spacing: 0.15px;
        white-space: nowrap;
    }

    .sidebar .nav-link {
        padding-top: 11px;
        padding-bottom: 11px;
        font-size: 13px;
    }

    .sidebar .nav-link i {
        width: 20px;
        text-align: center;
        font-size: 14px;
    }

    .sidebar-section-title {
        margin: 20px 24px 6px;
        padding-top: 13px;
        border-top: 1px solid #e9ecef;
    }

    .sidebar-section-title span {
        display: block;
        font-size: 10px;
        font-weight: 700;
        color: #9aa3ad;
        letter-spacing: 1px;
    }

    .sidebar form button {
        cursor: pointer;
    }

    .sidebar form button:hover {
        color: #0d9bf2;
    }

    @media (max-width: 576px) {

        .sidebar-brand {
            margin-left: 0;
        }

        .sidebar-logo-wrapper {
            width: 45px;
            margin-right: 8px;
        }

        .sidebar-logo {
            width: 45px !important;
            height: 45px !important;
        }

        .sidebar-instansi {
            font-size: 12px;
        }

        .sidebar-kabupaten {
            font-size: 10px;
        }

    }

</style>