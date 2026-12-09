@extends('layouts.guest')

@section('title', 'Sign In - SIPUR')

@push('styles')

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>

    /* =========================================================
       BACKGROUND LOGIN
       ========================================================= */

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

        background:
            linear-gradient(
                135deg,
                rgba(17, 65, 104, 0.42) 0%,
                rgba(47, 111, 176, 0.28) 45%,
                rgba(255, 255, 255, 0.12) 100%
            );

        z-index: 2;

        animation: overlayFade 1.4s ease-out forwards;
    }

    .auth-bg::after {
        content: "";

        position: absolute;
        inset: 0;

        background:
            radial-gradient(
                circle at 25% 45%,
                rgba(255, 255, 255, 0.18),
                transparent 42%
            );

        z-index: 2;

        pointer-events: none;
    }

    .auth-bg .auth-inner {
        position: relative;
        z-index: 3;
        width: 100%;
    }


    /* =========================================================
       BRAND / LOGO SETDA
       ========================================================= */

    .auth-brand-logo {
        width: 165px;
        height: 165px;

        object-fit: contain;

        margin-bottom: 1.5rem;

        opacity: 0;

        transform: translateY(25px) scale(0.92);

        animation:
            logoEnter 1s cubic-bezier(.22, 1, .36, 1) 0.25s forwards,
            logoFloat 4.5s ease-in-out 1.35s infinite;

        filter: drop-shadow(0 8px 15px rgba(0, 0, 0, 0.18));
    }

    .auth-brand-text {
        font-family: 'Poppins', sans-serif;
    }

    .auth-brand-text .app-name {
        font-size: 2.75rem;
        font-weight: 700;
        color: #ffffff;
        letter-spacing: 1px;
        margin-bottom: 0.5rem;

        opacity: 0;
        transform: translateY(20px);
        animation: textEnter 0.8s ease-out 0.7s forwards;

        text-shadow: 0 3px 12px rgba(0, 0, 0, 0.20);
    }

    .auth-brand-text .app-desc {
        font-size: 1.05rem;
        font-weight: 400;
        color: rgba(255, 255, 255, 0.90);
        max-width: 420px;
        margin: 0 auto 1.25rem;
        line-height: 1.5;

        opacity: 0;
        transform: translateY(18px);
        animation: textEnter 0.8s ease-out 0.9s forwards;

        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.18);
    }

    .auth-brand-text .app-instansi {
        font-size: 1.15rem;
        font-weight: 600;
        color: #ffffff;
        letter-spacing: 0.5px;

        opacity: 0;
        transform: translateY(18px);
        animation: textEnter 0.8s ease-out 1.1s forwards;

        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.20);
    }


    /* =========================================================
       CARD LOGIN
       ========================================================= */

    .auth-login-card {
        opacity: 0;

        transform: translateX(45px) translateY(10px);

        animation: cardEnter 0.9s cubic-bezier(.22, 1, .36, 1) 0.55s forwards;

        transition:
            transform 0.35s ease,
            box-shadow 0.35s ease;
    }

    .auth-login-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.22) !important;
    }


    /* =========================================================
       WARNA UTAMA
       ========================================================= */

    .auth-bg .text-primary {
        color: #2F6FB0 !important;
    }

    .auth-bg .btn-primary {
        background-color: #2F6FB0;
        border-color: #2F6FB0;
        color: #ffffff;

        transition:
            transform 0.25s ease,
            box-shadow 0.25s ease,
            background-color 0.25s ease;
    }

    .auth-bg .btn-primary:hover {
        background-color: #1F5A93;
        border-color: #1F5A93;
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(47, 111, 176, 0.32);
    }

    .auth-bg .btn-primary:active {
        transform: translateY(0);
    }


    /* =========================================================
       INPUT
       ========================================================= */

    .auth-bg .form-control {
        transition:
            border-color 0.25s ease,
            box-shadow 0.25s ease,
            transform 0.25s ease;
    }

    .auth-bg .form-control:focus {
        border-color: #2F6FB0;
        box-shadow: 0 0 0 0.25rem rgba(47, 111, 176, 0.18);
        transform: translateY(-1px);
    }

    .auth-bg .form-check-input:checked {
        background-color: #2F6FB0;
        border-color: #2F6FB0;
    }


    /* =========================================================
       TOMBOL MATA (LIHAT / SEMBUNYIKAN PASSWORD)
       ========================================================= */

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

        transition:
            color 0.2s ease,
            background-color 0.2s ease;
    }

    .password-toggle:hover,
    .password-toggle:focus-visible {
        color: #2F6FB0;
        background: rgba(47, 111, 176, 0.10);
        outline: none;
    }


    /* =========================================================
       CAPTCHA 3 KARAKTER
       ========================================================= */

    .captcha-label {
        display: block;
        font-size: 0.75rem;
        font-weight: 600;
        letter-spacing: 1px;
        text-transform: uppercase;
        color: #6b7280;
        margin-bottom: 0.5rem;
    }

    .captcha-row {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 0.75rem;
    }

    .captcha-box {
        flex: 1;

        display: flex;
        justify-content: center;

        background: #f8fafc;
        border: 1px solid #dbe3ee;
        border-radius: 10px;

        padding: 6px;

        overflow: hidden;
    }

    .captcha-box img {
        max-width: 100%;
        height: auto;
        display: block;
    }

    .captcha-refresh {
        width: 48px;
        height: 48px;

        flex-shrink: 0;

        display: flex;
        align-items: center;
        justify-content: center;

        background: #eef4fb;
        border: 1px solid #c9d9ec;
        border-radius: 10px;

        color: #2F6FB0;

        cursor: pointer;

        transition: background-color 0.2s ease;
    }

    .captcha-refresh:hover {
        background: #dce9f5;
    }

    .captcha-refresh svg {
        transition: transform 0.5s ease;
    }

    .auth-bg .captcha-input {
        text-align: center;
        letter-spacing: 6px;
        text-transform: uppercase;
    }

    .auth-bg .captcha-input::placeholder {
        letter-spacing: normal;
        text-transform: none;
    }


    /* =========================================================
       LINK
       ========================================================= */

    .auth-bg a {
        color: #2F6FB0;

        transition:
            color 0.2s ease,
            opacity 0.2s ease;
    }

    .auth-bg a:hover {
        color: #1F5A93;
        opacity: 0.85;
    }

    .link-lupa {
        font-size: 0.9rem;
        text-decoration: none;
    }

    .link-lupa:hover {
        text-decoration: underline;
    }


    /* =========================================================
       POPUP BERHASIL REGISTER
       ========================================================= */

    .success-popup-overlay {
        position: fixed;
        inset: 0;

        background: rgba(0, 0, 0, 0.60);

        display: flex;
        align-items: center;
        justify-content: center;

        z-index: 99999;

        padding: 20px;

        animation: fadeIn 0.3s ease-out;
    }

    .success-popup {
        width: 100%;
        max-width: 360px;

        background: #fffafa;

        border-radius: 18px;

        padding: 28px 25px 20px;

        text-align: center;

        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.30);

        animation: popupShow 0.4s cubic-bezier(.22, 1, .36, 1);
    }

    .success-popup h3 {
        margin: 0 0 18px;

        font-family: Georgia, 'Times New Roman', serif;
        font-size: 20px;
        font-weight: 700;

        color: #222;
    }

    .success-popup-icon {
        font-size: 45px;
        margin-bottom: 15px;
        animation: floating 2s ease-in-out infinite;
    }

    .success-popup p {
        margin: 8px 0;

        font-family: Georgia, 'Times New Roman', serif;
        font-size: 14px;
        line-height: 1.8;

        color: #222;
    }

    .success-popup-button {
        margin-top: 15px;

        padding: 7px 20px;

        border: none;
        border-radius: 8px;

        background: #2F6FB0;
        color: #ffffff;

        font-size: 13px;
        font-weight: 700;

        cursor: pointer;

        min-width: 48px;

        transition:
            transform 0.2s ease,
            background-color 0.2s ease;
    }

    .success-popup-button:hover {
        background: #1F5A93;
        transform: translateY(-2px);
    }


    /* =========================================================
       ANIMATION
       ========================================================= */

    @keyframes bgZoom {
        from { transform: scale(1.06); }
        to   { transform: scale(1); }
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to   { opacity: 1; }
    }

    @keyframes overlayFade {
        from { opacity: 0; }
        to   { opacity: 1; }
    }

    @keyframes logoEnter {
        0% {
            opacity: 0;
            transform: translateY(25px) scale(0.92);
        }
        70% {
            opacity: 1;
            transform: translateY(-3px) scale(1.02);
        }
        100% {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    @keyframes logoFloat {
        0% {
            transform: translateY(0);
            filter: drop-shadow(0 8px 15px rgba(0, 0, 0, 0.18));
        }
        50% {
            transform: translateY(-7px);
            filter: drop-shadow(0 15px 22px rgba(0, 0, 0, 0.25));
        }
        100% {
            transform: translateY(0);
            filter: drop-shadow(0 8px 15px rgba(0, 0, 0, 0.18));
        }
    }

    @keyframes textEnter {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes cardEnter {
        from {
            opacity: 0;
            transform: translateX(45px) translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateX(0) translateY(0);
        }
    }

    @keyframes cardEnterMobile {
        from {
            opacity: 0;
            transform: translateY(35px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes popupShow {
        from {
            opacity: 0;
            transform: scale(0.85) translateY(15px);
        }
        to {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
    }

    @keyframes floating {
        0%, 100% { transform: translateY(0); }
        50%      { transform: translateY(-5px); }
    }


    /* =========================================================
       TABLET
       ========================================================= */

    @media (max-width: 991px) {

        .auth-bg {
            padding: 30px 0;
        }

        .auth-brand-logo {
            width: 145px;
            height: 145px;
        }

        .auth-login-card {
            transform: translateY(35px);
            animation-name: cardEnterMobile;
        }

    }


    /* =========================================================
       MOBILE
       ========================================================= */

    @media (max-width: 576px) {

        .auth-bg {
            min-height: 100vh;
            padding: 20px 0;
        }

        .auth-brand-logo {
            width: 125px;
            height: 125px;
            margin-bottom: 1rem;
        }

        .auth-brand-text .app-name {
            font-size: 2.25rem;
        }

        .auth-brand-text .app-desc {
            font-size: 0.95rem;
        }

        .auth-brand-text .app-instansi {
            font-size: 1rem;
        }

        .auth-login-card {
            margin-left: 15px !important;
            margin-right: 15px !important;
        }

    }


    /* =========================================================
       REDUCE MOTION
       ========================================================= */

    @media (prefers-reduced-motion: reduce) {

        .auth-bg-image,
        .auth-bg-tint,
        .auth-bg-dark,
        .auth-brand-logo,
        .auth-brand-text .app-name,
        .auth-brand-text .app-desc,
        .auth-brand-text .app-instansi,
        .auth-login-card,
        .success-popup-overlay,
        .success-popup,
        .success-popup-icon {
            animation: none !important;
            opacity: 1 !important;
            transform: none !important;
        }

        .auth-bg .btn-primary,
        .auth-bg .form-control,
        .auth-bg a,
        .success-popup-button,
        .captcha-refresh,
        .captcha-refresh svg,
        .password-toggle {
            transition: none !important;
        }

    }

</style>

@endpush


@section('content')

<div class="auth-bg">

    {{-- BACKGROUND --}}

    <div class="auth-bg-image"></div>
    <div class="auth-bg-tint"></div>
    <div class="auth-bg-dark"></div>


    <div class="auth-inner">

        <div class="container-fluid">

            <div class="row align-items-center justify-content-center g-4">


                {{-- =================================================
                     KIRI
                     LOGO + NAMA INSTANSI
                     ================================================= --}}

                <div class="col-12 col-lg-6 text-center text-white px-4">

                    {{-- LOGO SETDA --}}

                    <img
                        src="{{ asset('assets/images/logo_setda.png') }}"
                        alt="Logo Setda"
                        class="auth-brand-logo"
                    >

                    <div class="auth-brand-text">

                        {{-- NAMA APLIKASI --}}

                        <h2 class="app-name">
                            SIPUR
                        </h2>

                        {{-- DESKRIPSI --}}

                        <p class="app-desc">
                            Sistem Informasi Penatausahaan dan Realisasi Anggaran
                        </p>

                        {{-- NAMA INSTANSI --}}

                        <h5 class="app-instansi">
                            SEKRETARIAT DAERAH KABUPATEN TEGAL
                        </h5>

                    </div>

                </div>


                {{-- =================================================
                     KANAN
                     FORM LOGIN
                     ================================================= --}}

                <div class="col-12 col-sm-8 col-md-6 col-lg-5 col-xl-4">

                    <div
                        class="bg-light rounded p-4 p-sm-5 my-4 mx-3 shadow auth-login-card"
                    >

                        {{-- HEADER --}}

                        <div class="d-flex align-items-center justify-content-between mb-3">

                            <h3 class="text-primary mb-0">
                                Login
                            </h3>

                        </div>


                        {{-- PESAN SUKSES RESET PASSWORD --}}

                        @if (session('reset_success'))

                            <div class="alert alert-success">
                                {{ session('reset_success') }}
                            </div>

                        @endif


                        {{-- PESAN ERROR --}}

                        @if ($errors->any())

                            <div class="alert alert-danger">
                                {{ $errors->first() }}
                            </div>

                        @endif


                        {{-- =================================================
                             FORM LOGIN
                             ================================================= --}}

                        <form
                            method="POST"
                            action="{{ route('login.process') }}"
                        >

                            @csrf


                            {{-- NIP --}}

                            <div class="form-floating mb-3">

                                <input
                                    type="text"
                                    name="nip"
                                    value="{{ old('nip') }}"
                                    class="form-control"
                                    id="floatingNip"
                                    placeholder="Masukkan NIP"
                                    required
                                    autofocus
                                >

                                <label for="floatingNip">
                                    Masukkan NIP
                                </label>

                            </div>


                            {{-- PASSWORD + IKON MATA --}}

                            <div class="form-floating mb-4 position-relative">

                                <input
                                    type="password"
                                    name="password"
                                    class="form-control has-toggle"
                                    id="floatingPassword"
                                    placeholder="Password"
                                    autocomplete="current-password"
                                    required
                                >

                                <label for="floatingPassword">
                                    Password
                                </label>

                                <button
                                    type="button"
                                    class="password-toggle"
                                    data-target="floatingPassword"
                                    aria-label="Tampilkan password"
                                    title="Tampilkan / sembunyikan password"
                                >

                                    {{-- mata terbuka (password tersembunyi) --}}
                                    <svg class="icon-eye" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>

                                    {{-- mata dicoret (password terlihat) --}}
                                    <svg class="icon-eye-off d-none" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                                        <line x1="1" y1="1" x2="23" y2="23"/>
                                    </svg>

                                </button>

                            </div>


                            {{-- INGAT SAYA + LUPA PASSWORD --}}

                            <div class="d-flex align-items-center justify-content-between mb-4">

                                <div class="form-check">

                                    <input
                                        type="checkbox"
                                        name="remember"
                                        value="1"
                                        class="form-check-input"
                                        id="rememberMe"
                                    >

                                    <label class="form-check-label" for="rememberMe">
                                        Ingat saya
                                    </label>

                                </div>

                                <a href="{{ route('password.request') }}" class="link-lupa">
                                    Lupa password?
                                </a>

                            </div>


                            {{-- ================================================= --}}
                            {{-- KODE KEAMANAN (CAPTCHA 3 KARAKTER) --}}
                            {{-- ================================================= --}}

                            <div class="mb-4">

                                <label class="captcha-label">
                                    Kode Keamanan
                                </label>

                                <div class="captcha-row">

                                    <div class="captcha-box">

                                        <img
                                            id="captchaImg"
                                            src="{{ route('captcha.image') }}?t={{ time() }}"
                                            alt="Kode keamanan"
                                            width="200"
                                            height="60"
                                        >

                                    </div>

                                    <button
                                        type="button"
                                        id="captchaRefresh"
                                        class="captcha-refresh"
                                        title="Ganti kode"
                                    >

                                        <svg
                                            id="captchaIcon"
                                            width="20"
                                            height="20"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        >
                                            <path d="M21 12a9 9 0 0 0-15-6.7L3 8"/>
                                            <path d="M3 3v5h5"/>
                                            <path d="M3 12a9 9 0 0 0 15 6.7L21 16"/>
                                            <path d="M16 16h5v5"/>
                                        </svg>

                                    </button>

                                </div>

                                <input
                                    type="text"
                                    name="captcha"
                                    class="form-control captcha-input"
                                    placeholder="Masukkan 3 karakter di atas"
                                    maxlength="3"
                                    autocomplete="off"
                                    required
                                >

                            </div>


                            {{-- BUTTON LOGIN --}}

                            <button
                                type="submit"
                                class="btn btn-primary py-3 w-100 mb-4"
                            >
                                Login Sekarang
                            </button>


                            {{-- REGISTER --}}

                            <p class="text-center mb-0">

                                Belum punya akun?

                                <a href="{{ route('register') }}">
                                    Daftar Sekarang
                                </a>

                            </p>

                        </form>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>


{{-- =========================================================
     POPUP SETELAH BERHASIL REGISTER
     ========================================================= --}}

@if (session('status'))

    <div id="successPopup" class="success-popup-overlay">

        <div class="success-popup">

            <h3>
                Menunggu Persetujuan Akses
            </h3>

            <div class="success-popup-icon">
                ⏳
            </div>

            <p>
                Permintaan akses Anda sedang<br>
                diproses oleh Admin.
            </p>

            <p>
                Anda dapat login setelah akun disetujui.
            </p>

            <button
                type="button"
                class="success-popup-button"
                onclick="closeSuccessPopup()"
            >
                OK
            </button>

        </div>

    </div>

@endif


<script>

    function closeSuccessPopup() {

        const popup = document.getElementById('successPopup');

        if (popup) {
            popup.style.display = 'none';
        }

    }


    // =========================================================
    // IKON MATA: LIHAT / SEMBUNYIKAN PASSWORD
    // =========================================================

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


    // =========================================================
    // CAPTCHA: TOMBOL REFRESH
    // =========================================================

    (function () {

        const img   = document.getElementById('captchaImg');
        const btn   = document.getElementById('captchaRefresh');
        const icon  = document.getElementById('captchaIcon');
        const input = document.querySelector('input[name="captcha"]');
        const url   = "{{ route('captcha.image') }}";

        let rotation = 0;

        function reloadCaptcha() {

            img.src = url + '?t=' + Date.now();

            rotation += 360;
            icon.style.transform = 'rotate(' + rotation + 'deg)';

            if (input) {
                input.value = '';
                input.focus();
            }

        }

        btn.addEventListener('click', reloadCaptcha);

        // Kalau user menekan tombol Back, gambar bisa basi
        window.addEventListener('pageshow', function (e) {

            if (e.persisted) {
                img.src = url + '?t=' + Date.now();
            }

        });

    })();

</script>

@endsection