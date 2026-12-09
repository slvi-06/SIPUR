@extends('layouts.app')

@section('title', '419 Error - DASHMIN')

@section('content')
<!-- 419 Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="row vh-100 bg-light rounded align-items-center justify-content-center mx-0">
                    <div class="col-md-6 text-center p-4">
                        <i class="bi bi-clock-history display-1 text-primary"></i>
                        <h1 class="display-1 fw-bold">419</h1>
                        <h1 class="mb-4">Sesi Berakhir</h1>
                        <p class="mb-4">Sesi kamu sudah habis. Silakan muat ulang halaman, lalu coba lagi.</p>
                        <a class="btn btn-primary rounded-pill py-3 px-5" href="{{ url('/') }}">Kembali ke Beranda</a>
                    </div>
                </div>
            </div>
            <!-- 419 End -->
@endsection
