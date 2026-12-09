@extends('layouts.app')

@section('title', 'Kelola Jenis Dokumen - SIPUR')

@section('content')

<style>

    .dt-wrapper {
        padding: 28px 30px;
    }

    .dt-page-title {
        font-size: 24px;
        font-weight: 700;
        color: #212529;
        margin-bottom: 4px;
    }

    .dt-page-subtitle {
        font-size: 14px;
        color: #8a8f98;
        margin-bottom: 25px;
    }

    .dt-card {
        background: #fff;
        border: none;
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, .05);
        overflow: hidden;
    }

    .dt-toolbar {
        padding: 20px 22px;
        border-bottom: 1px solid #edf0f3;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }

    .dt-search-box {
        position: relative;
        width: 320px;
        max-width: 100%;
    }

    .dt-search-box input {
        width: 100%;
        height: 40px;
        border: 1px solid #d9dde2;
        border-radius: 8px;
        padding: 0 42px 0 13px;
        font-size: 12px;
        outline: none;
    }

    .dt-search-box input:focus {
        border-color: #1597df;
        box-shadow: 0 0 0 3px rgba(21, 151, 223, .10);
    }

    .dt-search-icon {
        position: absolute;
        right: 13px;
        top: 50%;
        transform: translateY(-50%);
        color: #777;
        pointer-events: none;
    }

    .btn-tambah-dokumen {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 40px;
        padding: 0 16px;
        border-radius: 8px;
        background: #1597df;
        color: #fff;
        border: none;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .btn-tambah-dokumen:hover {
        background: #087fc1;
        color: #fff;
    }

    .dt-table-wrapper {
        overflow-x: auto;
    }

    .dt-table {
        width: 100%;
        min-width: 800px;
        border-collapse: collapse;
        font-size: 12px;
    }

    .dt-table thead th {
        background: #f8fafc;
        color: #333;
        font-weight: 700;
        padding: 14px 10px;
        border-bottom: 1px solid #dfe3e8;
        text-align: center;
        white-space: nowrap;
    }

    .dt-table tbody td {
        padding: 12px 10px;
        border-bottom: 1px solid #edf0f3;
        color: #333;
        vertical-align: middle;
        text-align: center;
    }

    .dt-table tbody td.dt-col-nama {
        text-align: left;
    }

    .dt-nama {
        font-weight: 700;
        color: #212529;
        display: block;
    }

    .dt-kode {
        font-size: 11px;
        color: #8a8f98;
        font-family: monospace;
    }

    .dt-badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;
    }

    .dt-badge-wajib {
        background: #dff7e7;
        color: #16803c;
    }

    .dt-badge-opsional {
        background: #eef2f7;
        color: #596574;
    }

    .dt-badge-aktif {
        background: #dff7e7;
        color: #16803c;
    }

    .dt-badge-nonaktif {
        background: #ffe1dd;
        color: #d92d20;
    }

    .dt-urutan-input {
        width: 55px;
        text-align: center;
    }

    .dt-actions {
        display: flex;
        gap: 6px;
        justify-content: center;
        flex-wrap: wrap;
    }

    .btn-dt-edit,
    .btn-dt-hapus {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 11px;
        border-radius: 15px;
        font-size: 10px;
        font-weight: 600;
        border: 1px solid transparent;
        cursor: pointer;
        text-decoration: none;
        white-space: nowrap;
    }

    .btn-dt-edit {
        background: #eaf6ff;
        color: #087fc9;
        border-color: #cfeaff;
    }

    .btn-dt-edit:hover {
        background: #1597df;
        color: #fff;
    }

    .btn-dt-hapus {
        background: #fff0f0;
        color: #d92d20;
        border-color: #ffd6d3;
    }

    .btn-dt-hapus:hover {
        background: #d92d20;
        color: #fff;
    }

    .dt-empty {
        text-align: center;
        padding: 55px 15px !important;
        color: #8a8f98 !important;
    }

    .dt-empty i {
        display: block;
        font-size: 38px;
        margin-bottom: 12px;
        color: #c5cbd1;
    }

    .dt-footer {
        padding: 15px 22px;
        color: #777;
        font-size: 11px;
    }

    @media (max-width: 768px) {

        .dt-wrapper {
            padding: 20px 15px;
        }

        .dt-search-box {
            width: 100%;
        }

        .dt-toolbar {
            flex-direction: column;
            align-items: stretch;
        }
    }

</style>


<div class="container-fluid dt-wrapper">


    {{-- =====================================================
         HEADER
    ====================================================== --}}

    <div class="mb-4">

        <h4 class="dt-page-title">
            Kelola Jenis Dokumen
        </h4>

        <p class="dt-page-subtitle">
            Atur jenis dokumen kelengkapan SPJ - tambah, ubah, atau
            nonaktifkan tanpa perlu ubah kode program.
        </p>

    </div>


    {{-- =====================================================
         FLASH MESSAGE
    ====================================================== --}}

    @if(session('success'))

        <div class="alert alert-success alert-dismissible fade show" role="alert">

            <i class="fa fa-check-circle me-1"></i>

            {{ session('success') }}

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    @endif

    @if(session('error'))

        <div class="alert alert-danger alert-dismissible fade show" role="alert">

            <i class="fa fa-exclamation-circle me-1"></i>

            {{ session('error') }}

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    @endif

    @if($errors->any())

        <div class="alert alert-danger alert-dismissible fade show" role="alert">

            <div class="fw-bold mb-1">
                <i class="fa fa-exclamation-triangle me-1"></i>
                Terjadi kesalahan
            </div>

            <ul class="mb-0">

                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach

            </ul>

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    @endif


    {{-- =====================================================
         CARD
    ====================================================== --}}

    <div class="dt-card mb-4">


        {{-- TOOLBAR --}}

        <div class="dt-toolbar">

            <form
                action="{{ route('dokumen-types.index') }}"
                method="GET"
                class="dt-search-box"
            >

                <input
                    type="text"
                    name="search"
                    value="{{ $search ?? '' }}"
                    placeholder="Cari nama / kode dokumen..."
                    onchange="this.form.submit()"
                >

                <span class="dt-search-icon">
                    <i class="fa fa-search"></i>
                </span>

            </form>

            <button
                type="button"
                class="btn-tambah-dokumen"
                data-bs-toggle="modal"
                data-bs-target="#modalTambahDokumen"
            >

                <i class="fa fa-plus"></i>

                Tambah Dokumen

            </button>

        </div>


        {{-- TABLE --}}

        <div class="dt-table-wrapper">

            <table class="dt-table">

                <thead>

                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Jenis Dokumen</th>
                        <th style="width: 100px;">Kewajiban</th>
                        <th style="width: 100px;">Status</th>
                        <th style="width: 80px;">Urutan</th>
                        <th style="width: 150px;">Aksi</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse($types as $index => $type)

                        <tr>

                            <td>{{ $index + 1 }}</td>

                            <td class="dt-col-nama">

                                <span class="dt-nama">{{ $type->nama }}</span>

                                @if($type->kode)
                                    <span class="dt-kode">{{ $type->kode }}</span>
                                @endif

                            </td>

                            <td>

                                @if($type->wajib)
                                    <span class="dt-badge dt-badge-wajib">Wajib</span>
                                @else
                                    <span class="dt-badge dt-badge-opsional">Opsional</span>
                                @endif

                            </td>

                            <td>

                                @if($type->aktif)
                                    <span class="dt-badge dt-badge-aktif">Aktif</span>
                                @else
                                    <span class="dt-badge dt-badge-nonaktif">Nonaktif</span>
                                @endif

                            </td>

                            <td>{{ $type->urutan }}</td>

                            <td>

                                <div class="dt-actions">

                                    <button
                                        type="button"
                                        class="btn-dt-edit"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalEditDokumen{{ $type->id }}"
                                    >

                                        <i class="fa fa-pen"></i>
                                        Edit

                                    </button>

                                    <button
                                        type="button"
                                        class="btn-dt-hapus"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalHapusDokumen{{ $type->id }}"
                                    >

                                        <i class="fa fa-trash"></i>
                                        Hapus

                                    </button>

                                </div>

                            </td>

                        </tr>


                    @empty

                        <tr>

                            <td colspan="6" class="dt-empty">

                                <i class="fa fa-folder-open"></i>

                                Belum ada jenis dokumen. Klik "Tambah Dokumen" untuk mulai.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>


        {{-- FOOTER --}}

        <div class="dt-footer">

            Menampilkan
            <strong>{{ $types->count() }}</strong>
            jenis dokumen.

        </div>

    </div>

</div>


{{-- =========================================================
     MODAL EDIT & HAPUS (satu per jenis dokumen)
     Ditaruh di luar <table> supaya HTML tetap valid -
     <tbody> cuma boleh berisi <tr>.
========================================================= --}}

@foreach($types as $type)

    {{-- MODAL EDIT --}}

    <div
        class="modal fade"
        id="modalEditDokumen{{ $type->id }}"
        tabindex="-1"
        aria-hidden="true"
    >

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content border-0 shadow">

                <form
                    action="{{ route('dokumen-types.update', $type->id) }}"
                    method="POST"
                >

                    @csrf
                    @method('PUT')

                    <div class="modal-header">

                        <h5 class="modal-title fw-bold">
                            Edit Jenis Dokumen
                        </h5>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                        ></button>

                    </div>

                    <div class="modal-body">

                        <div class="mb-3">

                            <label class="form-label fw-bold">
                                Nama Dokumen
                            </label>

                            <input
                                type="text"
                                name="nama"
                                class="form-control"
                                value="{{ $type->nama }}"
                                required
                            >

                        </div>

                        <div class="mb-3">

                            <label class="form-label fw-bold">
                                Kode (opsional)
                            </label>

                            <input
                                type="text"
                                name="kode"
                                class="form-control"
                                value="{{ $type->kode }}"
                                placeholder="Contoh: NOTA, KWITANSI"
                            >

                            <small class="text-muted">
                                Kosongkan kalau tidak perlu kode unik.
                            </small>

                        </div>

                        <div class="mb-3">

                            <label class="form-label fw-bold">
                                Urutan Tampil
                            </label>

                            <input
                                type="number"
                                name="urutan"
                                class="form-control"
                                value="{{ $type->urutan }}"
                                min="0"
                            >

                        </div>

                        <div class="form-check form-switch mb-2">

                            <input
                                type="checkbox"
                                name="wajib"
                                class="form-check-input"
                                id="wajibEdit{{ $type->id }}"
                                value="1"
                                {{ $type->wajib ? 'checked' : '' }}
                            >

                            <label
                                class="form-check-label"
                                for="wajibEdit{{ $type->id }}"
                            >
                                Wajib diunggah
                            </label>

                        </div>

                        <div class="form-check form-switch">

                            <input
                                type="checkbox"
                                name="aktif"
                                class="form-check-input"
                                id="aktifEdit{{ $type->id }}"
                                value="1"
                                {{ $type->aktif ? 'checked' : '' }}
                            >

                            <label
                                class="form-check-label"
                                for="aktifEdit{{ $type->id }}"
                            >
                                Aktif (muncul di form SPJ)
                            </label>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button
                            type="button"
                            class="btn btn-light"
                            data-bs-dismiss="modal"
                        >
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


    {{-- MODAL HAPUS --}}

    <div
        class="modal fade"
        id="modalHapusDokumen{{ $type->id }}"
        tabindex="-1"
        aria-hidden="true"
    >

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content border-0 shadow">

                <div class="modal-body text-center py-4">

                    <i
                        class="fa fa-triangle-exclamation text-danger mb-3"
                        style="font-size: 40px;"
                    ></i>

                    <h5 class="fw-bold mb-2">
                        Hapus jenis dokumen ini?
                    </h5>

                    <p class="text-muted mb-0">

                        "{{ $type->nama }}" akan dihapus permanen. Kalau
                        jenis dokumen ini sudah pernah dipakai di SPJ
                        manapun, sistem akan menolak dan menyarankan
                        untuk dinonaktifkan saja.

                    </p>

                </div>

                <div class="modal-footer justify-content-center border-0 pb-4">

                    <button
                        type="button"
                        class="btn btn-light"
                        data-bs-dismiss="modal"
                    >
                        Batal
                    </button>

                    <form
                        action="{{ route('dokumen-types.destroy', $type->id) }}"
                        method="POST"
                    >

                        @csrf
                        @method('DELETE')

                        <button type="submit" class="btn btn-danger">
                            Ya, Hapus
                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>

@endforeach


{{-- =========================================================
     MODAL TAMBAH DOKUMEN
========================================================= --}}

<div
    class="modal fade"
    id="modalTambahDokumen"
    tabindex="-1"
    aria-hidden="true"
>

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 shadow">

            <form action="{{ route('dokumen-types.store') }}" method="POST">

                @csrf

                <div class="modal-header">

                    <h5 class="modal-title fw-bold">
                        Tambah Jenis Dokumen
                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                    ></button>

                </div>

                <div class="modal-body">

                    <div class="mb-3">

                        <label class="form-label fw-bold">
                            Nama Dokumen
                        </label>

                        <input
                            type="text"
                            name="nama"
                            class="form-control"
                            placeholder="Contoh: Nota / Bukti Pembelian"
                            value="{{ old('nama') }}"
                            required
                        >

                    </div>

                    <div class="mb-3">

                        <label class="form-label fw-bold">
                            Kode (opsional)
                        </label>

                        <input
                            type="text"
                            name="kode"
                            class="form-control"
                            placeholder="Contoh: NOTA, KWITANSI"
                            value="{{ old('kode') }}"
                        >

                        <small class="text-muted">
                            Kosongkan kalau tidak perlu kode unik.
                        </small>

                    </div>

                    <div class="mb-3">

                        <label class="form-label fw-bold">
                            Urutan Tampil
                        </label>

                        <input
                            type="number"
                            name="urutan"
                            class="form-control"
                            value="{{ old('urutan', 0) }}"
                            min="0"
                        >

                    </div>

                    <div class="form-check form-switch mb-2">

                        <input
                            type="checkbox"
                            name="wajib"
                            class="form-check-input"
                            id="wajibTambah"
                            value="1"
                            {{ old('wajib') ? 'checked' : '' }}
                        >

                        <label class="form-check-label" for="wajibTambah">
                            Wajib diunggah
                        </label>

                    </div>

                    <div class="form-check form-switch">

                        <input
                            type="checkbox"
                            name="aktif"
                            class="form-check-input"
                            id="aktifTambah"
                            value="1"
                            {{ old('aktif', true) ? 'checked' : '' }}
                        >

                        <label class="form-check-label" for="aktifTambah">
                            Aktif (muncul di form SPJ)
                        </label>

                    </div>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-light"
                        data-bs-dismiss="modal"
                    >
                        Batal
                    </button>

                    <button type="submit" class="btn btn-primary">
                        Simpan
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


{{-- =========================================================
     AUTO CLOSE ALERT
========================================================= --}}

<script>

document.addEventListener('DOMContentLoaded', function () {

    setTimeout(function () {

        document.querySelectorAll('.alert-dismissible').forEach(function (alert) {

            if (typeof bootstrap !== 'undefined' && bootstrap.Alert) {

                bootstrap.Alert.getOrCreateInstance(alert).close();

            }

        });

    }, 5000);

});

</script>

@endsection