<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="utf-8">

    {{-- =====================================================
         CSRF TOKEN
    ====================================================== --}}

    <meta
        name="csrf-token"
        content="{{ csrf_token() }}"
    >

    {{-- =====================================================
         VAPID PUBLIC KEY (WEB PUSH NOTIFIKASI HP/BROWSER)
    ====================================================== --}}

    <meta
        name="vapid-key"
        content="{{ config('webpush.vapid.public_key') }}"
    >

    <title>
        @yield(
            'title',
            'SIPUR - Sistem Informasi Penatausahaan dan Realisasi  Anggaran'
        )
    </title>

    <meta
        content="width=device-width, initial-scale=1.0"
        name="viewport"
    >

    {{-- =====================================================
         FAVICON
    ====================================================== --}}

    <link
        href="{{ asset('assets/images/favicon_io/favicon.ico') }}"
        rel="icon"
    >

    {{-- =====================================================
         BOOTSTRAP ICONS
    ====================================================== --}}

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    {{-- =====================================================
         GOOGLE FONT
    ====================================================== --}}

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Heebo:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    {{-- =====================================================
         FONT AWESOME
    ====================================================== --}}

    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css"
        rel="stylesheet"
    >

    {{-- =====================================================
         BOOTSTRAP
    ====================================================== --}}

    <link
        href="{{ asset('assets/dashmin-1.0.0/css/bootstrap.min.css') }}"
        rel="stylesheet"
    >

    {{-- =====================================================
         DASHMIN
    ====================================================== --}}

    <link
        href="{{ asset('assets/dashmin-1.0.0/css/style.css') }}"
        rel="stylesheet"
    >

    {{-- =====================================================
         CUSTOM CSS SETIAP HALAMAN
    ====================================================== --}}

    @stack('styles')

</head>


<body>

    {{-- =====================================================
         CONTAINER UTAMA
    ====================================================== --}}

    <div class="container-xxl position-relative bg-white d-flex p-0">


        {{-- =================================================
             LOADING SPINNER
        ================================================== --}}

        <div
            id="spinner"
            class="show bg-white position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center"
        >

            <div
                class="spinner-border text-primary"
                style="width: 3rem; height: 3rem;"
                role="status"
            >

                <span class="sr-only">
                    Loading...
                </span>

            </div>

        </div>


        {{-- =================================================
             SIDEBAR
        ================================================== --}}

        @include('partials.sidebar')


        {{-- =================================================
             CONTENT UTAMA
        ================================================== --}}

        <div class="content">


            {{-- =================================================
                 TOPBAR
            ================================================== --}}

            @include('partials.topbar')


            {{-- =================================================
                 CONTENT HALAMAN
            ================================================== --}}

            @yield('content')


            {{-- =================================================
                 FOOTER
            ================================================== --}}

            @include('partials.footer')


        </div>


        {{-- =================================================
             BACK TO TOP
        ================================================== --}}

        <a
            href="#"
            class="btn btn-lg btn-primary btn-lg-square back-to-top"
        >

            <i class="bi bi-arrow-up"></i>

        </a>


        {{-- =================================================
             TOMBOL AKTIFKAN NOTIFIKASI PUSH (WEB PUSH)
        ================================================== --}}

        @include('partials.push-button')

    </div>


    {{-- =====================================================
         JAVASCRIPT
    ====================================================== --}}

    {{-- =====================================================
         GLOBAL CSRF TOKEN
    ====================================================== --}}

    <script>
        window.csrfToken =
            document
                .querySelector('meta[name="csrf-token"]')
                ?.getAttribute('content') || '';
    </script>


    {{-- =====================================================
         jQuery
    ====================================================== --}}

    <script
        src="https://code.jquery.com/jquery-3.4.1.min.js"
    ></script>


    {{-- =====================================================
         BOOTSTRAP
    ====================================================== --}}

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
    ></script>


    {{-- =====================================================
         CHART
    ====================================================== --}}

    <script
        src="{{ asset('assets/dashmin-1.0.0/lib/chart/chart.min.js') }}"
    ></script>


    {{-- =====================================================
         EASING
    ====================================================== --}}

    <script
        src="{{ asset('assets/dashmin-1.0.0/lib/easing/easing.min.js') }}"
    ></script>


    {{-- =====================================================
         SWEETALERT
    ====================================================== --}}

    <script
        src="https://cdn.jsdelivr.net/npm/sweetalert2@11"
    ></script>


    {{-- =====================================================
         DASHMIN MAIN JS
    ====================================================== --}}

    <script
        src="{{ asset('assets/dashmin-1.0.0/js/main.js') }}"
    ></script>


    {{-- =====================================================
         CUSTOM JS SETIAP HALAMAN
    ====================================================== --}}

    @stack('scripts')


    {{-- =====================================================
         FLASH MESSAGE SUCCESS
    ====================================================== --}}

    @if(session('success'))

        <div
            id="success-message"
            data-message="{{ session('success') }}"
            style="display: none;"
        ></div>

        <script>

            document.addEventListener(
                'DOMContentLoaded',
                function () {

                    const successElement =
                        document.getElementById(
                            'success-message'
                        );

                    if (!successElement) {
                        return;
                    }

                    const successMessage =
                        successElement.getAttribute(
                            'data-message'
                        );

                    Swal.fire({

                        icon: 'success',

                        title: 'Berhasil',

                        text: successMessage,

                        confirmButtonText: 'OK',

                        confirmButtonColor: '#0d6efd'

                    });

                }
            );

        </script>

    @endif


    {{-- =====================================================
         FLASH MESSAGE ERROR
    ====================================================== --}}

    @if(session('error'))

        <span
            id="error-message"
            data-message="{{ session('error') }}"
            style="display: none;"
        ></span>

        <script>

            document.addEventListener(
                'DOMContentLoaded',
                function () {

                    const errorElement =
                        document.getElementById(
                            'error-message'
                        );

                    if (!errorElement) {
                        return;
                    }

                    Swal.fire({

                        icon: 'error',

                        title: 'Gagal',

                        text:
                            errorElement.dataset.message,

                        confirmButtonText: 'OK',

                        confirmButtonColor: '#dc3545'

                    });

                }
            );

        </script>

    @endif


    </body>

</html>