<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 Error - Halaman Tidak Ditemukan - SIPUR</title>

    {{-- Sengaja tidak memakai layouts.app, karena sidebar butuh auth()->user() yang bernilai null di halaman error --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root { --bs-primary: #009CFF; --bs-primary-rgb: 0, 156, 255; }
        body { background: #ffffff; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
        .text-primary { color: #009CFF !important; }
        .btn-primary { background-color: #009CFF; border-color: #009CFF; }
        .btn-primary:hover { background-color: #0084d9; border-color: #0084d9; }
    </style>
</head>
<body>
    <div class="container-fluid pt-4 px-4">
        <div class="row vh-100 bg-light rounded align-items-center justify-content-center mx-0">
            <div class="col-md-6 text-center p-4">
                <i class="bi bi-exclamation-triangle display-1 text-primary"></i>
                <h1 class="display-1 fw-bold">404</h1>
                <h1 class="mb-4">Halaman Tidak Ditemukan</h1>
                <p class="mb-4">Maaf, halaman yang kamu cari tidak ada atau sudah dipindahkan. Silakan kembali ke beranda.</p>
                <a class="btn btn-primary rounded-pill py-3 px-5" href="{{ url('/') }}">Kembali ke Beranda</a>
            </div>
        </div>
    </div>
</body>
</html>