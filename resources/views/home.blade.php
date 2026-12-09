<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SIPUR — Sekretariat Daerah Kabupaten Tegal</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700&family=Source+Serif+4:opsz,wght@8..60,500;8..60,600;8..60,700&display=swap"
        rel="stylesheet">

    <style>

        /* =========================================================
           ROOT
        ========================================================= */

        :root {
            --navy-deep: #0A1D33;
            --navy: #0F2A4A;
            --gold: #C9A227;
            --gold-light: #E8C766;
            --cream: #F6F3EC;
            --ink: #1B2733;
            --sky: #4A90D9;
            --white: #FFFFFF;
            --line: rgba(15, 42, 74, 0.12);
        }


        /* =========================================================
           GLOBAL
        ========================================================= */

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Public Sans', sans-serif;
            color: var(--ink);
            background: var(--white);
            overflow-x: hidden;
        }

        h1,
        h2,
        h3 {
            font-family: 'Source Serif 4', serif;
            margin: 0;
            line-height: 1.15;
        }

        a {
            text-decoration: none;
        }

        .container {
            max-width: 1120px;
            margin: 0 auto;
            padding: 0 32px;
        }


        /* =========================================================
           NAVBAR
        ========================================================= */

        .navbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(255, 255, 255, 0.96);
            border-bottom: 1px solid var(--line);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            transition:
                box-shadow 0.3s ease,
                background 0.3s ease;
        }

        .navbar.scrolled {
            box-shadow: 0 5px 20px rgba(10, 29, 51, 0.08);
            background: rgba(255, 255, 255, 0.98);
        }

        .navbar .container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 76px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* =========================================================
           LOGO KECIL NAVBAR
           
           Cukup ganti file:
           public/assets/images/logo-kecil-sipur.png
        ========================================================= */

        .brand-mark {
            width: 42px;
            height: 42px;
            flex-shrink: 0;
            object-fit: contain;
            display: block;
        }

        .brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.1;
        }

        .brand-text strong {
            font-family: 'Source Serif 4', serif;
            font-size: 20px;
            color: var(--navy);
        }

        .brand-text span {
            font-size: 12px;
            color: #5C6B7A;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 36px;
        }

        .nav-links a:not(.btn) {
            position: relative;
            font-size: 15px;
            font-weight: 500;
            color: var(--ink);
            padding: 8px 0;
        }

        .nav-links a:not(.btn)::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: 2px;
            width: 0;
            height: 2px;
            background: var(--gold);
            transition: width 0.3s ease;
        }

        .nav-links a:not(.btn):hover {
            color: var(--navy);
        }

        .nav-links a:not(.btn):hover::after {
            width: 100%;
        }


        /* =========================================================
           BUTTON
        ========================================================= */

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 26px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 15px;
            transition:
                transform 0.25s ease,
                background 0.25s ease,
                box-shadow 0.25s ease;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-primary {
            background: var(--navy);
            color: var(--white);
        }

        .btn-primary:hover {
            background: var(--navy-deep);
            box-shadow: 0 8px 18px rgba(10, 29, 51, 0.18);
        }

        .btn-gold {
            background: var(--gold);
            color: var(--navy-deep);
        }

        .btn-gold:hover {
            background: var(--gold-light);
            box-shadow: 0 8px 18px rgba(201, 162, 39, 0.18);
        }


        /* =========================================================
           HERO
        ========================================================= */

        .hero {
            background: var(--navy-deep);
            position: relative;
            overflow: hidden;
        }

        .hero .container {
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            align-items: center;
            gap: 40px;
            padding-top: 88px;
            padding-bottom: 88px;
            position: relative;
            z-index: 2;
        }

        .hero-eyebrow {
            color: var(--gold-light);
            font-size: 14px;
            font-weight: 600;
            letter-spacing: 0.02em;
            margin-bottom: 18px;
            animation: heroTextIn 0.7s ease-out 0.05s both;
        }

        .hero h1 {
            color: var(--white);
            font-size: 44px;
            font-weight: 600;
            max-width: 520px;
            animation: heroTextIn 0.8s ease-out 0.15s both;
        }

        .hero p.lead {
            color: #C4CEDA;
            font-size: 17px;
            line-height: 1.65;
            max-width: 480px;
            margin-top: 22px;
            animation: heroTextIn 0.8s ease-out 0.25s both;
        }

        @keyframes heroTextIn {
            from {
                opacity: 0;
                transform: translateY(18px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .hero-actions {
            margin-top: 34px;
            display: flex;
            align-items: center;
            gap: 22px;
            animation: heroTextIn 0.8s ease-out 0.35s both;
        }

        .hero-actions .link-ghost {
            color: var(--white);
            font-size: 15px;
            font-weight: 500;
            border-bottom: 1px solid rgba(255, 255, 255, 0.35);
            padding-bottom: 2px;
            transition:
                color 0.25s ease,
                border-color 0.25s ease;
        }

        .hero-actions .link-ghost:hover {
            border-color: var(--gold-light);
            color: var(--gold-light);
        }


        /* =========================================================
           HERO DECORATION
        ========================================================= */

        .hero::before {
            content: "";
            position: absolute;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.035);
            top: -210px;
            left: -120px;
            animation: softPulse 7s ease-in-out infinite;
        }

        .hero::after {
            content: "";
            position: absolute;
            width: 520px;
            height: 520px;
            border-radius: 50%;
            border: 1px solid rgba(232, 199, 102, 0.035);
            right: -260px;
            bottom: -280px;
            animation: softPulse 9s ease-in-out infinite reverse;
        }

        @keyframes softPulse {

            0%,
            100% {
                transform: scale(1);
                opacity: 0.5;
            }

            50% {
                transform: scale(1.05);
                opacity: 1;
            }
        }


        /* =========================================================
           HERO VISUAL
        ========================================================= */

        .hero-visual {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 500px;
            min-height: 500px;
        }

        .hero-visual::before {
            content: "";
            position: absolute;
            width: 470px;
            height: 470px;
            border: 1px solid rgba(232, 199, 102, 0.18);
            border-radius: 50%;
            animation: heroOrbit 18s linear infinite;
        }

        .hero-visual::after {
            content: "";
            position: absolute;
            width: 390px;
            height: 390px;
            border: 1px dashed rgba(74, 144, 217, 0.25);
            border-radius: 50%;
            animation: heroOrbitReverse 24s linear infinite;
        }

        .hero-logo {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 600px;
            max-height: 480px;
            height: auto;
            object-fit: contain;
            display: block;

            animation:
                heroLogoIn 0.9s ease-out both,
                heroFloat 5s ease-in-out 0.9s infinite;

            filter: drop-shadow(0 22px 30px rgba(0, 0, 0, 0.22));

            transition:
                transform 0.35s ease,
                filter 0.35s ease;
        }

        .hero-logo:hover {
            transform: scale(1.04) translateY(-5px);
            filter: drop-shadow(0 28px 38px rgba(0, 0, 0, 0.30));
        }

        @keyframes heroLogoIn {

            from {
                opacity: 0;
                transform: translateY(35px) scale(0.88);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes heroFloat {

            0%,
            100% {
                transform: translateY(0) rotate(0deg);
            }

            50% {
                transform: translateY(-10px) rotate(0.5deg);
            }
        }

        @keyframes heroOrbit {

            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }

        @keyframes heroOrbitReverse {

            from {
                transform: rotate(360deg);
            }

            to {
                transform: rotate(0deg);
            }
        }


        /* =========================================================
           STAT STRIP
        ========================================================= */

        .stat-strip {
            background: var(--navy);
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        .stat-strip .container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            padding: 26px 32px;
        }

        .stat-item {
            text-align: center;
            color: var(--white);
            padding: 0 12px;
            transition: transform 0.3s ease;
        }

        .stat-item:hover {
            transform: translateY(-5px);
        }

        .stat-item + .stat-item {
            border-left: 1px solid rgba(255, 255, 255, 0.12);
        }

        .stat-item strong {
            display: block;
            font-family: 'Source Serif 4', serif;
            font-size: 26px;
            color: var(--gold-light);
        }

        .stat-item span {
            font-size: 13px;
            color: #C4CEDA;
        }


        /* =========================================================
           SECTION
        ========================================================= */

        .section {
            padding: 88px 0;
        }

        .section-alt {
            background: var(--cream);
        }

        .section-head {
            max-width: 560px;
            margin-bottom: 48px;
        }

        .section-head h2 {
            font-size: 32px;
            color: var(--navy);
            font-weight: 600;
        }

        .section-head p {
            margin-top: 14px;
            font-size: 16px;
            color: #4E5C6B;
            line-height: 1.6;
        }


        /* =========================================================
           SCROLL REVEAL
        ========================================================= */

        .reveal {
            opacity: 0;
            transform: translateY(35px);
            transition:
                opacity 0.75s ease,
                transform 0.75s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .reveal.active {
            opacity: 1;
            transform: translateY(0);
        }

        .reveal-left {
            opacity: 0;
            transform: translateX(-35px);
            transition:
                opacity 0.75s ease,
                transform 0.75s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .reveal-left.active {
            opacity: 1;
            transform: translateX(0);
        }

        .reveal-right {
            opacity: 0;
            transform: translateX(35px);
            transition:
                opacity 0.75s ease,
                transform 0.75s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .reveal-right.active {
            opacity: 1;
            transform: translateX(0);
        }

        .reveal-delay-1 {
            transition-delay: 0.08s;
        }

        .reveal-delay-2 {
            transition-delay: 0.16s;
        }

        .reveal-delay-3 {
            transition-delay: 0.24s;
        }

        .reveal-delay-4 {
            transition-delay: 0.32s;
        }


        /* =========================================================
           FEATURE
        ========================================================= */

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1px;
            background: var(--line);
            border: 1px solid var(--line);
        }

        .feature-card {
            background: var(--white);
            padding: 32px;
            transition:
                transform 0.3s ease,
                box-shadow 0.3s ease;
        }

        .feature-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 14px 32px rgba(15, 42, 74, 0.10);
            position: relative;
            z-index: 2;
        }

        .feature-card .icon {
            width: 40px;
            height: 40px;
            margin-bottom: 18px;
            transition: transform 0.3s ease;
        }

        .feature-card:hover .icon {
            transform: translateY(-3px);
        }

        .feature-card h3 {
            font-size: 19px;
            color: var(--navy);
            font-weight: 600;
        }

        .feature-card p {
            margin-top: 10px;
            font-size: 15px;
            color: #4E5C6B;
            line-height: 1.6;
        }


        /* =========================================================
           WORKFLOW
        ========================================================= */

        .workflow-list {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 24px;
        }

        .workflow-step {
            position: relative;
            padding-top: 22px;
            border-top: 2px solid var(--gold);
            transition:
                transform 0.3s ease,
                border-color 0.3s ease;
        }

        .workflow-step:hover {
            transform: translateY(-5px);
        }

        .workflow-step .num {
            font-family: 'Source Serif 4', serif;
            font-size: 15px;
            color: var(--gold);
            font-weight: 600;
            margin-bottom: 10px;
        }

        .workflow-step h3 {
            font-size: 16px;
            color: var(--navy);
            font-weight: 600;
        }

        .workflow-step p {
            margin-top: 8px;
            font-size: 14px;
            color: #4E5C6B;
            line-height: 1.55;
        }


        
        /* =========================================================
           ALUR - KARTU TAHAP
        ========================================================= */
        .step-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 20px;
        }
        .step-card {
            position: relative;
            background: var(--white);
            border: 1px solid var(--line);
            border-top: 3px solid var(--gold);
            border-radius: 6px;
            padding: 28px 24px 26px;
            display: flex;
            flex-direction: column;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .step-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 16px 36px rgba(15, 42, 74, 0.12);
        }
        .step-card .step-num {
            position: absolute;
            top: 18px;
            right: 20px;
            font-family: 'Source Serif 4', serif;
            font-size: 28px;
            font-weight: 600;
            color: rgba(201, 162, 39, 0.35);
            line-height: 1;
        }
        .step-icon {
            width: 60px;
            height: 60px;
            border-radius: 14px;
            background: var(--cream);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }
        .step-icon svg {
            width: 38px;
            height: 38px;
        }
        .step-card h3 {
            font-size: 19px;
            color: var(--navy);
            font-weight: 600;
        }
        .step-card > p {
            margin: 10px 0 18px;
            font-size: 14.5px;
            color: #4E5C6B;
            line-height: 1.6;
        }
        .step-card ul {
            list-style: none;
            margin: auto 0 0;
            padding: 14px 0 0;
            border-top: 1px solid var(--line);
        }
        .step-card li {
            position: relative;
            padding-left: 16px;
            font-size: 13px;
            color: #4E5C6B;
            line-height: 1.5;
            margin-top: 6px;
        }
        .step-card li::before {
            content: "";
            position: absolute;
            left: 0;
            top: 7px;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--gold);
        }
        @media (max-width: 1100px) {
            .step-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 600px) {
            .step-grid {
                grid-template-columns: minmax(0, 1fr);
            }
        }

        /* =========================================================
           CTA
        ========================================================= */

        .cta-band {
            background: var(--navy);
            padding: 64px 0;
            position: relative;
            overflow: hidden;
        }

        .cta-band::before {
            content: "";
            position: absolute;
            width: 260px;
            height: 260px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 50%;
            right: -80px;
            top: -100px;
        }

        .cta-band .container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 32px;
            position: relative;
            z-index: 2;
        }

        .cta-band h2 {
            color: var(--white);
            font-size: 26px;
            font-weight: 600;
            max-width: 480px;
        }


        /* =========================================================
           FOOTER
        ========================================================= */

        footer {
            background: var(--navy-deep);
            padding: 40px 0;
        }

        footer .container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
        }

        footer p {
            color: #8393A5;
            font-size: 13px;
            margin: 0;
        }

        footer .brand-text strong {
            color: var(--white);
            font-size: 16px;
        }

        footer .brand-text span {
            color: #8393A5;
        }


        /* =========================================================
           RESPONSIVE
        ========================================================= */

        @media (max-width: 860px) {

            .hero .container {
                grid-template-columns: 1fr;
                padding-top: 56px;
                padding-bottom: 56px;
            }

            .hero-content {
                text-align: center;
            }

            .hero-eyebrow {
                margin-left: auto;
                margin-right: auto;
            }

            .hero h1 {
                margin-left: auto;
                margin-right: auto;
            }

            .hero p.lead {
                margin-left: auto;
                margin-right: auto;
            }

            .hero-actions {
                justify-content: center;
            }

            .hero-visual {
                height: 430px;
                min-height: 430px;
                width: 100%;
            }

            .hero-logo {
                width: min(620px, 100%);
                height: 430px;
                object-fit: contain;
            }

            .stat-strip .container {
                grid-template-columns: 1fr;
                gap: 18px;
            }

            .stat-item + .stat-item {
                border-left: none;
                border-top: 1px solid rgba(255, 255, 255, 0.12);
                padding-top: 14px;
            }

            .feature-grid {
                grid-template-columns: 1fr;
            }

            .workflow-list {
                grid-template-columns: 1fr 1fr;
            }

            .cta-band .container {
                flex-direction: column;
                align-items: flex-start;
            }

            .nav-links {
                gap: 18px;
            }

            .nav-links a:not(.btn) {
                display: none;
            }
        }


        /* =========================================================
           MOBILE
        ========================================================= */

        @media (max-width: 560px) {

            .container {
                padding-left: 20px;
                padding-right: 20px;
            }

            .navbar .container {
                height: 68px;
            }

            .brand {
                gap: 9px;
            }

            .brand-mark {
                width: 50px;
                height: 50px;
                
            }

            .brand-text strong {
                font-size: 18px;
            }

            .brand-text span {
                font-size: 10px;
            }

            .nav-links .btn {
                padding: 9px 17px;
                font-size: 13px;
            }

            .workflow-list {
                grid-template-columns: 1fr;
            }

            .hero h1 {
                font-size: 30px;
            }

            .hero p.lead {
                font-size: 15px;
            }

            .hero-actions {
                flex-direction: column;
                align-items: center;
            }

            .hero-logo {
                max-width: 330px;
                max-height: 340px;
            }

            .hero-visual {
                height: 360px;
                min-height: 360px;
            }

            .hero-visual::before {
                width: 300px;
                height: 300px;
            }

            .hero-visual::after {
                width: 250px;
                height: 250px;
            }

            .section {
                padding: 68px 0;
            }

            .section-head h2 {
                font-size: 28px;
            }

            .feature-card {
                padding: 26px;
            }

            .cta-band {
                padding: 52px 0;
            }

            .cta-band h2 {
                font-size: 23px;
            }

            footer .container {
                align-items: flex-start;
                flex-direction: column;
            }
        }


        /* =========================================================
           REDUCED MOTION
        ========================================================= */

        @media (prefers-reduced-motion: reduce) {

            html {
                scroll-behavior: auto;
            }

            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }

            .reveal,
            .reveal-left,
            .reveal-right {
                opacity: 1;
                transform: none;
            }
        }

    </style>
</head>


<body>


    <!-- =========================================================
         NAVBAR
    ========================================================== -->

    <header class="navbar" id="navbar">

        <div class="container">

            <div class="brand">

                <!-- =================================================
                     LOGO KECIL

                     GANTI FILE DI:
                     public/assets/images/logo-kecil-sipur.png
                ================================================== -->

                <img
                    src="{{ asset('assets/images/Logo-Sipur-mini.png') }}"
                    alt="Logo SIPUR"
                    class="brand-mark">


                <div class="brand-text">

                    <strong>SIPUR</strong>

                    <span>
                        Sekretariat Daerah Kab. Tegal
                    </span>

                </div>

            </div>


            <nav class="nav-links">

                <a href="#fitur">
                    Fitur
                </a>

                <a href="#alur">
                    Alur Kerja
                </a>

                <a href="{{ route('login') }}"
                    class="btn btn-primary">

                    Masuk

                </a>

            </nav>

        </div>

    </header>



    <!-- =========================================================
         HERO
    ========================================================== -->

    <section class="hero">

        <div class="container">


            <!-- TEXT HERO -->

            <div class="hero-content">

                <div class="hero-eyebrow">

                    Sistem Informasi Penatausahaan dan
                    Realisasi Anggaran

                </div>


                <h1>

                    Satu sistem untuk mencatat dan
                    memantau realisasi anggaran daerah.

                </h1>


                <p class="lead">

                Sipur merupakan aplikasi bantu untuk mencatat rencana anggaran transaksi belanja verifikasi dan SPJ perjenjang dalam satu alur kerja yang jelas dan terdokumentasi

                </p>


                <div class="hero-actions">

                    <a href="{{ route('login') }}"
                        class="btn btn-gold">

                        Masuk ke SIPUR

                    </a>


                    <a href="#fitur"
                        class="link-ghost">

                        Lihat fitur

                    </a>

                </div>

            </div>



            <!-- =================================================
                 GAMBAR / LOGO HERO
            ================================================== -->

            <div class="hero-visual">

                <!--
                    GANTI GAMBAR UTAMA DI SINI

                    File:
                    public/assets/images/Logo-Sipur.png
                -->

                <img
                    src="{{ asset('assets/images/Logo-Sipur.png') }}"
                    alt="Logo SIPUR"
                    class="hero-logo">

            </div>

        </div>

    </section>



    <!-- =========================================================
         STAT STRIP
    ========================================================== -->

    <section class="stat-strip">

        <div class="container">

            <div class="stat-item reveal reveal-delay-1">

                                <strong>1</strong>
                <span>
                    Sumber data pagu, SPJ &amp; realisasi
                </span>

            </div>


            <div class="stat-item reveal reveal-delay-2">

                <strong>3</strong>

                <span>
                                        Peran pengguna: Bagian, Admin, Super Admin
                </span>

            </div>


            <div class="stat-item reveal reveal-delay-3">

                <strong>Real-time</strong>

                <span>
                                        Sisa pagu &amp; realisasi cair
                </span>
            </div>
        </div>
    </section>



    <!-- =========================================================
         FITUR
    ========================================================== -->

    <section class="section"
        id="fitur">

        <div class="container">


            <div class="section-head reveal">

                <h2>
                    Fitur utama SIPUR
                </h2>

                <p>
                    Dirancang mengikuti alur kerja
                    penatausahaan anggaran yang berlaku
                    di lingkungan Sekretariat Daerah.
                </p>

            </div>



            <div class="feature-grid">


                <!-- FITUR 1 -->

                <div class="feature-card reveal reveal-delay-1">

                    <svg class="icon"
                        viewBox="0 0 40 40"
                        fill="none">

                        <rect
                            x="6"
                            y="6"
                            width="28"
                            height="28"
                            rx="4"
                            stroke="#C9A227"
                            stroke-width="2" />

                        <path
                            d="M13 16H27M13 22H27M13 28H21"
                            stroke="#0F2A4A"
                            stroke-width="2"
                            stroke-linecap="round" />

                    </svg>


                    <h3>
                    Data anggaran terpusat
                    </h3>
                    <p>
                        Catatan anggaran atau program dan kegiatan sebagai acuan realisasi anggaran di tahun berjalan.
                    </p>

                </div>



                <!-- FITUR 2 -->

                <div class="feature-card reveal reveal-delay-2">

                    <svg class="icon"
                        viewBox="0 0 40 40"
                        fill="none">

                        <path
                            d="M8 30L16 20L22 25L32 12"
                            stroke="#C9A227"
                            stroke-width="2.5"
                            stroke-linecap="round"
                            stroke-linejoin="round" />

                        <circle
                            cx="32"
                            cy="12"
                            r="2.5"
                            fill="#0F2A4A" />

                    </svg>


                    <h3>
                    Pencatatan transaksi (SPJ)
                    </h3>
                    <p>
                        Pencatatan realisasi dokumen setiap transaksi belanja dan pendapatan lengkap dengan bukti dukung dan keterangan kegiatan.
                    </p>

                </div>



                <!-- FITUR 3 -->

                <div class="feature-card reveal reveal-delay-3">

                    <svg class="icon"
                        viewBox="0 0 40 40"
                        fill="none">

                        <circle
                            cx="20"
                            cy="20"
                            r="14"
                            stroke="#C9A227"
                            stroke-width="2" />

                        <path
                            d="M14 20L18 24L27 15"
                            stroke="#0F2A4A"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round" />

                    </svg>


                    <h3>
                    Verifikasi per dokumen
                    </h3>
                    <p>
                        catatan transaksi yang melewati persetujuan pengguna anggran PPTK, PPK, dan bendahara sebelum ditetapkan final sampai dengan SP2D.
                    </p>

                </div>



                <!-- FITUR 4 -->

                <div class="feature-card reveal reveal-delay-4">

                    <svg class="icon"
                        viewBox="0 0 40 40"
                        fill="none">

                        <rect
                            x="8"
                            y="10"
                            width="24"
                            height="20"
                            rx="2"
                            stroke="#C9A227"
                            stroke-width="2" />

                        <path
                            d="M13 24L18 18L23 22L27 15"
                            stroke="#0F2A4A"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round" />

                    </svg>


                    <h3>
                                                Pagu, realisasi &amp; laporan
                    </h3>
                    <p>
                        Total anggaran, sisa pagu, dan realisasi
                        SPJ yang sudah cair terhitung otomatis,
                        siap diekspor untuk pelaporan.
                    </p>

                </div>

            </div>

        </div>

    </section>



        <!-- =========================================================
         ALUR KERJA
    ========================================================== -->

    <section class="section section-alt"
        id="alur">

        <div class="container">

            <div class="section-head reveal">

                <h2>
                    Alur kerja penatausahaan
                </h2>

                <p>
                    Empat tahap yang dilalui setiap SPJ,
                    dari pagu anggaran hingga pencairan dan pelaporan.
                </p>

            </div>

            <div class="step-grid">

                <div class="step-card reveal reveal-delay-1">
                    <span class="step-num">01</span>
                    <div class="step-icon">
                        <svg viewBox="0 0 40 40" fill="none"><rect x="6" y="11" width="28" height="20" rx="3" stroke="#C9A227" stroke-width="2.2"/><path d="M6 17H34" stroke="#0F2A4A" stroke-width="2.2"/><circle cx="28" cy="24.5" r="2" fill="#0F2A4A"/></svg>
                    </div>
                    <h3>Atur anggaran</h3>
                    <p>Admin menyiapkan dasar anggaran sebelum ada transaksi.</p>
                    <ul>
                            <li>Total Anggaran SETDA</li>
                            <li>Kegiatan &amp; sub kegiatan</li>
                            <li>Pagu tiap Bagian</li>
                    </ul>
                </div>

                <div class="step-card reveal reveal-delay-2">
                    <span class="step-num">02</span>
                    <div class="step-icon">
                        <svg viewBox="0 0 40 40" fill="none"><path d="M12 6H24L31 13V33A2 2 0 0 1 29 35H12A2 2 0 0 1 10 33V8A2 2 0 0 1 12 6Z" stroke="#C9A227" stroke-width="2.2" stroke-linejoin="round"/><path d="M15 21H26M15 27H26" stroke="#0F2A4A" stroke-width="2.2" stroke-linecap="round"/><path d="M24 6V13H31" stroke="#C9A227" stroke-width="2.2" stroke-linejoin="round"/></svg>
                    </div>
                    <h3>Pencatatan transaksi</h3>
                    <p>Bagian mengajukan SPJ untuk satu atau beberapa sub kegiatan.</p>
                    <ul>
                            <li>Uraian belanja per baris</li>
                            <li>Dokumen pendukung tiap uraian</li>
                            <li>Status pengajuan tercatat</li>
                    </ul>
                </div>

                <div class="step-card reveal reveal-delay-3">
                    <span class="step-num">03</span>
                    <div class="step-icon">
                        <svg viewBox="0 0 40 40" fill="none"><path d="M20 5L32 10V20C32 27 27 32 20 35C13 32 8 27 8 20V10L20 5Z" stroke="#C9A227" stroke-width="2.2" stroke-linejoin="round"/><path d="M14.5 20L18.5 24L26 16" stroke="#0F2A4A" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </div>
                    <h3>Verifikasi</h3>
                    <p>Admin memeriksa kelengkapan dokumen per uraian belanja.</p>
                    <ul>
                            <li>Catatan per uraian</li>
                            <li>Minta perbaikan bila kurang</li>
                            <li>Setujui SPJ yang lengkap</li>
                    </ul>
                </div>

                <div class="step-card reveal reveal-delay-4">
                    <span class="step-num">04</span>
                    <div class="step-icon">
                        <svg viewBox="0 0 40 40" fill="none"><path d="M7 33H34" stroke="#0F2A4A" stroke-width="2.2" stroke-linecap="round"/><rect x="10" y="20" width="5" height="11" rx="1" stroke="#C9A227" stroke-width="2.2"/><rect x="18" y="13" width="5" height="18" rx="1" stroke="#C9A227" stroke-width="2.2"/><rect x="26" y="7" width="5" height="24" rx="1" stroke="#C9A227" stroke-width="2.2"/></svg>
                    </div>
                    <h3>Pencairan &amp; laporan</h3>
                    <p>SPJ yang dicairkan masuk ke realisasi anggaran.</p>
                    <ul>
                            <li>Sisa pagu terhitung otomatis</li>
                            <li>Peringatan bila melebihi pagu</li>
                            <li>Rekap siap diekspor</li>
                    </ul>
                </div>

            </div>

        </div>

    </section>



    <!-- =========================================================
         CTA
    ========================================================== -->

    <section class="cta-band">

        <div class="container reveal">

            <h2>
                Sudah memiliki akun SIPUR?
            </h2>


            <a href="{{ route('login') }}"
                class="btn btn-gold">

                Masuk sekarang

            </a>

        </div>

    </section>



    <!-- =========================================================
         FOOTER
    ========================================================== -->

    <footer class="reveal">

        <div class="container">


            <div class="brand-text">

                <strong>
                    SIPUR
                </strong>

                <span>
                    Sekretariat Daerah Kabupaten Tegal
                </span>

            </div>


            <p>

                &copy; {{ date('Y') }}
                Built By Muhammad Farrel Kamiil Pangestu
Selvi Gita Oktofiana 
Selvi Nur Aulia 

            </p>

        </div>

    </footer>



    <!-- =========================================================
         SCROLL ANIMATION
    ========================================================== -->

    <script>

        document.addEventListener('DOMContentLoaded', function () {

            /* =====================================================
               SCROLL REVEAL
            ===================================================== */

            const revealElements = document.querySelectorAll(
                '.reveal, .reveal-left, .reveal-right'
            );


            const revealObserver = new IntersectionObserver(
                function (entries, observer) {

                    entries.forEach(function (entry) {

                        if (entry.isIntersecting) {

                            entry.target.classList.add('active');

                            observer.unobserve(entry.target);

                        }

                    });

                },
                {
                    threshold: 0.12,
                    rootMargin: '0px 0px -40px 0px'
                }
            );


            revealElements.forEach(function (element) {

                revealObserver.observe(element);

            });



            /* =====================================================
               NAVBAR SHADOW SAAT SCROLL
            ===================================================== */

            const navbar = document.getElementById('navbar');


            function updateNavbar() {

                if (window.scrollY > 20) {

                    navbar.classList.add('scrolled');

                } else {

                    navbar.classList.remove('scrolled');

                }

            }


            updateNavbar();


            window.addEventListener(
                'scroll',
                updateNavbar,
                {
                    passive: true
                }
            );

        });

    </script>


</body>

</html>