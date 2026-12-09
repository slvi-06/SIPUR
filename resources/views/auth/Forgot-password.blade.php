@extends('layouts.guest')

@section('title', 'Lupa Password - SIPUR')

@push('styles')

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>

    /* ---------- BACKGROUND ---------- */

    .auth-bg {
        position: relative;
        min-height: 100vh;
        display: flex;
        align-items: center;
        overflow: hidden;
        background: #dce9f5;
    }

    .auth-bg-image {
        position: absolute;
        inset: -25px;
        background-image: url("{{ asset('assets/images/bg-login.jpg') }}");
        background-size: cover;
        background-position: center;
        z-index: 0;
        animation: bgZoom 12s ease-out forwards;
    }

    .auth-bg-tint {
        position: absolute;
        inset: 0;
        background-color: rgba(126, 177, 216, 0.38);
        mix-blend-mode: soft-light;
        z-index: 1;
        animation: fadeIn 1.2s ease-out forwards;
    }

    .auth-bg-dark {
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, rgba(17, 65, 104, 0.42) 0%, rgba(47, 111, 176, 0.28) 45%, rgba(255, 255, 255, 0.12) 100%);
        z-index: 2;
        animation: fadeIn 1.4s ease-out forwards;
    }

    .auth-bg::after {
        content: "";
        position: absolute;
        inset: 0;
        background: radial-gradient(circle at 25% 45%, rgba(255, 255, 255, 0.18), transparent 42%);
        z-index: 2;
        pointer-events: none;
    }

    .auth-bg .auth-inner {
        position: relative;
        z-index: 3;
        width: 100%;
    }


    /* ---------- BRAND ---------- */

    .auth-brand-text {
        font-family: 'Poppins', sans-serif;
    }

    .auth-brand-logo {
        width: 165px;
        height: 165px;
        object-fit: contain;
        margin-bottom: 1.5rem;
        filter: drop-shadow(0 8px 15px rgba(0, 0, 0, 0.18));
    }

    .auth-brand-text .app-name {
        font-size: 2.75rem;
        font-weight: 700;
        color: #ffffff;
        letter-spacing: 1px;
        margin-bottom: 0.5rem;
        text-shadow: 0 3px 12px rgba(0, 0, 0, 0.20);
    }

    .auth-brand-text .app-desc {
        font-size: 1.05rem;
        color: rgba(255, 255, 255, 0.90);
        max-width: 420px;
        margin: 0 auto 1.25rem;
        line-height: 1.5;
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.18);
    }

    .auth-brand-text .app-instansi {
        font-size: 1.15rem;
        font-weight: 600;
        color: #ffffff;
        letter-spacing: 0.5px;
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.20);
    }


    /* ---------- CARD ---------- */

    .auth-card {
        opacity: 0;
        transform: translateX(45px) translateY(10px);
        animation: cardEnter 0.9s cubic-bezier(.22, 1, .36, 1) 0.3s forwards;
    }

    .auth-bg .text-primary {
        color: #2F6FB0 !important;
    }

    .auth-bg .btn-primary {
        background-color: #2F6FB0;
        border-color: #2F6FB0;
        color: #ffffff;
        transition: transform 0.25s ease, box-shadow 0.25s ease, background-color 0.25s ease;
    }

    .auth-bg .btn-primary:hover {
        background-color: #1F5A93;
        border-color: #1F5A93;
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(47, 111, 176, 0.32);
    }

    .auth-bg .form-control:focus {
        border-color: #2F6FB0;
        box-shadow: 0 0 0 0.25rem rgba(47, 111, 176, 0.18);
    }

    .auth-bg a {
        color: #2F6FB0;
        transition: color 0.2s ease, opacity 0.2s ease;
    }

    .auth-bg a:hover {
        color: #1F5A93;
        opacity: 0.85;
    }


    /* ---------- ANIMATION ---------- */

    @keyframes bgZoom {
        from { transform: scale(1.06); }
        to   { transform: scale(1); }
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to   { opacity: 1; }
    }

    @keyframes cardEnter {
        from { opacity: 0; transform: translateX(45px) translateY(10px); }
        to   { opacity: 1; transform: translateX(0) translateY(0); }
    }

    @keyframes cardEnterMobile {
        from { opacity: 0; transform: translateY(35px); }
        to   { opacity: 1; transform: translateY(0); }
    }


    /* ---------- RESPONSIVE ---------- */

    @media (max-width: 991px) {

        .auth-bg { padding: 30px 0; }

        .auth-brand-logo { width: 145px; height: 145px; }

        .auth-card { transform: translateY(35px); animation-name: cardEnterMobile; }

    }

    @media (max-width: 576px) {

        .auth-brand-logo { width: 125px; height: 125px; margin-bottom: 1rem; }

        .auth-brand-text .app-name { font-size: 2.25rem; }

        .auth-brand-text .app-desc { font-size: 0.95rem; }

        .auth-brand-text .app-instansi { font-size: 1rem; }

        .auth-card { margin-left: 15px !important; margin-right: 15px !important; }

    }

    @media (prefers-reduced-motion: reduce) {

        .auth-bg-image,
        .auth-bg-tint,
        .auth-bg-dark,
        .auth-card {
            animation: none !important;
            opacity: 1 !important;
            transform: none !important;
        }

    }

</style>

@endpush


@section('content')

<div class="auth-bg">

    <div class="auth-bg-image"></div>
    <div class="auth-bg-tint"></div>
    <div class="auth-bg-dark"></div>

    <div class="auth-inner">

        <div class="container-fluid">

            <div class="row align-items-center justify-content-center g-4">


                {{-- KIRI --}}

                <div class="col-12 col-lg-6 text-center text-white px-4">

                    <img
                        src="{{ asset('assets/images/logo_setda.png') }}"
                        alt="Logo Setda"
                        class="auth-brand-logo"
                    >

                    <div class="auth-brand-text">

                        <h2 class="app-name">SIPUR</h2>

                        <p class="app-desc">
                            Sistem Informasi Penatausahaan dan Realisasi Anggaran
                        </p>

                        <h5 class="app-instansi">
                            SEKRETARIAT DAERAH KABUPATEN TEGAL
                        </h5>

                    </div>

                </div>


                {{-- KANAN --}}

                <div class="col-12 col-sm-8 col-md-6 col-lg-5 col-xl-4">

                    <div class="bg-light rounded p-4 p-sm-5 my-4 mx-3 shadow auth-card">

                        <h3 class="text-primary text-center mb-2">
                            Lupa Password
                        </h3>

                        <p class="text-center text-muted mb-4" style="font-size: 0.9rem;">
                            Masukkan email yang terdaftar. Kami akan mengirim tautan untuk membuat password baru.
                        </p>


                        @if (session('reset_status'))

                            <div class="alert alert-success">
                                {{ session('reset_status') }}
                            </div>

                        @endif


                        @if ($errors->any())

                            <div class="alert alert-danger">
                                {{ $errors->first() }}
                            </div>

                        @endif


                        <form method="POST" action="{{ route('password.email') }}">

                            @csrf

                            <div class="form-floating mb-4">

                                <input
                                    type="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    class="form-control"
                                    id="floatingEmail"
                                    placeholder="name@example.com"
                                    required
                                    autofocus
                                >

                                <label for="floatingEmail">
                                    Email
                                </label>

                            </div>

                            <button type="submit" class="btn btn-primary py-3 w-100 mb-3">
                                Kirim Tautan Reset
                            </button>

                            <p class="text-center mb-0">
                                <a href="{{ route('login') }}">
                                    &larr; Kembali ke Login
                                </a>
                            </p>

                        </form>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

@endsection
