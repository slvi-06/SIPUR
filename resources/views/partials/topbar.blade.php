<nav class="navbar navbar-expand bg-light navbar-light sticky-top px-4 py-0 sipur-navbar">

    @php

        /*
        |--------------------------------------------------------------------------
        | USER LOGIN
        |--------------------------------------------------------------------------
        */

        $loggedUser = auth()->user();

        if (!$loggedUser) {
            return;
        }


        /*
        |--------------------------------------------------------------------------
        | ROLE
        |--------------------------------------------------------------------------
        */

        $userRole = $loggedUser->role ?? 'user';

        $isSuperAdmin = $userRole === 'super_admin';

        $isAdmin = $userRole === 'admin';

        $isUser = $userRole === 'user';


        /*
        |--------------------------------------------------------------------------
        | ROLE NAME
        |--------------------------------------------------------------------------
        */

        $roleName = match ($userRole) {

            'super_admin' => 'Super Admin',

            'admin' => 'Admin',

            'user' => 'User',

            default => ucfirst($userRole),

        };


        /*
        |--------------------------------------------------------------------------
        | PROFILE PHOTO
        |--------------------------------------------------------------------------
        */

        $profilePhoto = !empty($loggedUser->profile_photo)
            ? asset('storage/' . $loggedUser->profile_photo)
            : asset('assets/dashmin-1.0.0/img/user.jpg');


        /*
        |--------------------------------------------------------------------------
        | NOTIFICATION
        |--------------------------------------------------------------------------
        */

        $topbarNotifications = \App\Models\Notification::where(
            'recipient_id',
            $loggedUser->id
        )
        ->latest()
        ->take(10)
        ->get();


        $topbarUnreadNotifications = \App\Models\Notification::where(
            'recipient_id',
            $loggedUser->id
        )
        ->whereNull('read_at')
        ->count();


        /*
        |--------------------------------------------------------------------------
        | MESSAGE
        |--------------------------------------------------------------------------
        */

        $topbarMessages = collect();

        $topbarUnreadMessages = 0;


        /*
        |--------------------------------------------------------------------------
        | AMBIL PESAN
        |--------------------------------------------------------------------------
        */

        if (class_exists(\App\Models\Message::class)) {

            $topbarMessages = \App\Models\Message::where(
                'recipient_id',
                $loggedUser->id
            )
            ->latest()
            ->take(10)
            ->with('sender')
            ->get();


            $topbarUnreadMessages = \App\Models\Message::where(
                'recipient_id',
                $loggedUser->id
            )
            ->whereNull('read_at')
            ->count();

        }

    @endphp


    {{-- =========================================================
         MOBILE LOGO
    ========================================================== --}}

    <a
        href="{{ route($loggedUser->dashboardRouteName()) }}"
        class="navbar-brand d-flex d-lg-none me-4"
    >

        <h2 class="text-primary mb-0">
            <i class="fa fa-landmark"></i>
        </h2>

    </a>


    {{-- =========================================================
         SIDEBAR TOGGLE
    ========================================================== --}}

    <a
        href="#"
        class="sidebar-toggler flex-shrink-0"
    >

        <i class="fa fa-bars"></i>

    </a>


    {{-- =========================================================
         SEARCH
    ========================================================== --}}

    <form
        class="d-none d-md-flex ms-4 sipur-search"
        action="#"
        method="GET"
    >

        <input
            class="form-control border-0"
            type="search"
            name="search"
            placeholder="Cari..."
        >

    </form>


    {{-- =========================================================
         NAVBAR RIGHT
    ========================================================== --}}

    <div class="navbar-nav align-items-center ms-auto sipur-navbar-right">


        {{-- =====================================================
             MESSAGE
        ====================================================== --}}

        <div class="nav-item dropdown sipur-nav-item">

            <a
                href="#"
                class="nav-link sipur-nav-link message-nav-link"
                data-bs-toggle="dropdown"
                aria-expanded="false"
            >

                <span class="sipur-nav-icon">

                    <i class="fa fa-envelope"></i>

                </span>


                <span class="d-none d-lg-inline message-label">
                    Message
                </span>


                @if($topbarUnreadMessages > 0)

                    <span class="topbar-message-badge">

                        {{
                            $topbarUnreadMessages > 99
                                ? '99+'
                                : $topbarUnreadMessages
                        }}

                    </span>

                @endif

            </a>


            {{-- MESSAGE DROPDOWN --}}

            <div
                class="dropdown-menu dropdown-menu-end sipur-dropdown message-dropdown"
            >

                {{-- HEADER --}}

                <div class="sipur-dropdown-header">

                    <div class="sipur-dropdown-header-left">

                        <div class="sipur-dropdown-icon message-dropdown-icon">

                            <i class="fa fa-envelope"></i>

                        </div>


                        <div>

                            <h6>
                                Pesan
                            </h6>

                            <small>

                                @if($isSuperAdmin)

                                    Komunikasi dengan Admin & User

                                @elseif($isAdmin)

                                    Komunikasi dengan User

                                @else

                                    Pesan dari Admin & Super Admin

                                @endif

                            </small>

                        </div>

                    </div>

                </div>


                <div class="dropdown-divider m-0"></div>


                {{-- MESSAGE LIST --}}

                <div class="message-list">

                    @forelse($topbarMessages as $message)

                        @php

                            /*
                            |--------------------------------------------------------------------------
                            | PENGIRIM
                            |--------------------------------------------------------------------------
                            */

                            $sender = null;

                            if (isset($message->sender)) {

                                $sender = $message->sender;

                            } elseif (
                                isset($message->sender_id) &&
                                class_exists(\App\Models\User::class)
                            ) {

                                $sender = \App\Models\User::find(
                                    $message->sender_id
                                );

                            }


                            /*
                            |--------------------------------------------------------------------------
                            | NAMA PENGIRIM
                            |--------------------------------------------------------------------------
                            */

                            $senderName = $sender->name
                                ?? $message->sender_name
                                ?? 'Pengguna';


                            /*
                            |--------------------------------------------------------------------------
                            | SUBJECT
                            |--------------------------------------------------------------------------
                            */

                            $messageSubject = $message->subject
                                ?? 'Pesan Baru';


                            /*
                            |--------------------------------------------------------------------------
                            | BODY
                            |--------------------------------------------------------------------------
                            */

                            $messageBody = $message->body
                                ?? $message->message
                                ?? '-';

                        @endphp


                        <a
                            href="{{ route('messages.show', $message->id) }}"
                            class="message-list-item
                            {{ is_null($message->read_at)
                                ? 'message-unread'
                                : '' }}"
                        >

                            {{-- AVATAR --}}

                            <div class="message-item-avatar">

                                @if($sender && !empty($sender->profile_photo))

                                    <img
                                        src="{{ asset('storage/' . $sender->profile_photo) }}"
                                        alt="{{ $senderName }}"
                                    >

                                @else

                                    <i class="fa fa-user"></i>

                                @endif

                            </div>


                            {{-- BODY --}}

                            <div class="message-list-body">

                                <div class="message-list-top">

                                    <strong>
                                        {{ $senderName }}
                                    </strong>


                                    @if(is_null($message->read_at))

                                        <span class="message-new">
                                            Baru
                                        </span>

                                    @endif

                                </div>


                                <div class="message-subject">

                                    {{ $messageSubject }}

                                </div>


                                <div class="message-preview">

                                    {{ \Illuminate\Support\Str::limit($messageBody, 65) }}

                                </div>


                                <div class="message-time">

                                    <i class="fa fa-clock me-1"></i>

                                    {{
                                        $message->created_at
                                            ? $message->created_at->diffForHumans()
                                            : '-'
                                    }}

                                </div>

                            </div>

                        </a>

                    @empty

                        <div class="message-empty">

                            <div class="message-empty-icon">

                                <i class="fa fa-comments"></i>

                            </div>


                            <h6>
                                Belum ada pesan
                            </h6>


                            <p>

                                @if($isSuperAdmin)

                                    Belum ada pesan dari Admin atau User.

                                @elseif($isAdmin)

                                    Belum ada pesan dari User atau Super Admin.

                                @else

                                    Belum ada pesan dari Admin atau Super Admin.

                                @endif

                            </p>

                        </div>

                    @endforelse

                </div>


                <div class="dropdown-divider m-0"></div>


                {{-- FOOTER MESSAGE --}}

                <a
                    href="{{ route('messages.index') }}"
                    class="sipur-dropdown-footer"
                >

                    <span>
                        Lihat Semua Pesan
                    </span>


                    <i class="fa fa-arrow-right"></i>

                </a>

            </div>

        </div>


        {{-- =====================================================
             NOTIFICATION
        ====================================================== --}}

        <div class="nav-item dropdown sipur-nav-item">

            <a
                href="#"
                class="nav-link sipur-nav-link notification-nav-link"
                data-bs-toggle="dropdown"
                aria-expanded="false"
            >

                <span class="sipur-nav-icon notification-icon-wrapper">

                    <i class="fa fa-bell"></i>

                </span>


                @if($topbarUnreadNotifications > 0)

                    <span
                        class="topbar-notif-badge"
                        id="notification-count"
                    >

                        {{
                            $topbarUnreadNotifications > 99
                                ? '99+'
                                : $topbarUnreadNotifications
                        }}

                    </span>

                @endif


                <span class="d-none d-lg-inline">
                    Notification
                </span>

            </a>


            {{-- NOTIFICATION DROPDOWN --}}

            <div
                class="dropdown-menu dropdown-menu-end sipur-dropdown notification-dropdown"
            >

                {{-- HEADER --}}

                <div class="sipur-dropdown-header">

                    <div class="sipur-dropdown-header-left">

                        <div class="sipur-dropdown-icon notification-dropdown-icon">

                            <i class="fa fa-bell"></i>

                        </div>


                        <div>

                            <h6>
                                Notifikasi
                            </h6>


                            <small>

                                @if($isSuperAdmin)

                                    Aktivitas Sistem & Administrasi

                                @elseif($isAdmin)

                                    Aktivitas Administrasi

                                @else

                                    Informasi Akun & SPJ

                                @endif

                            </small>

                        </div>

                    </div>


                    {{-- MARK ALL --}}

                    @if($topbarUnreadNotifications > 0)

                        <form
                            action="{{ route('notifications.readAll') }}"
                            method="POST"
                        >

                            @csrf

                            <button
                                type="submit"
                                class="btn btn-link notification-mark-all"
                            >

                                Tandai semua

                            </button>

                        </form>

                    @endif

                </div>


                <div class="dropdown-divider m-0"></div>


                {{-- NOTIFICATION LIST --}}

                <div
                    class="notification-list"
                    id="notification-list"
                >

                    @forelse($topbarNotifications as $notification)

                        @php

                            $iconClass = 'fa-bell';

                            $iconColor = 'notification-default';


                            switch ($notification->type) {

                                case 'user_register':

                                    $iconClass = 'fa-user-plus';

                                    $iconColor = 'notification-primary';

                                    break;


                                case 'account_approved':
                                case 'user_approved':
                                case 'disetujui':
                                case 'spj_approved':

                                    $iconClass = 'fa-check';

                                    $iconColor = 'notification-success';

                                    break;


                                case 'account_rejected':
                                case 'user_rejected':
                                case 'ditolak':

                                    $iconClass = 'fa-times';

                                    $iconColor = 'notification-neutral';

                                    break;


                                case 'spj':
                                case 'spj_submitted':

                                    $iconClass = 'fa-file-invoice';

                                    $iconColor = 'notification-info';

                                    break;


                                case 'revisi':
                                case 'spj_revision':

                                    $iconClass = 'fa-redo';

                                    $iconColor = 'notification-secondary';

                                    break;


                                case 'cair':
                                case 'spj_paid':

                                    $iconClass = 'fa-money-check-alt';

                                    $iconColor = 'notification-success';

                                    break;


                                case 'kegiatan':

                                    $iconClass = 'fa-clipboard-list';

                                    $iconColor = 'notification-warning';

                                    break;


                                case 'anggaran':

                                    $iconClass = 'fa-money-bill-wave';

                                    $iconColor = 'notification-success';

                                    break;

                            }

                        @endphp


                        <div
                            class="notification-item
                            {{ is_null($notification->read_at)
                                ? 'notification-unread'
                                : '' }}"
                        >

                            <div class="notification-item-content">

                                {{-- ICON --}}

                                <div
                                    class="notification-item-icon {{ $iconColor }}"
                                >

                                    <i class="fa {{ $iconClass }}"></i>

                                </div>


                                {{-- BODY --}}

                                <div class="notification-item-body">

                                    {{-- TITLE --}}

                                    <div class="notification-title-row">

                                        <span class="notification-title">

                                            {{ $notification->title }}

                                        </span>


                                        @if(is_null($notification->read_at))

                                            <span class="notification-new">
                                                Baru
                                            </span>

                                        @endif

                                    </div>


                                    {{-- MESSAGE --}}

                                    <div class="notification-message">

                                        {{ $notification->message }}

                                    </div>


                                    {{-- TIME --}}

                                    <div class="notification-time">

                                        <i class="fa fa-clock me-1"></i>

                                        {{
                                            $notification->created_at
                                                ? $notification->created_at->diffForHumans()
                                                : '-'
                                        }}

                                    </div>


                                    {{-- =================================================
                                         ACTION ADMIN
                                    ================================================== --}}

                                    @if($isAdmin || $isSuperAdmin)

                                        {{-- USER REGISTER --}}

                                        @if($notification->type === 'user_register')

                                            <div class="notification-actions">

                                                <button
                                                    type="button"
                                                    class="btn btn-primary btn-sm"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#notificationModal{{ $notification->id }}"
                                                >

                                                    <i class="fa fa-eye me-1"></i>

                                                    Detail

                                                </button>


                                                @if(is_null($notification->read_at))

                                                    <form
                                                        action="{{ route('notifications.read', $notification->id) }}"
                                                        method="POST"
                                                    >

                                                        @csrf

                                                        <button
                                                            type="submit"
                                                            class="btn btn-light btn-sm"
                                                            title="Tandai dibaca"
                                                        >

                                                            <i class="fa fa-check"></i>

                                                        </button>

                                                    </form>

                                                @endif

                                            </div>

                                        @endif


                                        {{-- KEGIATAN --}}

                                        @if($notification->type === 'kegiatan')

                                            <div class="notification-actions">

                                                <a
                                                    href="{{ route('admin.anggaran.index') }}"
                                                    class="btn btn-warning btn-sm"
                                                >

                                                    <i class="fa fa-eye me-1"></i>

                                                    Kegiatan

                                                </a>

                                            </div>

                                        @endif


                                        {{-- ANGGARAN --}}

                                        @if($notification->type === 'anggaran')

                                            <div class="notification-actions">

                                                <a
                                                    href="{{ route('admin.anggaran.index') }}"
                                                    class="btn btn-success btn-sm"
                                                >

                                                    <i class="fa fa-eye me-1"></i>

                                                    Anggaran

                                                </a>

                                            </div>

                                        @endif


                                        {{-- SPJ --}}

                                        @if(
                                            in_array($notification->type, [
                                                'spj',
                                                'spj_submitted'
                                            ])
                                        )

                                            <div class="notification-actions">

                                                <a
                                                    href="{{ route('spj.index') }}"
                                                    class="btn btn-info btn-sm text-white"
                                                >

                                                    <i class="fa fa-file-invoice me-1"></i>

                                                    SPJ

                                                </a>

                                            </div>

                                        @endif

                                    @endif


                                    {{-- =================================================
                                         ACTION USER
                                    ================================================== --}}

                                    @if($isUser)

                                        {{-- SPJ --}}

                                        @if(
                                            in_array($notification->type, [
                                                'spj',
                                                'spj_submitted'
                                            ])
                                        )

                                            <div class="notification-actions">

                                                <a
                                                    href="{{ route('dashboard') }}"
                                                    class="btn btn-info btn-sm text-white"
                                                >

                                                    <i class="fa fa-eye me-1"></i>

                                                    Lihat SPJ

                                                </a>

                                            </div>

                                        @endif


                                        {{-- REVISI --}}

                                        @if(
                                            in_array($notification->type, [
                                                'revisi',
                                                'spj_revision'
                                            ])
                                        )

                                            <div class="notification-actions">

                                                <a
                                                    href="{{ route('dashboard') }}"
                                                    class="btn btn-secondary btn-sm"
                                                >

                                                    <i class="fa fa-redo me-1"></i>

                                                    Lihat Revisi

                                                </a>

                                            </div>

                                        @endif


                                        {{-- DISETUJUI --}}

                                        @if(
                                            in_array($notification->type, [
                                                'disetujui',
                                                'spj_approved',
                                                'account_approved'
                                            ])
                                        )

                                            <div class="notification-actions">

                                                <a
                                                    href="{{ route('dashboard') }}"
                                                    class="btn btn-success btn-sm"
                                                >

                                                    <i class="fa fa-check me-1"></i>

                                                    Lihat Detail

                                                </a>

                                            </div>

                                        @endif


                                        {{-- DITOLAK --}}

                                        @if(
                                            in_array($notification->type, [
                                                'ditolak',
                                                'account_rejected'
                                            ])
                                        )

                                            <div class="notification-actions">

                                                <a
                                                    href="{{ route('dashboard') }}"
                                                    class="btn btn-secondary btn-sm"
                                                >

                                                    <i class="fa fa-times me-1"></i>

                                                    Lihat Detail

                                                </a>

                                            </div>

                                        @endif


                                        {{-- CAIR --}}

                                        @if(
                                            in_array($notification->type, [
                                                'cair',
                                                'spj_paid'
                                            ])
                                        )

                                            <div class="notification-actions">

                                                <a
                                                    href="{{ route('dashboard') }}"
                                                    class="btn btn-success btn-sm"
                                                >

                                                    <i class="fa fa-money-bill"></i>

                                                    Lihat Detail

                                                </a>

                                            </div>

                                        @endif

                                    @endif

                                </div>

                            </div>

                        </div>


                    @empty

                        <div class="notification-empty">

                            <div class="notification-empty-icon">

                                <i class="fa fa-check"></i>

                            </div>


                            <h6>
                                Tidak ada notifikasi
                            </h6>


                            <p>
                                Semua aktivitas terbaru akan muncul di sini.
                            </p>

                        </div>

                    @endforelse

                </div>


                {{-- FOOTER --}}

                @if($topbarNotifications->count() > 0)

                    <div class="dropdown-divider m-0"></div>

                @endif


                <a
                    href="{{ route('notifications.index') }}"
                    class="sipur-dropdown-footer"
                >

                    <span>
                        Lihat Semua Notifikasi
                    </span>


                    <i class="fa fa-arrow-right"></i>

                </a>

            </div>

        </div>


        {{-- =====================================================
             PROFILE
        ====================================================== --}}

        <div class="nav-item dropdown sipur-nav-item">

            <a
                href="#"
                class="nav-link sipur-profile-link"
                data-bs-toggle="dropdown"
                aria-expanded="false"
            >

                <img
                    src="{{ $profilePhoto }}"
                    alt="{{ $loggedUser->name }}"
                    class="sipur-profile-photo"
                >


                <span class="d-none d-lg-inline sipur-profile-name">

                    {{ $loggedUser->name }}

                </span>


                <i class="fa fa-chevron-down sipur-profile-arrow"></i>

            </a>


            {{-- =================================================
                 PROFILE DROPDOWN
            ================================================== --}}

            <div
                class="dropdown-menu dropdown-menu-end sipur-dropdown profile-dropdown"
            >

                {{-- PROFILE HEADER --}}

                <div class="profile-header">

                    <img
                        src="{{ $profilePhoto }}"
                        alt="{{ $loggedUser->name }}"
                        class="profile-header-photo"
                    >


                    <div class="profile-header-info">

                        <h6>
                            {{ $loggedUser->name }}
                        </h6>


                        <span>
                            {{ $loggedUser->email }}
                        </span>


                        <div>

                            <span
                                class="profile-role
                                @if($isSuperAdmin)
                                    role-super-admin
                                @elseif($isAdmin)
                                    role-admin
                                @else
                                    role-user
                                @endif"
                            >

                                {{ $roleName }}

                            </span>

                        </div>

                    </div>

                </div>


                <div class="dropdown-divider m-0"></div>


                {{-- =================================================
                     MY PROFILE
                ================================================== --}}

                <a
                    href="{{ route('profile.index') }}"
                    class="profile-menu-item"
                >

                    <span class="profile-menu-icon text-primary">

                        <i class="fa fa-user"></i>

                    </span>


                    <span>

                        <strong>
                            My Profile
                        </strong>

                        <small>
                            Lihat informasi akun
                        </small>

                    </span>

                </a>


                {{-- =================================================
                     SETTINGS
                ================================================== --}}

                <a
                    href="{{ route('profile.edit') }}"
                    class="profile-menu-item"
                >

                    <span class="profile-menu-icon text-secondary">

                        <i class="fa fa-cog"></i>

                    </span>


                    <span>

                        <strong>
                            Pengaturan Akun
                        </strong>

                        <small>
                            Ubah data akun
                        </small>

                    </span>

                </a>

            </div>

        </div>

    </div>

</nav>


{{-- =========================================================
     MODAL PENDAFTARAN AKUN
========================================================= --}}

@if($isAdmin || $isSuperAdmin)

    @foreach($topbarNotifications as $notification)

        @if($notification->type === 'user_register')

            @php

                $userData = $notification->data ?? [];

                if (is_string($userData)) {

                    $userData = json_decode($userData, true) ?? [];

                }

            @endphp


            <div
                class="modal fade"
                id="notificationModal{{ $notification->id }}"
                tabindex="-1"
                aria-hidden="true"
            >

                <div class="modal-dialog modal-dialog-centered">

                    <div class="modal-content border-0 shadow-lg">

                        {{-- HEADER --}}

                        <div class="modal-header">

                            <h5 class="modal-title">

                                <i class="fa fa-user-plus text-primary me-2"></i>

                                Pendaftaran Akun Baru

                            </h5>


                            <button
                                type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                            ></button>

                        </div>


                        {{-- BODY --}}

                        <div class="modal-body">

                            <p class="text-muted">

                                Ada pengguna baru yang mendaftarkan akun
                                dan sedang menunggu persetujuan admin.

                            </p>


                            <div class="bg-light rounded p-3">

                                <div class="notification-detail-row">

                                    <span>

                                        <i class="fa fa-user me-2 text-primary"></i>

                                        Nama

                                    </span>


                                    <strong>

                                        {{ $userData['name'] ?? '-' }}

                                    </strong>

                                </div>


                                <div class="notification-detail-row">

                                    <span>

                                        <i class="fa fa-id-card me-2 text-primary"></i>

                                        NIP

                                    </span>


                                    <strong>

                                        {{ $userData['nip'] ?? '-' }}

                                    </strong>

                                </div>


                                <div class="notification-detail-row">

                                    <span>

                                        <i class="fa fa-building me-2 text-primary"></i>

                                        Bagian

                                    </span>


                                    <strong>

                                        {{ $userData['bagian'] ?? '-' }}

                                    </strong>

                                </div>


                                <div class="notification-detail-row">

                                    <span>

                                        <i class="fa fa-envelope me-2 text-primary"></i>

                                        Email

                                    </span>


                                    <strong>

                                        {{ $userData['email'] ?? '-' }}

                                    </strong>

                                </div>

                            </div>

                        </div>


                        {{-- FOOTER --}}

                        <div class="modal-footer">

                            @if(is_null($notification->read_at))

                                <form
                                    action="{{ route('notifications.read', $notification->id) }}"
                                    method="POST"
                                    class="me-auto"
                                >

                                    @csrf

                                    <button
                                        type="submit"
                                        class="btn btn-outline-secondary"
                                    >

                                        <i class="fa fa-check me-1"></i>

                                        Tandai Dibaca

                                    </button>

                                </form>

                            @endif


                            <button
                                type="button"
                                class="btn btn-secondary"
                                data-bs-dismiss="modal"
                            >

                                Tutup

                            </button>


                            <a
                                href="{{ route('admin.users') }}"
                                class="btn btn-primary"
                            >

                                <i class="fa fa-users me-1"></i>

                                Kelola User

                            </a>

                        </div>

                    </div>

                </div>

            </div>

        @endif

    @endforeach

@endif


<style>

/* =========================================================
   NAVBAR
========================================================= */

.sipur-navbar {
    min-height: 60px;
}

.sipur-navbar-right {
    gap: 4px;
}


/* =========================================================
   SEARCH
========================================================= */

.sipur-search {
    width: 250px;
}

.sipur-search input {
    height: 38px;
    border-radius: 8px !important;
    background: #ffffff;
}


/* =========================================================
   NAV ITEM
========================================================= */

.sipur-nav-item {
    position: relative;
}

.sipur-nav-link {
    height: 60px;
    display: flex !important;
    align-items: center;
    gap: 7px;
    padding: 0 12px !important;
    color: #6c757d !important;
    font-size: 13px;
    white-space: nowrap;
}

.sipur-nav-link:hover {
    color: #0d6efd !important;
}


/* =========================================================
   NAV ICON
========================================================= */

.sipur-nav-icon {
    width: 30px;
    height: 30px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    font-size: 15px;
}


/* =========================================================
   MESSAGE BADGE
========================================================= */

.message-nav-link {
    position: relative;
}

.topbar-message-badge {
    position: static !important;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    margin-left: -3px;
    border-radius: 20px;
    background: #0d6efd;
    color: #ffffff;
    font-size: 9px;
    font-weight: 700;
    line-height: 1;
}


/* =========================================================
   NOTIFICATION BADGE
========================================================= */

.notification-nav-link {
    position: relative;
}

.topbar-notif-badge {
    position: static !important;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    margin-left: -3px;
    border-radius: 20px;
    background: #0d6efd;
    color: #ffffff;
    font-size: 9px;
    font-weight: 700;
    line-height: 1;
}


/* =========================================================
   DROPDOWN GLOBAL
========================================================= */

.sipur-dropdown {
    margin-top: 5px !important;
    padding: 0;
    border: 0;
    border-radius: 10px !important;
    overflow: hidden;
    background: #ffffff !important;

    box-shadow:
        0 10px 30px rgba(0,0,0,.10),
        0 2px 8px rgba(0,0,0,.05);
}


/* =========================================================
   DROPDOWN HEADER
========================================================= */

.sipur-dropdown-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 16px;
    background: #ffffff;
}

.sipur-dropdown-header-left {
    display: flex;
    align-items: center;
}

.sipur-dropdown-header h6 {
    margin: 0;
    color: #212529;
    font-size: 14px;
    font-weight: 700;
}

.sipur-dropdown-header small {
    display: block;
    margin-top: 2px;
    color: #9aa0a6;
    font-size: 10px;
}


/* =========================================================
   DROPDOWN ICON
========================================================= */

.sipur-dropdown-icon {
    width: 38px;
    height: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 10px;
    border-radius: 10px;
}

.message-dropdown-icon {
    background: #eef6ff;
    color: #0d6efd;
}

.notification-dropdown-icon {
    background: #eef6ff;
    color: #0d6efd;
}


/* =========================================================
   MESSAGE
========================================================= */

.message-dropdown {
    width: 370px;
}

.message-list {
    max-height: 420px;
    overflow-y: auto;
}

.message-list-item {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 12px 15px;
    background: #ffffff;
    color: #212529;
    text-decoration: none;
    border-bottom: 1px solid #f1f3f5;
    transition: .2s ease;
}

.message-list-item:hover {
    background: #f8faff;
    color: #212529;
}

.message-unread {
    background: #f1f7ff;
}

.message-unread:hover {
    background: #eaf3ff;
}


/* =========================================================
   MESSAGE AVATAR
========================================================= */

.message-item-avatar {
    width: 38px;
    height: 38px;
    min-width: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border-radius: 50%;
    background: #eef6ff;
    color: #0d6efd;
    font-size: 14px;
}

.message-item-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}


/* =========================================================
   MESSAGE BODY
========================================================= */

.message-list-body {
    flex: 1;
    min-width: 0;
}

.message-list-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.message-list-top strong {
    overflow: hidden;
    color: #212529;
    font-size: 11px;
    font-weight: 700;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.message-new {
    flex-shrink: 0;
    padding: 2px 6px;
    border-radius: 20px;
    background: #0d6efd;
    color: #ffffff;
    font-size: 8px;
    font-weight: 700;
}

.message-subject {
    margin-top: 2px;
    color: #495057;
    font-size: 11px;
    font-weight: 600;
}

.message-preview {
    margin-top: 2px;
    overflow: hidden;
    color: #8b939b;
    font-size: 10px;
    line-height: 1.4;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.message-time {
    margin-top: 4px;
    color: #adb5bd;
    font-size: 9px;
}


/* =========================================================
   EMPTY MESSAGE
========================================================= */

.message-empty {
    padding: 30px 20px;
    text-align: center;
}

.message-empty-icon {
    width: 55px;
    height: 55px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 12px;
    border-radius: 50%;
    background: #eef6ff;
    color: #0d6efd;
    font-size: 22px;
}

.message-empty h6 {
    margin-bottom: 5px;
    font-size: 14px;
    font-weight: 700;
}

.message-empty p {
    margin: 0;
    color: #adb5bd;
    font-size: 11px;
    line-height: 1.5;
}


/* =========================================================
   DROPDOWN FOOTER
========================================================= */

.sipur-dropdown-footer {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 11px;
    background: #ffffff;
    color: #0d6efd;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
}

.sipur-dropdown-footer:hover {
    background: #f8f9fa;
    color: #0a58ca;
}

.sipur-dropdown-footer i {
    font-size: 11px;
}


/* =========================================================
   NOTIFICATION
========================================================= */

.notification-dropdown {
    width: 410px;
}

.notification-list {
    max-height: 460px;
    overflow-y: auto;
}


/* =========================================================
   NOTIFICATION ITEM
========================================================= */

.notification-item {
    padding: 13px 15px;
    background: #ffffff;
    transition: .2s ease;
}

.notification-item:hover {
    background: #f8f9fa;
}

.notification-unread {
    background: #f1f7ff;
}

.notification-unread:hover {
    background: #eaf3ff;
}

.notification-item-content {
    display: flex;
    align-items: flex-start;
}


/* =========================================================
   NOTIFICATION ICON
========================================================= */

.notification-item-icon {
    width: 38px;
    height: 38px;
    min-width: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 11px;
    border-radius: 10px;
    font-size: 14px;
}

.notification-primary {
    background: #eaf2ff;
    color: #0d6efd;
}

.notification-success {
    background: #eaf8ef;
    color: #198754;
}

.notification-neutral {
    background: #f1f3f5;
    color: #6c757d;
}

.notification-secondary {
    background: #eef2f7;
    color: #6c757d;
}

.notification-info {
    background: #e7f8fb;
    color: #0dcaf0;
}

.notification-warning {
    background: #fff5df;
    color: #f59f00;
}

.notification-default {
    background: #f1f3f5;
    color: #6c757d;
}


/* =========================================================
   NOTIFICATION BODY
========================================================= */

.notification-item-body {
    flex: 1;
    min-width: 0;
}

.notification-title-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.notification-title {
    color: #212529;
    font-size: 12px;
    font-weight: 700;
    line-height: 1.4;
}

.notification-new {
    flex-shrink: 0;
    padding: 2px 6px;
    border-radius: 20px;
    background: #0d6efd;
    color: #ffffff;
    font-size: 8px;
    font-weight: 700;
}

.notification-message {
    margin-top: 4px;
    color: #6c757d;
    font-size: 11px;
    line-height: 1.45;
}

.notification-time {
    margin-top: 5px;
    color: #adb5bd;
    font-size: 9px;
}


/* =========================================================
   NOTIFICATION ACTION
========================================================= */

.notification-actions {
    display: flex;
    align-items: center;
    gap: 5px;
    margin-top: 8px;
}

.notification-actions .btn {
    padding: 4px 7px;
    border-radius: 5px;
    font-size: 10px;
}


/* =========================================================
   BUTTON SECONDARY
========================================================= */

.notification-actions .btn-secondary {
    background: #6c757d;
    border-color: #6c757d;
    color: #ffffff;
}

.notification-actions .btn-secondary:hover {
    background: #5c636a;
    border-color: #565e64;
    color: #ffffff;
}


/* =========================================================
   MARK ALL
========================================================= */

.notification-mark-all {
    padding: 0 !important;
    text-decoration: none !important;
    font-size: 10px !important;
}


/* =========================================================
   EMPTY NOTIFICATION
========================================================= */

.notification-empty {
    padding: 35px 20px;
    text-align: center;
}

.notification-empty-icon {
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 10px;
    border-radius: 50%;
    background: #eaf8ef;
    color: #198754;
}

.notification-empty h6 {
    font-size: 13px;
    font-weight: 700;
}

.notification-empty p {
    margin: 0;
    color: #adb5bd;
    font-size: 10px;
}


/* =========================================================
   PROFILE
========================================================= */

.sipur-profile-link {
    height: 60px;
    display: flex !important;
    align-items: center;
    gap: 7px;
    padding: 0 8px 0 12px !important;
}

.sipur-profile-photo {
    width: 38px;
    height: 38px;
    object-fit: cover;
    border: 2px solid #ffffff;
    border-radius: 50%;
    box-shadow: 0 1px 4px rgba(0,0,0,.12);
}

.sipur-profile-name {
    max-width: 120px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    color: #495057;
    font-size: 13px;
    font-weight: 600;
}

.sipur-profile-arrow {
    margin-left: 2px;
    color: #adb5bd;
    font-size: 9px;
}


/* =========================================================
   PROFILE DROPDOWN
========================================================= */

.profile-dropdown {
    width: 285px;
}


/* =========================================================
   PROFILE HEADER
========================================================= */

.profile-header {
    display: flex;
    align-items: center;
    padding: 17px;
    background: #ffffff;
}

.profile-header-photo {
    width: 55px;
    height: 55px;
    object-fit: cover;
    border: 2px solid #ffffff;
    border-radius: 50%;
    box-shadow: 0 2px 8px rgba(0,0,0,.12);
}

.profile-header-info {
    min-width: 0;
    margin-left: 12px;
}

.profile-header-info h6 {
    max-width: 180px;
    margin: 0;
    overflow: hidden;
    color: #212529;
    font-size: 13px;
    font-weight: 700;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.profile-header-info > span {
    display: block;
    max-width: 180px;
    margin-top: 2px;
    overflow: hidden;
    color: #6c757d;
    font-size: 10px;
    text-overflow: ellipsis;
    white-space: nowrap;
}


/* =========================================================
   ROLE
========================================================= */

.profile-role {
    display: inline-block !important;
    margin-top: 5px;
    padding: 3px 7px;
    border-radius: 20px;
    font-size: 9px !important;
    font-weight: 600;
}

.role-super-admin {
    background: #212529;
    color: #ffffff !important;
}

.role-admin {
    background: #0d6efd;
    color: #ffffff !important;
}

.role-user {
    background: #198754;
    color: #ffffff !important;
}


/* =========================================================
   PROFILE MENU
========================================================= */

.profile-menu-item {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 15px;
    border: 0;
    background: #ffffff;
    color: #212529;
    text-decoration: none;
    text-align: left;
    transition: .2s ease;
}

.profile-menu-item:hover {
    background: #f5f8fc;
}

.profile-menu-icon {
    width: 30px;
    height: 30px;
    min-width: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 7px;
    background: #f8f9fa;
}

.profile-menu-item strong {
    display: block;
    font-size: 11px;
    font-weight: 600;
}

.profile-menu-item small {
    display: block;
    margin-top: 1px;
    color: #adb5bd;
    font-size: 9px;
}


/* =========================================================
   DETAIL MODAL
========================================================= */

.notification-detail-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 11px 0;
    border-bottom: 1px solid #e9ecef;
}

.notification-detail-row:last-child {
    border-bottom: none;
}

.notification-detail-row span {
    color: #6c757d;
    font-size: 12px;
}

.notification-detail-row strong {
    color: #212529;
    font-size: 12px;
    text-align: right;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 768px) {

    .sipur-navbar-right {
        gap: 0;
    }

    .sipur-nav-link {
        padding: 0 8px !important;
    }

    .message-dropdown {
        width: 340px;
        max-width: calc(100vw - 20px);
    }

    .notification-dropdown {
        width: 360px;
        max-width: calc(100vw - 20px);
    }

    .profile-dropdown {
        width: 275px;
        max-width: calc(100vw - 20px);
    }

}


@media (max-width: 480px) {

    .notification-dropdown {
        width: 330px;
    }

    .message-dropdown {
        width: 310px;
    }

}

</style>