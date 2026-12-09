@extends('layouts.app')

@section('title', 'Data Admin - SIPUR')

@section('content')

<style>

/* =========================================================
   GENERAL
========================================================= */

.adm-wrapper {
    padding: 28px 30px;
    max-width: 1500px;
    margin: 0 auto;
}

.adm-alert {
    border: none;
    border-radius: 12px;
    padding: 12px 16px;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 20px;
}

.adm-alert-success {
    background: #e3f8ec;
    color: #18844a;
}

.adm-alert-error {
    background: #fcebeb;
    color: #a32d2d;
}

.adm-alert .btn-close {
    font-size: 11px;
}


/* =========================================================
   CARD
========================================================= */

.adm-card {
    background: #fff;
    border: 1px solid #edf0f3;
    border-radius: 14px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, .05);
    overflow: hidden;
}

.adm-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    padding: 16px 20px;
    border-bottom: 1px solid #edf0f3;
}

.adm-card-title {
    font-size: 18px;
    font-weight: 700;
    color: #212529;
    margin: 0;
}

.adm-header-right {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}


/* =========================================================
   SEARCH + TOMBOL TAMBAH
========================================================= */

.adm-search-form {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0;
}

.adm-search-form input {
    height: 38px;
    width: 260px;
    max-width: 100%;
    border: 1px solid #d9dde2;
    border-radius: 8px;
    padding: 0 13px;
    font-size: 13px;
    outline: none;
}

.adm-search-form input:focus {
    border-color: #185fa5;
    box-shadow: 0 0 0 3px rgba(24, 95, 165, .10);
}

.adm-search-form button {
    height: 38px;
    border: none;
    border-radius: 8px;
    padding: 0 18px;
    background: #185fa5;
    color: #fff;
    font-size: 13px;
    font-weight: 600;
}

.adm-search-form button:hover {
    background: #0c447c;
}

.adm-btn-tambah {
    height: 38px;
    border: none;
    border-radius: 8px;
    padding: 0 18px;
    background: #18844a;
    color: #fff;
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
    transition: .15s ease;
}

.adm-btn-tambah:hover {
    background: #126b3b;
    color: #fff;
}


/* =========================================================
   TABLE
========================================================= */

.adm-table-wrapper {
    overflow-x: auto;
}

.adm-table {
    width: 100%;
    min-width: 980px;
    border-collapse: collapse;
    font-size: 13px;
}

.adm-table thead th {
    background: #185fa5;
    color: #fff;
    font-weight: 600;
    padding: 13px 14px;
    border: none;
    text-align: left;
    white-space: nowrap;
}

.adm-table tbody td {
    padding: 13px 14px;
    border-bottom: 1px solid #edf0f3;
    color: #333;
    vertical-align: middle;
}

.adm-table tbody tr {
    transition: .15s ease;
}

.adm-table tbody tr:hover {
    background: #f6faff;
}

.adm-table tbody tr:last-child td {
    border-bottom: none;
}

.adm-no {
    color: #8a8f98;
}

.adm-nip {
    font-weight: 700;
    color: #185fa5;
    white-space: nowrap;
}

.adm-nama {
    font-weight: 600;
    color: #343a40;
}

.adm-bagian,
.adm-email {
    color: #70757c;
}

.adm-empty {
    text-align: center;
    padding: 40px 15px !important;
    color: #8a8f98 !important;
}


/* =========================================================
   STATUS
========================================================= */

.adm-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 85px;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.adm-badge-aktif {
    background: #e3f8ec;
    color: #18844a;
}

.adm-badge-pending {
    background: #fff3cd;
    color: #946c00;
}

.adm-badge-nonaktif {
    background: #fcebeb;
    color: #a32d2d;
}

.adm-badge-lain {
    background: #f0f1f3;
    color: #70757c;
}


/* =========================================================
   TOMBOL AKSI
========================================================= */

.adm-aksi {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}

.adm-aksi form {
    margin: 0;
}

.adm-btn-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    transition: .15s ease;
}

/* Centang: setujui */
.adm-btn-centang {
    background: #e3f8ec;
    color: #18844a;
}

.adm-btn-centang:hover {
    background: #18844a;
    color: #fff;
}

/* Pensil: edit */
.adm-btn-edit {
    background: #e6f1fb;
    color: #185fa5;
}

.adm-btn-edit:hover {
    background: #185fa5;
    color: #fff;
}

/* Orang minus: nonaktifkan sebagai admin */
.adm-btn-demote {
    background: #fff3cd;
    color: #946c00;
}

.adm-btn-demote:hover {
    background: #946c00;
    color: #fff;
}

/* Tempat sampah: hapus (outline merah) */
.adm-btn-hapus {
    border: 1px solid #e8a9a9;
    background: #fff;
    color: #a32d2d;
}

.adm-btn-hapus:hover {
    background: #a32d2d;
    border-color: #a32d2d;
    color: #fff;
}


/* =========================================================
   PAGINATION
========================================================= */

.adm-pagination {
    padding: 15px 20px;
    border-top: 1px solid #edf0f3;
}

.adm-pagination nav {
    margin: 0;
}

.adm-pagination .pagination {
    margin: 0;
}

.adm-pagination .page-link {
    color: #185fa5;
    border-radius: 8px;
    margin: 0 2px;
    border: 1px solid #edf0f3;
    font-size: 12px;
}

.adm-pagination .page-link:hover {
    background: #e6f1fb;
    color: #0c447c;
}

.adm-pagination .page-item.active .page-link {
    background: #185fa5;
    border-color: #185fa5;
    color: #fff;
}

.adm-pagination .page-item.disabled .page-link {
    color: #a0a5ab;
    background: #fff;
}


/* =========================================================
   MODAL (TAMBAH & EDIT)
========================================================= */

.adm-modal .modal-content {
    border: none;
    border-radius: 14px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, .15);
    overflow: hidden;
}

.adm-modal .modal-header {
    padding: 16px 20px;
    border-bottom: 1px solid #edf0f3;
}

.adm-modal .modal-title {
    font-size: 17px;
    font-weight: 700;
    color: #212529;
}

.adm-modal .modal-body {
    padding: 20px;
}

.adm-modal .modal-footer {
    padding: 14px 20px;
    border-top: 1px solid #edf0f3;
}

.adm-modal .form-label {
    font-size: 13px;
    font-weight: 600;
    color: #343a40;
}

.adm-modal .form-control {
    height: 40px;
    border: 1px solid #d9dde2;
    border-radius: 8px;
    font-size: 13px;
}

.adm-modal .form-control:focus {
    border-color: #185fa5;
    box-shadow: 0 0 0 3px rgba(24, 95, 165, .10);
}

.adm-modal .btn {
    height: 38px;
    border-radius: 8px;
    padding: 0 18px;
    font-size: 13px;
    font-weight: 600;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 768px) {

    .adm-wrapper {
        padding: 20px 15px;
    }

    .adm-card-header {
        padding: 14px 15px;
    }

    .adm-header-right {
        width: 100%;
    }

    .adm-search-form {
        width: 100%;
    }

    .adm-search-form input {
        flex: 1;
        width: auto;
    }

    .adm-pagination {
        padding: 14px 15px;
    }
}

</style>


<div class="container-fluid adm-wrapper">


    {{-- =========================================
         PESAN SUCCESS
    ========================================== --}}

    @if (session('status'))

        <div class="alert adm-alert adm-alert-success alert-dismissible fade show" role="alert">

            <i class="bi bi-check-circle me-2"></i>

            {{ session('status') }}

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    @endif


    {{-- =========================================
         VALIDASI ERROR
    ========================================== --}}

    @if ($errors->any())

        <div class="alert adm-alert adm-alert-error alert-dismissible fade show" role="alert">

            <ul class="mb-0 ps-3">

                @foreach ($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    @endif


    {{-- =========================================
         CARD DATA ADMIN
    ========================================== --}}

    <div class="adm-card">


        {{-- HEADER --}}

        <div class="adm-card-header">

            <h5 class="adm-card-title">Data Admin</h5>

            <div class="adm-header-right">

                {{-- SEARCH --}}

                <form method="GET" class="adm-search-form">

                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari nama / NIP..."
                    >

                    <button type="submit">Cari</button>

                </form>


                {{-- TOMBOL TAMBAH ADMIN --}}

                <button
                    type="button"
                    class="adm-btn-tambah"
                    data-bs-toggle="modal"
                    data-bs-target="#tambahAdminModal"
                >
                    <i class="fa fa-plus me-1"></i>
                    Tambah Admin
                </button>

            </div>

        </div>


        {{-- =========================================
             TABEL
        ========================================== --}}

        <div class="adm-table-wrapper">

            <table class="adm-table">

                <thead>

                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">NIP</th>
                        <th scope="col">Nama</th>
                        <th scope="col">Bagian</th>
                        <th scope="col">Email</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aksi</th>
                    </tr>

                </thead>


                <tbody>

                    @forelse ($admins as $admin)

                        <tr>

                            <td class="adm-no">
                                {{ $loop->iteration + (($admins->currentPage() - 1) * $admins->perPage()) }}
                            </td>

                            <td class="adm-nip">{{ $admin->nip }}</td>

                            <td class="adm-nama">{{ $admin->name }}</td>

                            <td class="adm-bagian">{{ $admin->bagian }}</td>

                            <td class="adm-email">{{ $admin->email }}</td>


                            {{-- STATUS --}}

                            <td>

                                @if ($admin->status === 'active')

                                    <span class="adm-badge adm-badge-aktif">Aktif</span>

                                @elseif ($admin->status === 'pending')

                                    <span class="adm-badge adm-badge-pending">Menunggu Persetujuan</span>

                                @elseif ($admin->status === 'rejected')

                                    <span class="adm-badge adm-badge-nonaktif">Nonaktif</span>

                                @else

                                    <span class="adm-badge adm-badge-lain">{{ $admin->status }}</span>

                                @endif

                            </td>


                            {{-- AKSI --}}

                            <td>

                                <div class="adm-aksi">

                                    @if ($admin->status === 'pending')

                                        {{-- SETUJUI --}}

                                        <form
                                            action="{{ route('superadmin.admins.approve', $admin->id) }}"
                                            method="POST"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            <button
                                                type="submit"
                                                class="adm-btn-icon adm-btn-centang"
                                                title="Setujui Admin"
                                                aria-label="Setujui Admin"
                                            >
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>

                                    @endif


                                    {{-- EDIT --}}

                                    <button
                                        type="button"
                                        class="adm-btn-icon adm-btn-edit btn-edit-admin"
                                        title="Edit Admin"
                                        aria-label="Edit Admin"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editAdminModal"
                                        data-nip="{{ $admin->nip }}"
                                        data-name="{{ $admin->name }}"
                                        data-bagian="{{ $admin->bagian }}"
                                        data-email="{{ $admin->email }}"
                                        data-action="{{ route('superadmin.admins.update', $admin->id) }}"
                                    >
                                        <i class="bi bi-pencil-fill"></i>
                                    </button>


                                    {{-- NONAKTIFKAN SEBAGAI ADMIN (kembali jadi role user) --}}

                                    <form
                                        action="{{ route('superadmin.admins.demote', $admin->id) }}"
                                        method="POST"
                                        class="demote-form"
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <button
                                            type="submit"
                                            class="adm-btn-icon adm-btn-demote"
                                            title="Nonaktifkan sebagai Admin (kembali jadi User)"
                                            aria-label="Nonaktifkan sebagai Admin"
                                        >
                                            <i class="bi bi-person-dash-fill"></i>
                                        </button>
                                    </form>


                                    {{-- HAPUS --}}

                                    <form
                                        action="{{ route('superadmin.admins.destroy', $admin->id) }}"
                                        method="POST"
                                        class="delete-admin-form"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="adm-btn-icon adm-btn-hapus"
                                            title="Hapus Admin"
                                            aria-label="Hapus Admin"
                                        >
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="adm-empty">
                                Belum ada data admin. Klik "Tambah Admin" untuk menambahkan.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>


        {{-- PAGINATION --}}

        <div class="adm-pagination">
            {{ $admins->links() }}
        </div>

    </div>

</div>


{{-- =========================================
     MODAL TAMBAH ADMIN
========================================== --}}

<div
    class="modal fade adm-modal"
    id="tambahAdminModal"
    tabindex="-1"
    aria-labelledby="tambahAdminModalLabel"
    aria-hidden="true"
>

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <form action="{{ route('superadmin.admins.store') }}" method="POST">

                @csrf

                <div class="modal-header">

                    <h5 class="modal-title" id="tambahAdminModalLabel">
                        <i class="fa fa-user-plus text-success me-2"></i>
                        Tambah Admin Baru
                    </h5>

                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>

                </div>


                <div class="modal-body">

                    <div class="mb-3">
                        <label class="form-label">NIP</label>
                        <input type="text" name="nip" value="{{ old('nip') }}" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Bagian</label>
                        <input type="text" name="bagian" value="{{ old('bagian') }}" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Konfirmasi Password</label>
                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>

                </div>


                <div class="modal-footer">

                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-success">
                        Simpan
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


{{-- =========================================
     MODAL EDIT ADMIN
========================================== --}}

<div
    class="modal fade adm-modal"
    id="editAdminModal"
    tabindex="-1"
    aria-labelledby="editAdminModalLabel"
    aria-hidden="true"
>

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <form id="editAdminForm" action="" method="POST">

                @csrf

                @method('PUT')

                <div class="modal-header">

                    <h5 class="modal-title" id="editAdminModalLabel">
                        <i class="bi bi-pencil-fill text-primary me-2"></i>
                        Edit Data Admin
                    </h5>

                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>

                </div>


                <div class="modal-body">

                    <div class="mb-3">
                        <label class="form-label">NIP</label>
                        <input type="text" name="nip" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Bagian</label>
                        <input type="text" name="bagian" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>

                    <hr>

                    <p class="text-muted small mb-2">
                        Kosongkan password kalau tidak ingin mengubahnya.
                    </p>

                    <div class="mb-3">
                        <label class="form-label">Password Baru</label>
                        <input type="password" name="password" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Konfirmasi Password Baru</label>
                        <input type="password" name="password_confirmation" class="form-control">
                    </div>

                </div>


                <div class="modal-footer">

                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-primary">
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


{{-- =========================================
     SWEETALERT2
========================================== --}}

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>

document.addEventListener('DOMContentLoaded', function () {


    /* =========================================
       ISI MODAL EDIT SESUAI BARIS YANG DIKLIK
    ========================================== */

    document
        .querySelectorAll('.btn-edit-admin')
        .forEach(function (button) {

            button.addEventListener('click', function () {

                const form = document.getElementById('editAdminForm');

                form.action = button.dataset.action;

                form.querySelector('[name="nip"]').value = button.dataset.nip;
                form.querySelector('[name="name"]').value = button.dataset.name;
                form.querySelector('[name="bagian"]').value = button.dataset.bagian;
                form.querySelector('[name="email"]').value = button.dataset.email;

            });

        });


    /* =========================================
       KONFIRMASI NONAKTIFKAN SEBAGAI ADMIN
    ========================================== */

    document
        .querySelectorAll('.demote-form')
        .forEach(function (form) {

            form.addEventListener('submit', function (event) {

                event.preventDefault();

                Swal.fire({

                    icon: 'warning',

                    title: 'Nonaktifkan sebagai Admin?',

                    html: 'Akun ini akan <strong>kembali menjadi User</strong>.',

                    showCancelButton: true,

                    confirmButtonText: 'YA, NONAKTIFKAN',

                    cancelButtonText: 'BATAL',

                    reverseButtons: true,

                    confirmButtonColor: '#dc3545',

                }).then(function (result) {

                    if (result.isConfirmed) {

                        form.submit();

                    }

                });

            });

        });


    /* =========================================
       KONFIRMASI HAPUS ADMIN
    ========================================== */

    document
        .querySelectorAll('.delete-admin-form')
        .forEach(function (form) {

            form.addEventListener('submit', function (event) {

                event.preventDefault();

                Swal.fire({

                    icon: 'warning',

                    title: 'Hapus Admin?',

                    html: 'Data yang sudah dihapus <strong>tidak bisa dikembalikan</strong>.',

                    showCancelButton: true,

                    confirmButtonText: 'YA, HAPUS',

                    cancelButtonText: 'BATAL',

                    reverseButtons: true,

                    confirmButtonColor: '#dc3545',

                }).then(function (result) {

                    if (result.isConfirmed) {

                        form.submit();

                    }

                });

            });

        });


});

</script>


@endsection