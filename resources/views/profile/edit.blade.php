@extends('layouts.app')

@section('title', 'Pengaturan Akun - SIPUR')

@section('content')

<style>

    .profile-setting-wrapper {
        padding: 30px;
    }

    .profile-setting-header {
        margin-bottom: 25px;
    }

    .profile-setting-header h4 {
        font-weight: 700;
        color: #212529;
        margin-bottom: 5px;
    }

    .profile-setting-header p {
        color: #6c757d;
        margin-bottom: 0;
    }

    .profile-setting-card {
        background: #ffffff;
        border-radius: 14px;
        border: 1px solid #e9ecef;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }

    .profile-setting-card-header {
        padding: 20px 25px;
        border-bottom: 1px solid #e9ecef;
        background: #ffffff;
    }

    .profile-setting-card-header h5 {
        margin: 0;
        font-weight: 700;
    }

    .profile-setting-card-header small {
        color: #6c757d;
    }

    .profile-setting-body {
        padding: 30px;
    }

    .profile-photo-section {
        display: flex;
        align-items: center;
        gap: 20px;
        padding: 20px;
        background: #f8f9fa;
        border-radius: 12px;
        margin-bottom: 30px;
    }

    .profile-photo-wrapper {
        position: relative;
        flex-shrink: 0;
    }

    .profile-photo {
        width: 95px;
        height: 95px;
        object-fit: cover;
        border-radius: 50%;
        border: 4px solid #ffffff;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
    }

    .profile-photo-info h6 {
        font-weight: 700;
        margin-bottom: 5px;
    }

    .profile-photo-info p {
        font-size: 13px;
        color: #6c757d;
        margin-bottom: 12px;
    }

    .form-label {
        font-weight: 600;
        font-size: 14px;
        color: #343a40;
    }

    .form-control,
    .form-select {
        min-height: 44px;
        border-radius: 8px;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: #0d6efd;
        box-shadow: 0 0 0 0.15rem rgba(13, 110, 253, 0.12);
    }

    .role-box {
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 11px 14px;
        min-height: 44px;
    }

    .role-badge {
        font-size: 12px;
        padding: 6px 10px;
        border-radius: 20px;
    }

    .section-title {
        font-size: 16px;
        font-weight: 700;
        margin-bottom: 18px;
        color: #212529;
    }

    .section-divider {
        border-top: 1px solid #e9ecef;
        margin: 30px 0;
    }

    .password-info {
        background: #eef6ff;
        border-radius: 8px;
        padding: 12px 15px;
        color: #0d6efd;
        font-size: 13px;
        margin-bottom: 20px;
    }

    .button-wrapper {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 30px;
    }

    .btn-save {
        min-width: 150px;
        border-radius: 8px;
        font-weight: 600;
    }

    .btn-cancel {
        min-width: 100px;
        border-radius: 8px;
        font-weight: 600;
    }

    @media (max-width: 768px) {

        .profile-setting-wrapper {
            padding: 20px 15px;
        }

        .profile-setting-body {
            padding: 20px;
        }

        .profile-photo-section {
            align-items: flex-start;
        }

        .button-wrapper {
            flex-direction: column;
        }

        .btn-save,
        .btn-cancel {
            width: 100%;
        }
    }

</style>


<div class="profile-setting-wrapper">

    {{-- =====================================================
         HEADER
    ====================================================== --}}

    <div class="profile-setting-header">

        <h4>
            <i class="fa fa-cog text-primary me-2"></i>
            Pengaturan Akun
        </h4>

        <p>
            Kelola informasi akun dan keamanan akun Anda.
        </p>

    </div>


    {{-- =====================================================
         SUCCESS
    ====================================================== --}}

    @if(session('success'))

        <div class="alert alert-success alert-dismissible fade show">

            <i class="fa fa-check-circle me-2"></i>

            {{ session('success') }}

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
            ></button>

        </div>

    @endif


    {{-- =====================================================
         ERROR
    ====================================================== --}}

    @if($errors->any())

        <div class="alert alert-danger">

            <strong>
                <i class="fa fa-exclamation-circle me-1"></i>
                Terjadi kesalahan:
            </strong>

            <ul class="mb-0 mt-2">

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif


    {{-- =====================================================
         CARD
    ====================================================== --}}

    <div class="profile-setting-card">


        {{-- HEADER CARD --}}

        <div class="profile-setting-card-header">

            <h5>
                Informasi Akun
            </h5>

            <small>
                Data berikut terhubung langsung dengan akun
                yang sedang login.
            </small>

        </div>


        {{-- BODY --}}

        <div class="profile-setting-body">

            <form
                action="{{ route('profile.update') }}"
                method="POST"
                enctype="multipart/form-data"
            >

                @csrf
                @method('PUT')


                {{-- =================================================
                     FOTO PROFILE
                ================================================== --}}

                <div class="profile-photo-section">

                    <div class="profile-photo-wrapper">

                        <img
                            id="profilePreview"
                            src="{{ $user->profile_photo
                                ? asset('storage/' . $user->profile_photo)
                                : asset('assets/dashmin-1.0.0/img/user.jpg') }}"
                            alt="{{ $user->name }}"
                            class="profile-photo"
                        >

                    </div>


                    <div class="profile-photo-info">

                        <h6>
                            Foto Profil
                        </h6>

                        <p>
                            Gunakan JPG, JPEG, PNG atau WEBP.
                            Maksimal 2 MB.
                        </p>

                        <label
                            for="profile_photo"
                            class="btn btn-sm btn-primary"
                        >

                            <i class="fa fa-camera me-1"></i>

                            Pilih Foto

                        </label>

                        <input
                            type="file"
                            name="profile_photo"
                            id="profile_photo"
                            class="d-none"
                            accept=".jpg,.jpeg,.png,.webp"
                        >

                    </div>

                </div>



                {{-- =================================================
                     DATA PRIBADI
                ================================================== --}}

                <div class="section-title">

                    <i class="fa fa-user text-primary me-2"></i>

                    Data Pribadi

                </div>


                <div class="row g-3">


                    {{-- NAMA --}}

                    <div class="col-md-6">

                        <label
                            for="name"
                            class="form-label"
                        >
                            Nama Lengkap
                        </label>

                        <input
                            type="text"
                            name="name"
                            id="name"
                            class="form-control @error('name') is-invalid @enderror"
                            value="{{ old('name', $user->name) }}"
                            required
                        >

                        @error('name')

                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>

                        @enderror

                    </div>



                    {{-- NIP --}}

                    <div class="col-md-6">

                        <label
                            for="nip"
                            class="form-label"
                        >
                            NIP
                        </label>

                        <input
                            type="text"
                            name="nip"
                            id="nip"
                            class="form-control @error('nip') is-invalid @enderror"
                            value="{{ old('nip', $user->nip) }}"
                        >

                        @error('nip')

                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>

                        @enderror

                    </div>



                    {{-- BAGIAN --}}

                    <div class="col-md-6">

                        <label
                            for="bagian"
                            class="form-label"
                        >
                            Bagian
                        </label>

                        <input
                            type="text"
                            name="bagian"
                            id="bagian"
                            class="form-control @error('bagian') is-invalid @enderror"
                            value="{{ old('bagian', $user->bagian) }}"
                        >

                        @error('bagian')

                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>

                        @enderror

                    </div>



                    {{-- ROLE --}}

                    <div class="col-md-6">

                        <label class="form-label">
                            Role Akun
                        </label>

                        <div class="role-box">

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

                        <small class="text-muted">
                            Role hanya dapat diubah oleh sistem/admin.
                        </small>

                    </div>



                    {{-- EMAIL --}}

                    <div class="col-md-12">

                        <label
                            for="email"
                            class="form-label"
                        >
                            Email
                        </label>

                        <input
                            type="email"
                            name="email"
                            id="email"
                            class="form-control @error('email') is-invalid @enderror"
                            value="{{ old('email', $user->email) }}"
                            required
                        >

                        @error('email')

                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>

                        @enderror

                    </div>

                </div>



                <div class="section-divider"></div>



                {{-- =================================================
                     PASSWORD
                ================================================== --}}

                <div class="section-title">

                    <i class="fa fa-lock text-primary me-2"></i>

                    Keamanan Akun

                </div>


                <div class="password-info">

                    <i class="fa fa-info-circle me-1"></i>

                    Kosongkan password jika tidak ingin mengubah
                    password akun.

                </div>


                <div class="row g-3">


                    {{-- PASSWORD --}}

                    <div class="col-md-6">

                        <label
                            for="password"
                            class="form-label"
                        >
                            Password Baru
                        </label>

                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="Masukkan password baru"
                        >

                        @error('password')

                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>

                        @enderror

                    </div>



                    {{-- CONFIRM PASSWORD --}}

                    <div class="col-md-6">

                        <label
                            for="password_confirmation"
                            class="form-label"
                        >
                            Konfirmasi Password
                        </label>

                        <input
                            type="password"
                            name="password_confirmation"
                            id="password_confirmation"
                            class="form-control"
                            placeholder="Ulangi password baru"
                        >

                    </div>

                </div>



                {{-- =================================================
                     BUTTON
                ================================================== --}}

                <div class="button-wrapper">

                    <a
                        href="{{ route(auth()->user()->dashboardRouteName()) }}"
                        class="btn btn-light border btn-cancel"
                    >

                        <i class="fa fa-arrow-left me-1"></i>

                        Kembali

                    </a>


                    <button
                        type="submit"
                        class="btn btn-primary btn-save"
                    >

                        <i class="fa fa-save me-1"></i>

                        Simpan Perubahan

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


{{-- =====================================================
     PREVIEW FOTO
====================================================== --}}

<script>

document
    .getElementById('profile_photo')
    .addEventListener('change', function(event) {

        const file = event.target.files[0];

        if (!file) {
            return;
        }

        const reader = new FileReader();

        reader.onload = function(e) {

            document
                .getElementById('profilePreview')
                .src = e.target.result;

        };

        reader.readAsDataURL(file);

    });

</script>

@endsection