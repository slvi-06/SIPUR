@extends('layouts.app')

@section('title', 'My Profile - SIPUR')

@section('content')

<style>

    .profile-wrapper {
        padding: 30px;
    }

    .profile-card {
        background: #ffffff;
        border-radius: 15px;
        border: 1px solid #e9ecef;
        box-shadow: 0 4px 20px rgba(0,0,0,.05);
        overflow: hidden;
    }

    .profile-cover {
        height: 130px;
        background: linear-gradient(
            135deg,
            #0d6efd,
            #4dabf7
        );
    }

    .profile-body {
        padding: 0 30px 30px;
    }

    .profile-avatar {
        width: 110px;
        height: 110px;
        object-fit: cover;
        border-radius: 50%;
        border: 5px solid #ffffff;
        margin-top: -55px;
        box-shadow: 0 5px 18px rgba(0,0,0,.15);
    }

    .profile-name {
        font-size: 23px;
        font-weight: 700;
        margin-top: 12px;
    }

    .profile-email {
        color: #6c757d;
    }

    .profile-info {
        margin-top: 25px;
    }

    .profile-info-row {
        display: flex;
        justify-content: space-between;
        gap: 20px;
        padding: 14px 0;
        border-bottom: 1px solid #e9ecef;
    }

    .profile-info-label {
        color: #6c757d;
        font-size: 14px;
    }

    .profile-info-value {
        font-weight: 600;
        text-align: right;
    }

    .role-badge {
        padding: 7px 12px;
        border-radius: 20px;
        font-size: 12px;
    }

    @media(max-width:576px) {

        .profile-wrapper {
            padding: 20px 15px;
        }

        .profile-body {
            padding: 0 20px 25px;
        }

        .profile-info-row {
            flex-direction: column;
            gap: 5px;
        }

        .profile-info-value {
            text-align: left;
        }

    }

</style>


<div class="profile-wrapper">

    @if(session('success'))

        <div class="alert alert-success">
            <i class="fa fa-check-circle me-2"></i>
            {{ session('success') }}
        </div>

    @endif


    <div class="profile-card">

        <div class="profile-cover"></div>


        <div class="profile-body">

            <img
                src="{{ $user->profile_photo
                    ? asset('storage/' . $user->profile_photo)
                    : asset('assets/dashmin-1.0.0/img/user.jpg') }}"
                alt="{{ $user->name }}"
                class="profile-avatar"
            >


            <div class="profile-name">
                {{ $user->name }}
            </div>


            <div class="profile-email">
                {{ $user->email }}
            </div>


            <div class="mt-2">

                @if($user->role === 'super_admin')

                    <span class="badge bg-dark role-badge">
                        <i class="fa fa-shield-alt me-1"></i>
                        Super Admin
                    </span>

                @elseif($user->role === 'admin')

                    <span class="badge bg-primary role-badge">
                        <i class="fa fa-user-shield me-1"></i>
                        Admin
                    </span>

                @else

                    <span class="badge bg-success role-badge">
                        <i class="fa fa-user me-1"></i>
                        User
                    </span>

                @endif

            </div>


            <div class="profile-info">

                <div class="profile-info-row">

                    <div class="profile-info-label">
                        <i class="fa fa-user me-2"></i>
                        Nama Lengkap
                    </div>

                    <div class="profile-info-value">
                        {{ $user->name }}
                    </div>

                </div>


                <div class="profile-info-row">

                    <div class="profile-info-label">
                        <i class="fa fa-id-card me-2"></i>
                        NIP
                    </div>

                    <div class="profile-info-value">
                        {{ $user->nip ?? '-' }}
                    </div>

                </div>


                <div class="profile-info-row">

                    <div class="profile-info-label">
                        <i class="fa fa-building me-2"></i>
                        Bagian
                    </div>

                    <div class="profile-info-value">
                        {{ $user->bagian ?? '-' }}
                    </div>

                </div>


                <div class="profile-info-row">

                    <div class="profile-info-label">
                        <i class="fa fa-envelope me-2"></i>
                        Email
                    </div>

                    <div class="profile-info-value">
                        {{ $user->email }}
                    </div>

                </div>


                <div class="profile-info-row">

                    <div class="profile-info-label">
                        <i class="fa fa-shield-alt me-2"></i>
                        Role
                    </div>

                    <div class="profile-info-value">
                        {{ ucfirst(str_replace('_', ' ', $user->role)) }}
                    </div>

                </div>


                <div class="profile-info-row">

                    <div class="profile-info-label">
                        <i class="fa fa-calendar me-2"></i>
                        Bergabung
                    </div>

                    <div class="profile-info-value">
                        {{ $user->created_at?->format('d F Y') ?? '-' }}
                    </div>

                </div>

            </div>


            <div class="mt-4">

                <a
                    href="{{ route('profile.edit') }}"
                    class="btn btn-primary"
                >

                    <i class="fa fa-cog me-1"></i>

                    Pengaturan Akun

                </a>

            </div>

        </div>

    </div>

</div>

@endsection