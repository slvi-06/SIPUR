{{--
    POPUP AJAKAN NOTIFIKASI (WEB PUSH) - gaya kartu di bagian atas halaman.

    Dipanggil dari layout utama:  @include('partials.push-button')
    (nama file tetap push-button supaya layout tidak perlu diubah)

    Cara kerja (diatur oleh public/js/push.js):
    - Kartu muncul otomatis di atas halaman setelah login, HANYA kalau
      perangkat ini belum mengaktifkan notifikasi.
    - YA    -> browser menampilkan kotak izin bawaan, lalu perangkat didaftarkan.
    - TIDAK -> kartu disembunyikan, baru muncul lagi 7 hari kemudian.
    - Kalau notifikasi sudah aktif atau sudah diblokir di browser, kartu tidak muncul.
--}}
@auth
    @php
        // Logo SIPUR: file "Logo-Sipur-mini.png" di dalam folder public.
        // Dicari otomatis di beberapa lokasi umum; yang pertama ada akan dipakai.
        // Kalau file-nya ada di folder lain, tambahkan path-nya di daftar ini.
        $pushLogo = null;

        foreach ([
            'assets/images/Logo-Sipur-mini.png',
            'assets/img/Logo-Sipur-mini.png',
            'images/Logo-Sipur-mini.png',
            'img/Logo-Sipur-mini.png',
            'assets/Logo-Sipur-mini.png',
            'Logo-Sipur-mini.png',
        ] as $kandidatLogo) {
            if (file_exists(public_path($kandidatLogo))) {
                $pushLogo = $kandidatLogo;
                break;
            }
        }

        $pushAdaLogo = $pushLogo !== null;
    @endphp

    <style>
        .sipur-push {
            position: fixed;
            top: 84px;
            left: 50%;
            width: min(580px, calc(100vw - 32px));
            padding: 22px 24px 18px;
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid rgba(0, 156, 255, .12);
            box-shadow:
                0 24px 60px rgba(25, 28, 36, .20),
                0 3px 10px rgba(25, 28, 36, .08);
            z-index: 1080;

            opacity: 0;
            visibility: hidden;
            transform: translate(-50%, -22px);
            transition:
                opacity .35s ease,
                transform .35s cubic-bezier(.2, .8, .2, 1),
                visibility .35s;
        }

        .sipur-push.is-visible {
            opacity: 1;
            visibility: visible;
            transform: translate(-50%, 0);
        }

        .sipur-push__body {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .sipur-push__logo {
            flex: 0 0 76px;
            width: 76px;
            height: 76px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .sipur-push__logo img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        /* Cadangan kalau file logo tidak ditemukan */
        .sipur-push__logo--icon {
            border-radius: 50%;
            background: linear-gradient(135deg, #33b1ff 0%, #009CFF 55%, #0072c6 100%);
            color: #ffffff;
            font-size: 34px;
            box-shadow: 0 8px 20px rgba(0, 156, 255, .35);
        }

        .sipur-push__title {
            margin: 0 0 4px;
            font-size: 17px;
            font-weight: 700;
            color: #191C24;
            line-height: 1.3;
        }

        .sipur-push__text {
            margin: 0;
            font-size: 14.5px;
            line-height: 1.55;
            color: #5b6270;
        }

        .sipur-push__actions {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
            margin-top: 18px;
        }

        .sipur-push__btn {
            border: 0;
            cursor: pointer;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
            border-radius: 10px;
            padding: 11px 22px;
            transition: background-color .2s ease, box-shadow .2s ease, transform .1s ease;
        }

        .sipur-push__btn:disabled {
            opacity: .6;
            cursor: not-allowed;
        }

        .sipur-push__btn--no {
            background: transparent;
            color: #009CFF;
        }

        .sipur-push__btn--no:hover:not(:disabled) {
            background: #eaf6ff;
        }

        .sipur-push__btn--yes {
            min-width: 104px;
            background: #009CFF;
            color: #ffffff;
            box-shadow: 0 6px 16px rgba(0, 156, 255, .35);
        }

        .sipur-push__btn--yes:hover:not(:disabled) {
            background: #0087e0;
            box-shadow: 0 8px 20px rgba(0, 156, 255, .45);
        }

        .sipur-push__btn:active:not(:disabled) {
            transform: translateY(1px);
        }

        @media (max-width: 575.98px) {
            .sipur-push {
                top: 76px;
                padding: 18px 18px 14px;
            }

            .sipur-push__body {
                gap: 14px;
            }

            .sipur-push__logo {
                flex-basis: 56px;
                width: 56px;
                height: 56px;
            }

            .sipur-push__logo--icon {
                font-size: 24px;
            }

            .sipur-push__title {
                font-size: 15.5px;
            }

            .sipur-push__text {
                font-size: 13.5px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .sipur-push {
                transition: opacity .01s, visibility .01s;
            }
        }
    </style>

    <div
        id="sipurPushPrompt"
        class="sipur-push"
        role="dialog"
        aria-live="polite"
        aria-labelledby="sipurPushTitle"
        data-user-id="{{ auth()->id() }}"
    >
        <div class="sipur-push__body">

            @if ($pushAdaLogo)
                <div class="sipur-push__logo">
                    <img src="{{ asset($pushLogo) }}" alt="Logo SIPUR">
                </div>
            @else
                <div class="sipur-push__logo sipur-push__logo--icon">
                    <i class="bi bi-bell-fill"></i>
                </div>
            @endif

            <div>
                <p id="sipurPushTitle" class="sipur-push__title">
                    Aktifkan notifikasi SIPUR
                </p>

                <p class="sipur-push__text">
                    Nyalakan notifikasi untuk mendapatkan kabar terbaru soal SPJ,
                    mulai dari pengajuan, revisi, persetujuan, sampai pencairan.
                </p>
            </div>

        </div>

        <div class="sipur-push__actions">
            <button type="button" id="sipurPushNo" class="sipur-push__btn sipur-push__btn--no">
                Tidak
            </button>

            <button type="button" id="sipurPushYes" class="sipur-push__btn sipur-push__btn--yes">
                Ya
            </button>
        </div>
    </div>

    <script src="{{ asset('js/push.js') }}"></script>
@endauth