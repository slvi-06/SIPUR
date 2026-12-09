@extends('layouts.app')

@section('title', '403 Error - DASHMIN')

@section('content')
<!-- 403 Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="row vh-100 bg-light rounded align-items-center justify-content-center mx-0">
                    <div class="col-md-6 text-center p-4">
                        <i class="bi bi-shield-lock display-1 text-primary"></i>
                        <h1 class="display-1 fw-bold">403</h1>
                        <h1 class="mb-4">Akses Ditolak</h1>
                        <p class="mb-4">Maaf, kamu tidak punya izin untuk membuka halaman ini. Hubungi admin jika menurutmu ini keliru.</p>
                        <a class="btn btn-primary rounded-pill py-3 px-5" href="{{ url('/') }}">Kembali ke Beranda</a>
                    </div>
                </div>
            </div>
            <!-- 403 End -->
@endsection
