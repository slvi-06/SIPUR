@extends('layouts.guest')

@section('title', 'Reset Password - SIPUR')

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

    .auth-bg .btn-primary:disabled {
        opacity: 0.55;
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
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


    /* ---------- TOMBOL MATA ---------- */

    .form-floating > .form-control.has-toggle {
        padding-right: 2.9rem;
    }

    .password-toggle {
        position: absolute;
        top: 50%;
        right: 10px;
        transform: translateY(-50%);
        z-index: 5;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        padding: 0;
        background: transparent;
        border: 0;
        border-radius: 8px;
        color: #6b7280;
        cursor: pointer;
        transition: color 0.2s ease, background-color 0.2s ease;
    }

    .password-toggle:hover,
    .password-toggle:focus-visible {
        color: #2F6FB0;
        background: rgba(47, 111, 176, 0.10);
        outline: none;
    }


    /* ---------- SYARAT PASSWORD ---------- */

    #syaratPassword {
        list-style: none;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 6px 12px;
        padding: 10px 14px;
        margin: 0 0 1rem 0;
        background: #ffffff;
        border: 1px solid #dee2e6;
        border-radius: 0.375rem;
        font-size: 0.8rem;
    }

    #syaratPassword li {
        display: flex;
        align-items: center;
        gap: 6px;
        color: #c0392b;
        transition: color 0.2s ease;
    }

    #syaratPassword li::before {
        content: "✗";
        flex: 0 0 16px;
        text-align: center;
        font-weight: 700;
    }

    #syaratPassword li.ok {
        color: #27ae60;
    }

    #syaratPassword li.ok::before {
        content: "✓";
    }

    @media (max-width: 400px) {
        #syaratPassword { grid-template-columns: 1fr; }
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

        .password-toggle,
        .auth-bg .btn-primary,
        .auth-bg a {
            transition: none !important;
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

                        <h3 class="text-primary text-center mb-4">
                            Buat Password Baru
                        </h3>


                        @if ($errors->any())

                            <div class="alert alert-danger">

                                <ul class="mb-0">

                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach

                                </ul>

                            </div>

                        @endif


                        <form method="POST" action="{{ route('password.update') }}">

                            @csrf

                            <input type="hidden" name="token" value="{{ $token }}">


                            {{-- EMAIL --}}

                            <div class="form-floating mb-3">

                                <input
                                    type="email"
                                    name="email"
                                    value="{{ old('email', $email) }}"
                                    class="form-control"
                                    id="floatingEmail"
                                    placeholder="name@example.com"
                                    required
                                    readonly
                                >

                                <label for="floatingEmail">
                                    Email
                                </label>

                            </div>


                            {{-- PASSWORD BARU --}}

                            <div class="form-floating mb-2 position-relative">

                                <input
                                    type="password"
                                    name="password"
                                    class="form-control has-toggle"
                                    id="floatingPassword"
                                    placeholder="Password Baru"
                                    autocomplete="new-password"
                                    required
                                    autofocus
                                >

                                <label for="floatingPassword">
                                    Password Baru
                                </label>

                                <button
                                    type="button"
                                    class="password-toggle"
                                    data-target="floatingPassword"
                                    aria-label="Tampilkan password"
                                    title="Tampilkan / sembunyikan password"
                                >

                                    <svg class="icon-eye" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>

                                    <svg class="icon-eye-off d-none" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                                        <line x1="1" y1="1" x2="23" y2="23"/>
                                    </svg>

                                </button>

                            </div>


                            {{-- SYARAT PASSWORD --}}

                            <ul id="syaratPassword">

                                <li id="syaratPanjang">Minimal 8 karakter</li>
                                <li id="syaratBesar">Ada huruf besar (A-Z)</li>
                                <li id="syaratKecil">Ada huruf kecil (a-z)</li>
                                <li id="syaratSimbol">Ada simbol (!@#$%)</li>

                            </ul>


                            {{-- KONFIRMASI PASSWORD --}}

                            <div class="form-floating mb-4 position-relative">

                                <input
                                    type="password"
                                    name="password_confirmation"
                                    class="form-control has-toggle"
                                    id="floatingPasswordConfirm"
                                    placeholder="Konfirmasi Password"
                                    autocomplete="new-password"
                                    required
                                >

                                <label for="floatingPasswordConfirm">
                                    Konfirmasi Password
                                </label>

                                <button
                                    type="button"
                                    class="password-toggle"
                                    data-target="floatingPasswordConfirm"
                                    aria-label="Tampilkan password"
                                    title="Tampilkan / sembunyikan password"
                                >

                                    <svg class="icon-eye" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>

                                    <svg class="icon-eye-off d-none" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                                        <line x1="1" y1="1" x2="23" y2="23"/>
                                    </svg>

                                </button>

                            </div>


                            <button
                                type="submit"
                                id="tombolSimpan"
                                class="btn btn-primary py-3 w-100 mb-3"
                                disabled
                            >
                                Simpan Password Baru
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


<script>

    // IKON MATA

    (function () {

        document.querySelectorAll('.password-toggle').forEach(function (btn) {

            btn.addEventListener('click', function () {

                const input = document.getElementById(btn.dataset.target);

                if (!input) {
                    return;
                }

                const tampil = input.type === 'password';

                input.type = tampil ? 'text' : 'password';

                btn.querySelector('.icon-eye').classList.toggle('d-none', tampil);
                btn.querySelector('.icon-eye-off').classList.toggle('d-none', !tampil);

                btn.setAttribute(
                    'aria-label',
                    tampil ? 'Sembunyikan password' : 'Tampilkan password'
                );

            });

        });

    })();


    // VALIDASI SYARAT PASSWORD

    (function () {

        const inputPassword = document.getElementById('floatingPassword');
        const tombolSimpan  = document.getElementById('tombolSimpan');

        const aturan = {
            syaratPanjang: pw => pw.length >= 8,
            syaratBesar:   pw => /[A-Z]/.test(pw),
            syaratKecil:   pw => /[a-z]/.test(pw),
            syaratSimbol:  pw => /[^A-Za-z0-9\s]/.test(pw)
        };

        function cekPassword() {

            let semuaOk = true;

            for (const id in aturan) {

                const ok = aturan[id](inputPassword.value);

                document.getElementById(id).classList.toggle('ok', ok);

                if (!ok) {
                    semuaOk = false;
                }

            }

            tombolSimpan.disabled = !semuaOk;

        }

        inputPassword.addEventListener('input', cekPassword);

        cekPassword();

    })();

</script>

@endsection