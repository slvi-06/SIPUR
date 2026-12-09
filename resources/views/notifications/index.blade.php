@extends('layouts.app')

@section('title', 'Semua Notifikasi - SIPUR')

@section('content')

<style>
    .notification-page {
        padding: 28px 30px;
    }

    .notification-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
    }

    .notification-title {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .notification-title-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: #eaf3ff;
        color: #0d6efd;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    .notification-card {
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #e9ecef;
        overflow: hidden;
        box-shadow: 0 3px 12px rgba(0,0,0,.04);
    }

    .notification-row {
        padding: 18px 20px;
        border-bottom: 1px solid #eeeeee;
        transition: .2s;
    }

    .notification-row:last-child {
        border-bottom: none;
    }

    .notification-row:hover {
        background: #f8fbff;
    }

    .notification-row.unread {
        background: #eef6ff;
    }

    .notification-row-inner {
        display: flex;
        align-items: flex-start;
        gap: 15px;
    }

    .notification-page-icon {
        width: 45px;
        height: 45px;
        min-width: 45px;
        border-radius: 50%;
        background: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 8px rgba(0,0,0,.06);
    }

    .notification-content {
        flex: 1;
    }

    .notification-content h6 {
        margin-bottom: 5px;
        font-weight: 700;
    }

    .notification-message {
        color: #6c757d;
        margin-bottom: 6px;
    }

    .notification-time {
        font-size: 12px;
        color: #999;
    }

    .notification-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 12px;
    }

    .empty-notification {
        padding: 70px 20px;
        text-align: center;
        color: #6c757d;
    }

    .empty-notification i {
        font-size: 45px;
        margin-bottom: 15px;
        color: #198754;
    }

    @media(max-width: 768px) {

        .notification-page {
            padding: 20px 15px;
        }

        .notification-header {
            align-items: flex-start;
            gap: 15px;
            flex-direction: column;
        }

        .notification-row-inner {
            gap: 10px;
        }
    }
</style>


<div class="notification-page">

    {{-- HEADER --}}
    <div class="notification-header">

        <div class="notification-title">

            <div class="notification-title-icon">
                <i class="fa fa-bell"></i>
            </div>

            <div>
                <h4 class="mb-1 fw-bold">
                    Semua Notifikasi
                </h4>

                <small class="text-muted">
                    Informasi dan aktivitas terbaru SIPUR
                </small>
            </div>

        </div>


        @if($notifications->whereNull('read_at')->count() > 0)

            <form
                action="{{ route('notifications.readAll') }}"
                method="POST"
            >

                @csrf

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    <i class="fa fa-check-double me-1"></i>
                    Tandai Semua Dibaca
                </button>

            </form>

        @endif

    </div>


    {{-- LIST NOTIFICATION --}}
    <div class="notification-card">

        @forelse($notifications as $notification)

            <div
                class="notification-row
                {{ is_null($notification->read_at) ? 'unread' : '' }}"
            >

                <div class="notification-row-inner">


                    {{-- ICON --}}
                    <div class="notification-page-icon">

                        @if($notification->type === 'user_register')

                            <i class="fa fa-user-plus text-primary"></i>

                        @elseif($notification->type === 'kegiatan')

                            <i class="fa fa-clipboard-list text-warning"></i>

                        @elseif($notification->type === 'spj')

                            <i class="fa fa-file-invoice text-info"></i>

                        @elseif($notification->type === 'anggaran')

                            <i class="fa fa-money-bill-wave text-success"></i>

                        @elseif($notification->type === 'revisi')

                            <i class="fa fa-redo text-danger"></i>

                        @elseif($notification->type === 'disetujui')

                            <i class="fa fa-check-circle text-success"></i>

                        @elseif($notification->type === 'cair')

                            <i class="fa fa-money-check-alt text-success"></i>

                        @else

                            <i class="fa fa-bell text-secondary"></i>

                        @endif

                    </div>


                    {{-- CONTENT --}}
                    <div class="notification-content">

                        <div class="d-flex justify-content-between align-items-start gap-2">

                            <h6>
                                {{ $notification->title }}
                            </h6>


                            @if(is_null($notification->read_at))

                                <span class="badge bg-primary rounded-pill">
                                    Baru
                                </span>

                            @else

                                <span class="badge bg-light text-secondary">
                                    Dibaca
                                </span>

                            @endif

                        </div>


                        <div class="notification-message">

                            {{ $notification->message }}

                        </div>


                        <div class="notification-time">

                            <i class="fa fa-clock me-1"></i>

                            {{ $notification->created_at->diffForHumans() }}

                        </div>


                        {{-- ACTION --}}
                        <div class="notification-actions">


                            {{-- TANDAI DIBACA --}}
                            @if(is_null($notification->read_at))

                                <form
                                    action="{{ route('notifications.read', $notification->id) }}"
                                    method="POST"
                                >

                                    @csrf

                                    <button
                                        type="submit"
                                        class="btn btn-sm btn-outline-primary"
                                    >

                                        <i class="fa fa-check me-1"></i>

                                        Tandai Dibaca

                                    </button>

                                </form>

                            @endif


                            {{-- USER REGISTER --}}
                            @if(
                                $notification->type === 'user_register' &&
                                auth()->user()->isAdminOrAbove()
                            )

                                <a
                                    href="{{ route('admin.users') }}"
                                    class="btn btn-sm btn-primary"
                                >

                                    <i class="fa fa-users me-1"></i>

                                    Kelola User

                                </a>

                            @endif


                            {{-- KEGIATAN --}}
                            @if(
                                $notification->type === 'kegiatan' &&
                                auth()->user()->isAdminOrAbove()
                            )

                                <a
                                    href="{{ route('admin.anggaran.index') }}"
                                    class="btn btn-sm btn-warning"
                                >

                                    <i class="fa fa-eye me-1"></i>

                                    Lihat Kegiatan

                                </a>

                            @endif


                            {{-- ANGGARAN --}}
                            @if(
                                $notification->type === 'anggaran' &&
                                auth()->user()->isAdminOrAbove()
                            )

                                <a
                                    href="{{ route('admin.anggaran.index') }}"
                                    class="btn btn-sm btn-success"
                                >

                                    <i class="fa fa-eye me-1"></i>

                                    Lihat Anggaran

                                </a>

                            @endif


                            {{-- SPJ --}}
                            @if($notification->type === 'spj')

                                @if(auth()->user()->isAdminOrAbove())

                                    <a
                                        href="{{ route('spj.index') }}"
                                        class="btn btn-sm btn-info text-white"
                                    >

                                        <i class="fa fa-file-invoice me-1"></i>

                                        Lihat SPJ

                                    </a>

                                @else

                                    <a
                                        href="{{ route('dashboard') }}"
                                        class="btn btn-sm btn-info text-white"
                                    >

                                        <i class="fa fa-eye me-1"></i>

                                        Lihat SPJ

                                    </a>

                                @endif

                            @endif


                            {{-- REVISI --}}
                            @if($notification->type === 'revisi')

                                <a
                                    href="{{ route('dashboard') }}"
                                    class="btn btn-sm btn-danger"
                                >

                                    <i class="fa fa-redo me-1"></i>

                                    Lihat Detail

                                </a>

                            @endif


                            {{-- DISETUJUI --}}
                            @if($notification->type === 'disetujui')

                                <a
                                    href="{{ route('dashboard') }}"
                                    class="btn btn-sm btn-success"
                                >

                                    <i class="fa fa-check-circle me-1"></i>

                                    Lihat Detail

                                </a>

                            @endif


                            {{-- CAIR --}}
                            @if($notification->type === 'cair')

                                <a
                                    href="{{ route('dashboard') }}"
                                    class="btn btn-sm btn-success"
                                >

                                    <i class="fa fa-money-bill me-1"></i>

                                    Lihat Detail

                                </a>

                            @endif

                        </div>

                    </div>

                </div>

            </div>

        @empty

            <div class="empty-notification">

                <i class="fa fa-check-circle"></i>

                <h5 class="fw-bold">
                    Tidak Ada Notifikasi
                </h5>

                <p class="mb-0">
                    Belum ada aktivitas atau informasi untuk kamu.
                </p>

            </div>

        @endforelse

    </div>


    {{-- PAGINATION --}}
    @if($notifications->hasPages())

        <div class="mt-4">

            {{ $notifications->links() }}

        </div>

    @endif

</div>

@endsection