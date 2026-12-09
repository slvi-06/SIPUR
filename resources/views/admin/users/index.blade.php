@extends('layouts.app')

@section('title', 'Data User - DASHMIN')

@section('content')

@php
    // Pakai method isSuperAdmin() di model User (sama seperti di AdminController)
    $isSuperAdmin = auth()->user()->isSuperAdmin();
@endphp

<style>

/* =========================================================
   GENERAL
========================================================= */

.usr-wrapper {
    padding: 28px 30px;
    max-width: 1500px;
    margin: 0 auto;
}

.usr-alert {
    background: #e3f8ec;
    color: #18844a;
    border: none;
    border-radius: 12px;
    padding: 12px 16px;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 20px;
}


/* =========================================================
   CARD
========================================================= */

.usr-card {
    background: #fff;
    border: 1px solid #edf0f3;
    border-radius: 14px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, .05);
    overflow: hidden;
}

.usr-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    padding: 16px 20px;
    border-bottom: 1px solid #edf0f3;
}

.usr-card-title {
    font-size: 18px;
    font-weight: 700;
    color: #212529;
    margin: 0;
}


/* =========================================================
   SEARCH
========================================================= */

.usr-search-form {
    display: flex;
    align-items: center;
    gap: 8px;
}

.usr-search-form input {
    height: 38px;
    width: 260px;
    max-width: 100%;
    border: 1px solid #d9dde2;
    border-radius: 8px;
    padding: 0 13px;
    font-size: 13px;
    outline: none;
}

.usr-search-form input:focus {
    border-color: #185fa5;
    box-shadow: 0 0 0 3px rgba(24, 95, 165, .10);
}

.usr-search-form button {
    height: 38px;
    border: none;
    border-radius: 8px;
    padding: 0 18px;
    background: #185fa5;
    color: #fff;
    font-size: 13px;
    font-weight: 600;
}

.usr-search-form button:hover {
    background: #0c447c;
}


/* =========================================================
   TABLE
========================================================= */

.usr-table-wrapper {
    overflow-x: auto;
}

.usr-table {
    width: 100%;
    min-width: 860px;
    border-collapse: collapse;
    font-size: 13px;
}

.usr-table thead th {
    background: #185fa5;
    color: #fff;
    font-weight: 600;
    padding: 13px 14px;
    border: none;
    text-align: left;
    white-space: nowrap;
}

.usr-table tbody td {
    padding: 13px 14px;
    border-bottom: 1px solid #edf0f3;
    color: #333;
    vertical-align: middle;
}

.usr-table tbody tr {
    transition: .15s ease;
}

.usr-table tbody tr:hover {
    background: #f6faff;
}

.usr-table tbody tr:last-child td {
    border-bottom: none;
}

.usr-no {
    color: #8a8f98;
}

.usr-nip {
    font-weight: 700;
    color: #185fa5;
    white-space: nowrap;
}

.usr-nama {
    font-weight: 600;
    color: #343a40;
}

.usr-email {
    color: #70757c;
}

.usr-empty {
    text-align: center;
    padding: 40px 15px !important;
    color: #8a8f98 !important;
}


/* =========================================================
   STATUS
========================================================= */

.usr-badge {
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

.usr-badge-disetujui {
    background: #e3f8ec;
    color: #18844a;
}

.usr-badge-pending {
    background: #fff3cd;
    color: #946c00;
}

.usr-badge-ditolak {
    background: #fcebeb;
    color: #a32d2d;
}


/* =========================================================
   TOMBOL AKSI
========================================================= */

.usr-aksi {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}

.usr-aksi form {
    margin: 0;
}

/* Tombol ikon centang / silang */
.usr-btn-icon {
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
.usr-btn-centang {
    background: #e3f8ec;
    color: #18844a;
}

.usr-btn-centang:hover {
    background: #18844a;
    color: #fff;
}

/* Centang versi "sudah disetujui" (penanda, tidak bisa diklik) */
.usr-btn-done {
    background: #18844a;
    color: #fff;
    cursor: default;
}

.usr-btn-done:hover {
    background: #18844a;
    color: #fff;
}

/* Silang: tolak */
.usr-btn-silang {
    background: #fcebeb;
    color: #a32d2d;
}

.usr-btn-silang:hover {
    background: #a32d2d;
    color: #fff;
}

/* Jadikan Admin (biru, khusus superadmin) */
.usr-btn-admin {
    background: #e6f1fb;
    color: #185fa5;
}

.usr-btn-admin:hover {
    background: #185fa5;
    color: #fff;
}

/* Hapus (outline merah, khusus superadmin) */
.usr-btn-hapus {
    border: 1px solid #e8a9a9;
    background: #fff;
    color: #a32d2d;
}

.usr-btn-hapus:hover {
    background: #a32d2d;
    border-color: #a32d2d;
    color: #fff;
}


/* =========================================================
   MODAL KONFIRMASI
========================================================= */

.cfm-overlay {
    position: fixed;
    inset: 0;
    z-index: 2000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(15, 23, 42, .45);
    backdrop-filter: blur(4px);
    -webkit-backdrop-filter: blur(4px);
    opacity: 0;
    visibility: hidden;
    transition: opacity .2s ease, visibility .2s ease;
}

.cfm-overlay.show {
    opacity: 1;
    visibility: visible;
}

.cfm-box {
    width: 100%;
    max-width: 400px;
    background: #fff;
    border-radius: 20px;
    padding: 32px 28px 24px;
    text-align: center;
    box-shadow: 0 25px 60px rgba(15, 23, 42, .25);
    transform: translateY(16px) scale(.94);
    transition: transform .25s cubic-bezier(.2, .9, .3, 1.2);
}

.cfm-overlay.show .cfm-box {
    transform: translateY(0) scale(1);
}

.cfm-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 68px;
    height: 68px;
    margin: 0 auto 18px;
    border-radius: 50%;
    font-size: 30px;
    background: var(--cfm-soft);
    color: var(--cfm-main);
    box-shadow: 0 0 0 8px var(--cfm-ring);
}

.cfm-title {
    font-size: 19px;
    font-weight: 700;
    color: #1e293b;
    margin: 0 0 8px;
}

.cfm-message {
    font-size: 14px;
    line-height: 1.6;
    color: #64748b;
    margin: 0 0 26px;
}

.cfm-actions {
    display: flex;
    gap: 10px;
}

.cfm-actions button {
    flex: 1;
    height: 44px;
    border: none;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: .15s ease;
}

.cfm-btn-cancel {
    background: #f1f5f9;
    color: #475569;
}

.cfm-btn-cancel:hover {
    background: #e2e8f0;
}

.cfm-btn-ok {
    background: var(--cfm-main);
    color: #fff;
    box-shadow: 0 6px 16px var(--cfm-ring);
}

.cfm-btn-ok:hover {
    filter: brightness(.92);
    transform: translateY(-1px);
}

.cfm-btn-ok:focus-visible,
.cfm-btn-cancel:focus-visible {
    outline: 3px solid var(--cfm-ring);
    outline-offset: 2px;
}

/* Varian warna */
.cfm-primary { --cfm-main: #185fa5; --cfm-soft: #e6f1fb; --cfm-ring: rgba(24, 95, 165, .18); }
.cfm-success { --cfm-main: #18844a; --cfm-soft: #e3f8ec; --cfm-ring: rgba(24, 132, 74, .18); }
.cfm-warning { --cfm-main: #d98a00; --cfm-soft: #fff3cd; --cfm-ring: rgba(217, 138, 0, .18); }
.cfm-danger  { --cfm-main: #d63b3b; --cfm-soft: #fcebeb; --cfm-ring: rgba(214, 59, 59, .18); }


/* =========================================================
   PAGINATION
========================================================= */

.usr-pagination {
    padding: 15px 20px;
    border-top: 1px solid #edf0f3;
}

.usr-pagination nav {
    margin: 0;
}

.usr-pagination .pagination {
    margin: 0;
}

.usr-pagination .page-link {
    color: #185fa5;
    border-radius: 8px;
    margin: 0 2px;
    border: 1px solid #edf0f3;
    font-size: 12px;
}

.usr-pagination .page-link:hover {
    background: #e6f1fb;
    color: #0c447c;
}

.usr-pagination .page-item.active .page-link {
    background: #185fa5;
    border-color: #185fa5;
    color: #fff;
}

.usr-pagination .page-item.disabled .page-link {
    color: #a0a5ab;
    background: #fff;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 768px) {

    .usr-wrapper {
        padding: 20px 15px;
    }

    .usr-card-header {
        padding: 14px 15px;
    }

    .usr-search-form {
        width: 100%;
    }

    .usr-search-form input {
        flex: 1;
        width: auto;
    }

    .usr-pagination {
        padding: 14px 15px;
    }
}

</style>


<div class="container-fluid usr-wrapper">

    @if (session('status'))
        <div class="usr-alert">{{ session('status') }}</div>
    @endif

    <div class="usr-card">

        <div class="usr-card-header">

            <h5 class="usr-card-title">Data User</h5>

            <form method="GET" class="usr-search-form">
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Cari nama / NIP...">
                <button type="submit">Cari</button>
            </form>

        </div>

        <div class="usr-table-wrapper">
            <table class="usr-table">
                <thead>
                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">NIP</th>
                        <th scope="col">Nama</th>
                        <th scope="col">Email</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td class="usr-no">{{ $loop->iteration + ($users->currentPage() - 1) * $users->perPage() }}</td>
                            <td class="usr-nip">{{ $user->nip }}</td>
                            <td class="usr-nama">{{ $user->name }}</td>
                            <td class="usr-email">{{ $user->email }}</td>
                            <td>
                                @if ($user->status === 'active')
                                    <span class="usr-badge usr-badge-disetujui">Disetujui</span>
                                @elseif ($user->status === 'pending')
                                    <span class="usr-badge usr-badge-pending">Pending</span>
                                @else
                                    <span class="usr-badge usr-badge-ditolak">Ditolak</span>
                                @endif
                            </td>
                            <td>
                                <div class="usr-aksi">

                                    @if ($user->status === 'active')

                                        {{-- SUDAH DISETUJUI: cuma centang penanda (tidak bisa diklik) --}}
                                        <span class="usr-btn-icon usr-btn-centang usr-btn-done"
                                            title="Sudah disetujui" aria-label="Sudah disetujui">
                                            <i class="bi bi-check-lg"></i>
                                        </span>

                                    @else

                                        {{-- BELUM DISETUJUI (pending / ditolak): centang bisa diklik --}}
                                        <form action="{{ route('admin.users.approve', $user) }}" method="POST"
                                            class="js-confirm" data-variant="success" data-icon="bi-check-circle"
                                            data-title="Setujui User" data-confirm="Ya, Setujui"
                                            data-message="Setujui {{ $user->name }} agar bisa menggunakan sistem?">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="usr-btn-icon usr-btn-centang"
                                                title="Setujui" aria-label="Setujui">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>

                                        {{-- SILANG: tolak, hanya untuk yang masih pending --}}
                                        @if ($user->status === 'pending')
                                            <form action="{{ route('admin.users.reject', $user) }}" method="POST"
                                                class="js-confirm" data-variant="warning" data-icon="bi-x-circle"
                                                data-title="Tolak User" data-confirm="Ya, Tolak"
                                                data-message="Tolak pendaftaran {{ $user->name }}?">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="usr-btn-icon usr-btn-silang"
                                                    title="Tolak" aria-label="Tolak">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </form>
                                        @endif

                                    @endif

                                    {{-- KHUSUS SUPERADMIN --}}
                                    @if ($isSuperAdmin)

                                        {{-- JADIKAN ADMIN: hanya untuk user aktif yang belum jadi admin --}}
                                        @if ($user->status === 'active' && $user->role !== 'admin')
                                            <form action="{{ route('admin.users.make-admin', $user) }}" method="POST"
                                                class="js-confirm" data-variant="primary" data-icon="bi-person-gear"
                                                data-title="Jadikan Admin" data-confirm="Ya, Jadikan Admin"
                                                data-message="{{ $user->name }} akan mendapat akses Admin. Lanjutkan?">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="usr-btn-icon usr-btn-admin"
                                                    title="Jadikan Admin" aria-label="Jadikan Admin">
                                                    <i class="bi bi-person-gear"></i>
                                                </button>
                                            </form>
                                        @endif

                                        {{-- HAPUS --}}
                                        <form action="{{ route('admin.users.destroy', $user) }}" method="POST"
                                            class="js-confirm" data-variant="danger" data-icon="bi-trash3"
                                            data-title="Hapus User" data-confirm="Ya, Hapus"
                                            data-message="{{ $user->name }} akan dihapus permanen dan tidak bisa dikembalikan.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="usr-btn-icon usr-btn-hapus"
                                                title="Hapus" aria-label="Hapus">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>

                                    @endif

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="usr-empty">Belum ada data user.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="usr-pagination">
            {{ $users->links() }}
        </div>

    </div>

</div>

{{-- MODAL KONFIRMASI (dipakai semua tombol aksi) --}}
<div class="cfm-overlay" id="cfmOverlay" aria-hidden="true">
    <div class="cfm-box cfm-primary" id="cfmBox" role="dialog" aria-modal="true" aria-labelledby="cfmTitle">
        <div class="cfm-icon"><i class="bi" id="cfmIcon"></i></div>
        <h5 class="cfm-title" id="cfmTitle"></h5>
        <p class="cfm-message" id="cfmMessage"></p>
        <div class="cfm-actions">
            <button type="button" class="cfm-btn-cancel" id="cfmCancel">Batal</button>
            <button type="button" class="cfm-btn-ok" id="cfmOk"></button>
        </div>
    </div>
</div>

<script>
(function () {
    const overlay = document.getElementById('cfmOverlay');
    const box     = document.getElementById('cfmBox');
    const icon    = document.getElementById('cfmIcon');
    const title   = document.getElementById('cfmTitle');
    const message = document.getElementById('cfmMessage');
    const okBtn   = document.getElementById('cfmOk');
    const cancel  = document.getElementById('cfmCancel');
    let pendingForm = null;

    function open(form) {
        pendingForm = form;
        const d = form.dataset;
        box.className = 'cfm-box cfm-' + (d.variant || 'primary');
        icon.className = 'bi ' + (d.icon || 'bi-question-circle');
        title.textContent = d.title || 'Konfirmasi';
        message.textContent = d.message || 'Yakin ingin melanjutkan?';
        okBtn.textContent = d.confirm || 'Ya, Lanjutkan';
        overlay.classList.add('show');
        overlay.setAttribute('aria-hidden', 'false');
        setTimeout(() => okBtn.focus(), 50);
    }

    function close() {
        overlay.classList.remove('show');
        overlay.setAttribute('aria-hidden', 'true');
        pendingForm = null;
    }

    document.addEventListener('submit', function (e) {
        const form = e.target.closest('.js-confirm');
        if (!form) return;
        e.preventDefault();
        open(form);
    });

    okBtn.addEventListener('click', function () {
        if (pendingForm) {
            const f = pendingForm;
            okBtn.disabled = true;
            f.submit(); // submit() tidak memicu event submit lagi
        }
    });

    cancel.addEventListener('click', close);
    overlay.addEventListener('click', function (e) { if (e.target === overlay) close(); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && overlay.classList.contains('show')) close();
    });
})();
</script>
@endsection