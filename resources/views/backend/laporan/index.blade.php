@extends('layouts.app')

@section('title', 'Laporan - SIPUR')

@section('content')

<style>

/* =========================================================
   GENERAL
========================================================= */

.laporan-wrapper { padding: 28px 30px; max-width: 1500px; margin: 0 auto; }
.laporan-page-title { font-size: 24px; font-weight: 700; color: #212529; margin-bottom: 4px; }
.laporan-page-subtitle { font-size: 14px; color: #8a8f98; margin-bottom: 25px; }


/* =========================================================
   SUMMARY
========================================================= */

.laporan-summary-card {
    position: relative; overflow: hidden; min-height: 125px;
    border: none; border-radius: 14px; padding: 20px 22px; color: #fff;
    box-shadow: 0 5px 18px rgba(0,0,0,.06); transition: .2s ease;
}
.laporan-summary-card:hover { transform: translateY(-3px); }
.laporan-summary-card::after {
    content: ""; position: absolute; width: 95px; height: 95px;
    right: -25px; top: -25px; border-radius: 50%; background: rgba(255,255,255,.10);
}
.laporan-summary-icon {
    width: 45px; height: 45px; border-radius: 11px; display: flex;
    align-items: center; justify-content: center; background: rgba(255,255,255,.16);
    font-size: 20px; margin-bottom: 12px;
}
.laporan-summary-title { font-size: 13px; font-weight: 600; opacity: .9; margin-bottom: 5px; }
.laporan-summary-value { font-size: 20px; font-weight: 700; line-height: 1.2; }

.laporan-blue { background: #1597df; }
.laporan-green { background: #20b968; }
.laporan-orange { background: #f2a900; }
.laporan-purple { background: #7467df; }


/* =========================================================
   CARD
   overflow visible supaya daftar saran pencarian tidak
   terpotong. Sudut membulat dijaga lewat toolbar dan
   table-wrapper.
========================================================= */

.laporan-card {
    background: #fff; border: none; border-radius: 14px;
    box-shadow: 0 4px 20px rgba(0,0,0,.05);
    overflow: visible; scroll-margin-top: 16px;
}

.laporan-toolbar {
    position: relative; z-index: 5;
    padding: 20px 22px; border-bottom: 1px solid #edf0f3;
    border-radius: 14px 14px 0 0;
}

.laporan-search-box { position: relative; width: 360px; max-width: 100%; }
.laporan-search-box input {
    width: 100%; height: 40px; border: 1px solid #d9dde2; border-radius: 8px;
    padding: 0 64px 0 13px; font-size: 12px; outline: none;
}
.laporan-search-box input:focus { border-color: #1597df; box-shadow: 0 0 0 3px rgba(21,151,223,.10); }
.laporan-search-icon { position: absolute; right: 13px; top: 50%; transform: translateY(-50%); color: #777; pointer-events: none; }


/* TANDA X (HAPUS / RESET OTOMATIS) */

.laporan-search-clear {
    position: absolute; right: 36px; top: 50%; transform: translateY(-50%);
    display: none; width: 22px; height: 22px; border: none; border-radius: 50%;
    background: #eef0f3; color: #666; font-size: 14px; line-height: 1;
    padding: 0; cursor: pointer; align-items: center; justify-content: center;
}
.laporan-search-clear.show { display: inline-flex; }
.laporan-search-clear:hover { background: #dfe3e8; color: #222; }


/* SARAN PENCARIAN */

.laporan-suggest {
    position: absolute; top: calc(100% + 4px); left: 0; right: 0; z-index: 50;
    display: none; background: #fff; border: 1px solid #d9dde2; border-radius: 8px;
    box-shadow: 0 10px 26px rgba(0,0,0,.12); max-height: 260px; overflow-y: auto;
}
.laporan-suggest.show { display: block; }
.laporan-suggest-item {
    display: flex; flex-direction: column; gap: 2px; padding: 9px 13px;
    font-size: 12px; color: #333; cursor: pointer; border-bottom: 1px solid #f2f4f6;
}
.laporan-suggest-item:last-child { border-bottom: none; }
.laporan-suggest-item:hover, .laporan-suggest-item.active { background: #eef7fd; }
.laporan-suggest-nama mark { background: #fff1a8; color: inherit; padding: 0; border-radius: 2px; }
.laporan-suggest-kode { font-size: 10px; color: #9298a0; }
.laporan-suggest-kosong { padding: 11px 13px; font-size: 11px; color: #9298a0; }


/* =========================================================
   TABLE
========================================================= */

.laporan-table-wrapper { overflow-x: auto; border-radius: 0 0 14px 14px; }
.laporan-table { width: 100%; min-width: 1050px; border-collapse: collapse; font-size: 12px; }
.laporan-table thead th {
    background: #f8fafc; color: #333; font-weight: 700; padding: 12px 10px;
    border-bottom: 1px solid #dfe3e8; text-align: center; white-space: nowrap;
}
.laporan-table tbody td { padding: 12px 10px; border-bottom: 1px solid #edf0f3; color: #333; vertical-align: middle; }
.laporan-table tbody tr { transition: .15s ease; }
.laporan-table tbody tr:hover { background: #fbfdff; }

.laporan-no { width: 55px; text-align: center; }
.laporan-kode { width: 130px; text-align: center; font-weight: 600; }
.laporan-nama { min-width: 250px; }
.laporan-rupiah { text-align: right; white-space: nowrap; font-weight: 600; }
.laporan-persentase { width: 160px; }
.laporan-status { width: 130px; text-align: center; }
.laporan-aksi { width: 110px; text-align: center; }
.laporan-kegiatan-text { color: #343a40; font-weight: 600; display: inline-block; }

.laporan-btn-riwayat {
    border: 1px solid #d9dde2; background: #fff; color: #444; border-radius: 7px;
    padding: 6px 11px; font-size: 11px; font-weight: 600; white-space: nowrap;
}
.laporan-btn-riwayat:hover { background: #f7f7f7; color: #1597df; border-color: #1597df; }

.laporan-progress-number { font-size: 11px; font-weight: 700; color: #555; display: block; margin-bottom: 6px; }
.laporan-progress-track { width: 100%; height: 7px; background: #e9edf1; border-radius: 10px; overflow: hidden; }
.laporan-progress-bar { height: 100%; border-radius: 10px; background: #20b968; transition: width .4s ease; }


/* =========================================================
   STATUS (BISA DIKLIK -> PROGRES SPJ)
========================================================= */

.laporan-badge {
    display: inline-flex; align-items: center; justify-content: center; min-width: 95px;
    padding: 5px 10px; border-radius: 20px; font-size: 10px; font-weight: 600;
    border: 0; font-family: inherit; line-height: 1.4;
}
.laporan-badge-klik { cursor: pointer; transition: .15s ease; }
.laporan-badge-klik::after { content: "\203A"; margin-left: 6px; font-size: 13px; line-height: 1; }
.laporan-badge-klik:hover { filter: brightness(.95); box-shadow: 0 0 0 3px rgba(21,151,223,.15); }
.laporan-badge-klik:focus-visible { outline: 2px solid #1597df; outline-offset: 2px; }

.laporan-badge-belum { background: #fff3cd; color: #946c00; }
.laporan-badge-berjalan { background: #e0f3ff; color: #0877af; }
.laporan-badge-selesai { background: #e3f8ec; color: #18844a; }
.laporan-badge-nol { background: #f0f1f3; color: #70757c; }


/* =========================================================
   CHART
========================================================= */

.laporan-chart-card { background: #fff; border: none; border-radius: 14px; box-shadow: 0 4px 20px rgba(0,0,0,.05); padding: 20px; height: 100%; }
.laporan-chart-title { font-size: 15px; font-weight: 700; color: #222; margin-bottom: 3px; }
.laporan-chart-subtitle { font-size: 11px; color: #8a8f98; margin-bottom: 15px; }
.laporan-chart-body { position: relative; width: 100%; height: 330px; }

.laporan-legend { display: flex; align-items: center; gap: 20px; margin-bottom: 12px; flex-wrap: wrap; }
.laporan-legend-item { display: flex; align-items: center; gap: 7px; font-size: 11px; color: #666; }
.laporan-legend-dot { width: 10px; height: 10px; border-radius: 3px; }
.laporan-dot-pagu { background: #20d9c5; }
.laporan-dot-realisasi { background: #20e64d; }

.laporan-empty { text-align: center; padding: 45px 15px !important; color: #8a8f98 !important; }
.laporan-empty i { display: block; font-size: 35px; margin-bottom: 10px; }
.laporan-footer { padding: 15px 22px; color: #777; font-size: 11px; }


/* =========================================================
   POPUP: PROGRES SPJ atau RIWAYAT REVISI (satu SPJ)
   Isi popup datang dari view riwayat_spj (?mode=progres / riwayat)
========================================================= */

#modalRiwayatKegiatan {
    --rv-ln: #e5e9ef; --rv-mu: #6b7785; --rv-bg: #f4f6f9;
    --rv-ac: #1597df; --rv-acs: #e6f4fd; --rv-acd: #0b6fa4;
    --rv-wn: #8a6500; --rv-wns: #fff4d1;
    --rv-ok: #18844a; --rv-oks: #e3f6ec; --rv-bar: #20b968;
}
#modalRiwayatKegiatan .modal-dialog { max-width: 940px; }
#modalRiwayatKegiatan .modal-content { border: 0; border-radius: 12px; }
#modalRiwayatKegiatan .modal-header { padding: 16px 20px; border-bottom: 1px solid var(--rv-ln); align-items: flex-start; }
#modalRiwayatKegiatan .modal-body { padding: 18px 20px 22px; }

.rv-panel { display: none; }
#riwayatKegiatanBody[data-panel="progres"] .rv-panel[data-panel="progres"],
#riwayatKegiatanBody[data-panel="riwayat"] .rv-panel[data-panel="riwayat"] { display: block; }

.rv { font-size: 13px; color: #1f2933; }
.rv-mu { color: var(--rv-mu); }
.rv-jd { font-size: 13px; font-weight: 700; margin: 22px 0 8px; }
.rv-kosong { text-align: center; padding: 36px 0; color: var(--rv-mu); }
.rv-nowrap { white-space: nowrap; }

/* progres */
.rv-now { background: var(--rv-oks); color: var(--rv-ok); border-radius: 10px; padding: 12px 16px; }
.rv-now-warn { background: var(--rv-wns); color: var(--rv-wn); }
.rv-now-label { display: block; font-size: 11px; font-weight: 600; opacity: .85; }
.rv-now b { font-size: 18px; }
.rv-now div { font-size: 12px; margin-top: 2px; }

.rv-steps { list-style: none; margin: 14px 0 0; padding: 0; display: flex; }
.rv-step { flex: 1; position: relative; text-align: center; padding: 0 6px; }
.rv-step::before {
    content: ""; position: absolute; top: 17px; left: -50%; width: 100%;
    height: 3px; background: var(--rv-ln); z-index: 0;
}
.rv-step:first-child::before { display: none; }
.rv-step.reach::before { background: var(--rv-bar); }
.rv-dot {
    position: relative; z-index: 1; width: 36px; height: 36px; border-radius: 50%;
    margin: 0 auto 8px; display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: 14px; background: #fff; border: 3px solid var(--rv-ln); color: var(--rv-mu);
}
.rv-step.done .rv-dot { background: var(--rv-bar); border-color: var(--rv-bar); color: #fff; }
.rv-step.now .rv-dot { border-color: var(--rv-ac); color: var(--rv-ac); box-shadow: 0 0 0 4px var(--rv-acs); }
.rv-step.now.warn .rv-dot { border-color: #f2a900; color: var(--rv-wn); box-shadow: 0 0 0 4px var(--rv-wns); }
.rv-step.skip .rv-dot { border-style: dashed; }
.rv-step-text b { display: block; font-size: 13px; }
.rv-step-text small { display: block; font-size: 11px; color: var(--rv-mu); }
.rv-step.todo .rv-step-text b { color: var(--rv-mu); }

/* riwayat */
.rv-scroll { overflow-x: auto; }
.rv-table { width: 100%; border-collapse: collapse; font-size: 12px; }
.rv-table th {
    background: var(--rv-bg); color: var(--rv-mu); font-size: 12px; padding: 8px 10px;
    text-align: left; border-bottom: 1px solid var(--rv-ln); white-space: nowrap;
}
.rv-table td { padding: 9px 10px; border-bottom: 1px solid var(--rv-ln); vertical-align: top; }
.rv-table tbody tr:last-child td { border-bottom: 0; }

.rv-ch { display: inline-block; background: var(--rv-wns); color: var(--rv-wn); border-radius: 12px; padding: 1px 9px; font-size: 11px; font-weight: 600; margin: 0 4px 3px 0; }
.rv-hint { font-size: 11px; color: var(--rv-mu); margin-top: 6px; }
.rv-tip { background: var(--rv-acs); color: var(--rv-acd); border-radius: 8px; padding: 10px 12px; font-size: 12px; margin-top: 16px; }

@media (max-width: 575px) {
    .rv-steps { flex-direction: column; gap: 14px; }
    .rv-step { display: flex; text-align: left; gap: 12px; align-items: center; padding: 0; }
    .rv-step::before { display: none; }
    .rv-dot { margin: 0; flex-shrink: 0; }
}

@media (max-width: 768px) {
    .laporan-wrapper { padding: 20px 15px; }
    .laporan-page-title { font-size: 20px; }
    .laporan-toolbar { padding: 15px; }
    .laporan-search-box { width: 100%; }
    .laporan-chart-body { height: 280px; }
}

</style>


<div class="container-fluid laporan-wrapper">


    {{-- =====================================================
         HEADER
    ====================================================== --}}

    <div class="mb-4">
        <h4 class="laporan-page-title">Laporan</h4>
        <p class="laporan-page-subtitle">
            Monitoring anggaran, realisasi, dan perkembangan kegiatan
        </p>
    </div>


    {{-- =====================================================
         SUMMARY
    ====================================================== --}}

    <div class="row g-4 mb-4">

        <div class="col-sm-6 col-xl-3">
            <div class="laporan-summary-card laporan-blue">
                <div class="laporan-summary-icon"><i class="fa fa-wallet"></i></div>
                <div class="laporan-summary-title">Total Pagu</div>
                <div class="laporan-summary-value">
                    Rp {{ number_format((float) ($totalPagu ?? 0), 0, ',', '.') }}
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="laporan-summary-card laporan-green">
                <div class="laporan-summary-icon"><i class="fa fa-chart-line"></i></div>
                <div class="laporan-summary-title">Total Realisasi</div>
                <div class="laporan-summary-value">
                    Rp {{ number_format((float) ($totalRealisasi ?? 0), 0, ',', '.') }}
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="laporan-summary-card laporan-orange">
                <div class="laporan-summary-icon"><i class="fa fa-coins"></i></div>
                <div class="laporan-summary-title">Sisa Anggaran</div>
                <div class="laporan-summary-value">
                    Rp {{ number_format((float) ($totalSisa ?? 0), 0, ',', '.') }}
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="laporan-summary-card laporan-purple">
                <div class="laporan-summary-icon"><i class="fa fa-percent"></i></div>
                <div class="laporan-summary-title">Persentase Realisasi</div>
                <div class="laporan-summary-value">
                    {{ number_format((float) ($totalPersentase ?? 0), 2, ',', '.') }}%
                </div>
            </div>
        </div>

    </div>


    {{-- =====================================================
         GRAFIK
    ====================================================== --}}

    <div class="row g-4 mb-4">

        <div class="col-xl-8">
                <div class="laporan-chart-card">

                    <div class="laporan-chart-title">Grafik Pagu dan Realisasi</div>
                    <div class="laporan-chart-subtitle">
                        Perbandingan anggaran dan realisasi berdasarkan kegiatan
                    </div>

                    <div class="laporan-legend">
                        <div class="laporan-legend-item">
                            <span class="laporan-legend-dot laporan-dot-pagu"></span> Pagu
                        </div>
                        <div class="laporan-legend-item">
                            <span class="laporan-legend-dot laporan-dot-realisasi"></span> Realisasi
                        </div>
                    </div>

                    <div class="laporan-chart-body">
                        <canvas id="grafikRealisasi"></canvas>
                    </div>

                </div>
        </div>


        <div class="col-xl-4">
            <div class="laporan-chart-card">

                <div class="laporan-chart-title">Ringkasan</div>
                <div class="laporan-chart-subtitle">Kondisi anggaran saat ini</div>

                @php
                    $progressRingkasan = (float) ($totalPersentase ?? 0);
                    $progressRingkasan = max(0, min(100, $progressRingkasan));
                @endphp

                <div class="mb-4">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="small text-muted">Realisasi</span>
                        <strong class="small">
                            {{ number_format((float) ($totalPersentase ?? 0), 2, ',', '.') }}%
                        </strong>
                    </div>

                    <div class="laporan-progress-track">
                        <div class="laporan-progress-bar" style="width: {{ $progressRingkasan }}%;"></div>
                    </div>
                </div>

                <div class="border-top pt-3">

                    <div class="d-flex justify-content-between mb-3">
                        <span class="small text-muted">Jumlah SPJ</span>
                        <strong>{{ count($laporan ?? []) }}</strong>
                    </div>

                    <div class="d-flex justify-content-between mb-3">
                        <span class="small text-muted">Total Pagu</span>
                        <strong>Rp {{ number_format((float) ($totalPagu ?? 0), 0, ',', '.') }}</strong>
                    </div>

                    <div class="d-flex justify-content-between">
                        <span class="small text-muted">Total Sisa</span>
                        <strong>Rp {{ number_format((float) ($totalSisa ?? 0), 0, ',', '.') }}</strong>
                    </div>

                </div>

            </div>
        </div>

    </div>



    {{-- =====================================================
         DATA LAPORAN
    ====================================================== --}}

    @php

        /*
         * Bahan untuk saran pencarian.
         * Diambil dari baris laporan yang sedang tampil (nama kegiatan
         * dan kode rekening), dibuat unik per nama kegiatan.
         */

        $saranPencarian = collect($laporan ?? [])
            ->map(function ($item) {
                return [
                    'nama' => trim((string) ($item['nama_kegiatan'] ?? '')),
                    'kode' => trim((string) ($item['kode_rekening'] ?? '')),
                ];
            })
            ->filter(function ($item) {
                return $item['nama'] !== '';
            })
            ->unique('nama')
            ->values();

    @endphp


    <div class="laporan-card mb-4" id="data-laporan">

        <div class="laporan-toolbar">

            {{-- Tanpa tombol Filter: cari dengan Enter atau pilih saran --}}

            <form
                id="formFilterLaporan"
                action="{{ route('admin.laporan.index') }}"
                method="GET"
                class="row g-2 align-items-center"
            >

                <div class="col-12">

                    <div class="laporan-search-box">

                        <input
                            type="text"
                            id="inputCariLaporan"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Cari kode SPJ / kode / nama kegiatan..."
                            autocomplete="off"
                        >

                        {{-- Tanda x: hapus teks sekaligus reset otomatis --}}
                        <button
                            type="button"
                            id="tombolHapusCari"
                            class="laporan-search-clear"
                            aria-label="Hapus pencarian"
                            title="Hapus pencarian"
                        >&times;</button>

                        <span class="laporan-search-icon"><i class="fa fa-search"></i></span>

                        {{-- Daftar saran muncul di sini saat mengetik --}}
                        <div id="saranCariLaporan" class="laporan-suggest"></div>

                    </div>

                </div>

            </form>

        </div>


        <div class="laporan-table-wrapper">

            <table class="laporan-table">

                <thead>
                    <tr>
                        <th class="laporan-no">No</th>
                        <th class="laporan-kode">Kode Rekening</th>
                        <th class="laporan-nama">Nama Kegiatan</th>
                        <th>Pagu Anggaran</th>
                        <th>Realisasi</th>
                        <th>Sisa</th>
                        <th class="laporan-persentase">Persentase</th>
                        <th class="laporan-status">Status</th>
                        <th class="laporan-aksi">Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse(($laporan ?? []) as $index => $item)

                        @php
                            $kodeRekening = $item['kode_rekening'] ?? '-';
                            $namaKegiatan = $item['nama_kegiatan'] ?? '-';
                            $pagu = (float) ($item['pagu'] ?? 0);
                            $realisasi = (float) ($item['realisasi'] ?? 0);
                            $sisa = (float) ($item['sisa'] ?? 0);
                            $persentase = (float) ($item['persentase'] ?? 0);
                            $status = $item['status'] ?? 'Belum Ada Anggaran';

                            // Batasi persentase 0 - 100
                            $persentase = max(0, min(100, $persentase));

                            $statusClass = 'laporan-badge-nol';
                            if ($status === 'Selesai') $statusClass = 'laporan-badge-selesai';
                            elseif ($status === 'Berjalan') $statusClass = 'laporan-badge-berjalan';
                            elseif ($status === 'Belum Berjalan') $statusClass = 'laporan-badge-belum';

                            $kegiatanId = $item['id'] ?? '';
                            $spjId = $item['spj_id'] ?? '';
                        @endphp

                        <tr>

                            <td class="laporan-no">{{ $index + 1 }}</td>

                            <td class="laporan-kode">{{ $kodeRekening }}</td>

                            <td class="laporan-nama">
                                <span class="laporan-kegiatan-text">{{ $namaKegiatan }}</span>
                            </td>

                            <td class="laporan-rupiah">Rp {{ number_format($pagu, 0, ',', '.') }}</td>
                            <td class="laporan-rupiah">Rp {{ number_format($realisasi, 0, ',', '.') }}</td>
                            <td class="laporan-rupiah">Rp {{ number_format($sisa, 0, ',', '.') }}</td>

                            <td class="laporan-persentase">
                                <span class="laporan-progress-number">
                                    {{ number_format($persentase, 2, ',', '.') }}%
                                </span>
                                <div class="laporan-progress-track">
                                    <div class="laporan-progress-bar" style="width: {{ $persentase }}%;"></div>
                                </div>
                            </td>

                            {{-- STATUS: klik untuk lihat progres SPJ di baris ini --}}
                            <td class="laporan-status">
                                <button
                                    type="button"
                                    class="laporan-badge laporan-badge-klik {{ $statusClass }}"
                                    data-riwayat="progres"
                                    data-id="{{ $kegiatanId }}"
                                    data-nama="{{ $namaKegiatan }}"
                                    data-spj="{{ $spjId }}"
                                    title="Klik untuk lihat progres SPJ"
                                >{{ $status }}</button>
                            </td>

                            {{-- AKSI: riwayat revisi SPJ di baris ini --}}
                            <td class="laporan-aksi">
                                <button
                                    type="button"
                                    class="laporan-btn-riwayat"
                                    data-riwayat="riwayat"
                                    data-id="{{ $kegiatanId }}"
                                    data-nama="{{ $namaKegiatan }}"
                                    data-spj="{{ $spjId }}"
                                >
                                    <i class="fa fa-history me-1"></i> Riwayat
                                </button>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="9" class="laporan-empty">
                                <i class="fa fa-folder-open"></i>
                                Belum ada data laporan.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="laporan-footer">
            Menampilkan <strong>{{ count($laporan ?? []) }}</strong> data SPJ.
        </div>

    </div>


    {{-- =====================================================
         POPUP (Progres SPJ atau Riwayat Revisi)
    ====================================================== --}}

    <div class="modal fade" id="modalRiwayatKegiatan" tabindex="-1" aria-labelledby="riwayatKegiatanJudul" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">
                        <span id="riwayatKegiatanJudul">Riwayat Revisi</span>
                        <div id="riwayatKegiatanNama" class="small text-muted fw-normal mt-1"></div>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body" id="riwayatKegiatanBody" data-panel="riwayat">
                    <div class="text-center text-muted py-4">
                        <i class="fa fa-spinner fa-spin"></i> Memuat...
                    </div>
                </div>

            </div>
        </div>
    </div>

</div>


{{-- =========================================================
     POPUP: ambil isi dari server
     - Klik Status      -> ?mode=progres (hanya progres SPJ itu)
     - Tombol Riwayat  -> ?mode=riwayat (hanya riwayat SPJ itu)
========================================================= --}}

<script>
document.addEventListener('DOMContentLoaded', function () {

    const URL_DASAR = @json(url('admin/laporan'));

    const modalEl = document.getElementById('modalRiwayatKegiatan');
    const body = document.getElementById('riwayatKegiatanBody');
    const judul = document.getElementById('riwayatKegiatanJudul');
    const nama = document.getElementById('riwayatKegiatanNama');

    const JUDUL = { progres: 'Progres SPJ', riwayat: 'Riwayat Revisi' };

    let nomorPermintaan = 0;

    function bukaPopup(kegiatanId, namaKegiatan, spjId, panel) {

        if (!kegiatanId) return;

        const nomor = ++nomorPermintaan;

        nama.textContent = namaKegiatan || '';
        judul.textContent = JUDUL[panel] || '';
        body.dataset.panel = panel;

        body.innerHTML =
            '<div class="text-center text-muted py-4">' +
            '<i class="fa fa-spinner fa-spin"></i> Memuat...</div>';

        bootstrap.Modal.getOrCreateInstance(modalEl).show();

        // spj = SPJ yang diklik, mode = progres / riwayat.
        let url = URL_DASAR + '/' + encodeURIComponent(kegiatanId) + '/riwayat'
            + '?mode=' + encodeURIComponent(panel);

        if (spjId) {
            url += '&spj=' + encodeURIComponent(spjId);
        }

        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (response) {
                if (!response.ok) {
                    return response.text().then(function (teks) {
                        const galat = new Error('HTTP ' + response.status);
                        galat.kode = response.status;
                        // Hanya tampilkan pesan yang dikirim controller (bukan halaman error penuh).
                        galat.detail = teks.indexOf('rv-galat') > -1 ? teks : '';
                        throw galat;
                    });
                }
                return response.text();
            })
            .then(function (html) {
                if (nomor !== nomorPermintaan) return;
                body.innerHTML = html;
                body.scrollTop = 0;

                // Subjudul: "SPJ-111111 — Nama Kegiatan" kalau server mengirimnya.
                const sub = body.querySelector('[data-subjudul]');
                if (sub && sub.dataset.subjudul) nama.textContent = sub.dataset.subjudul;
            })
            .catch(function (galat) {
                if (nomor !== nomorPermintaan) return;
                body.innerHTML =
                    '<div class="text-center text-danger py-4">' +
                    '<i class="fa fa-exclamation-triangle"></i> ' +
                    'Gagal memuat data. Silakan coba lagi.' +
                    '<div class="small text-muted mt-2">Kode: ' + (galat && galat.kode ? galat.kode : (galat && galat.message) || 'tidak diketahui') + '</div>' +
                    '<div class="small text-muted">' + url + '</div>' +
                    ((galat && galat.detail) ? '<div class="mt-3 text-start">' + galat.detail + '</div>' : '') +
                    '</div>';
            });
    }

    // Klik Status (progres) atau tombol Riwayat (kolom Aksi).
    document.addEventListener('click', function (event) {

        const el = event.target.closest('[data-riwayat]');

        if (!el) return;

        bukaPopup(el.dataset.id, el.dataset.nama, el.dataset.spj, el.dataset.riwayat);
    });

});
</script>


{{-- =========================================================
     FOKUS KE TABEL + SARAN PENCARIAN + RESET OTOMATIS

     1) Cari dengan Enter di kolom pencarian, atau pilih saran.
     2) Setelah mencari atau reset, halaman otomatis fokus ke
        bagian "Data Laporan" (tabel), tidak lompat ke atas.
     3) Reset otomatis: kolom pencarian dikosongkan (hapus teks
        sampai habis, atau klik tanda x) -> tampil semua data.
     4) Saat mengetik (minimal 2 huruf) muncul daftar saran.
========================================================= --}}

<script>

document.addEventListener('DOMContentLoaded', function () {

    const KUNCI_FOKUS = 'laporanFokusTabel';

    const URL_INDEX = @json(route('admin.laporan.index'));
    const PENCARIAN_AWAL = @json((string) request('search'));

    const form = document.getElementById('formFilterLaporan');
    const input = document.getElementById('inputCariLaporan');
    const kotakSaran = document.getElementById('saranCariLaporan');
    const tombolHapus = document.getElementById('tombolHapusCari');
    const areaTabel = document.getElementById('data-laporan');

    /* ---------- fokus ke tabel setelah halaman dimuat ulang ---------- */

    function tandaiFokus() {
        try { sessionStorage.setItem(KUNCI_FOKUS, '1'); } catch (e) {}
    }

    function adaTandaFokus() {
        try { return sessionStorage.getItem(KUNCI_FOKUS) === '1'; } catch (e) { return false; }
    }

    function hapusTandaFokus() {
        try { sessionStorage.removeItem(KUNCI_FOKUS); } catch (e) {}
    }

    function fokusKeTabel() {
        if (!areaTabel) return;
        areaTabel.scrollIntoView({ block: 'start' });
    }

    if (adaTandaFokus()) {

        // Cegah browser memulihkan posisi scroll lamanya sendiri.
        if ('scrollRestoration' in history) {
            history.scrollRestoration = 'manual';
        }

        fokusKeTabel();

        // Sekali lagi setelah semua aset (chart, font, dll) selesai dimuat.
        window.addEventListener('load', function () {
            fokusKeTabel();
            hapusTandaFokus();
        }, { once: true });
    }

    if (!input || !kotakSaran || !form) {
        return;
    }

    /* ---------- kirim pencarian / reset ---------- */

    function jalankanFilter() {
        tandaiFokus();
        form.submit();
    }

    function jalankanReset() {
        tandaiFokus();
        window.location.href = URL_INDEX;
    }

    // Pencarian lewat Enter (submit bawaan form).
    form.addEventListener('submit', function () {
        tandaiFokus();
    });

    /* ---------- tanda x + reset otomatis ---------- */

    function aturTombolHapus() {
        if (!tombolHapus) return;
        tombolHapus.classList.toggle('show', input.value.length > 0);
    }

    aturTombolHapus();

    if (tombolHapus) {

        tombolHapus.addEventListener('click', function () {

            input.value = '';

            tutupSaran();
            aturTombolHapus();

            if (PENCARIAN_AWAL.trim() !== '') {
                // Sedang menampilkan hasil pencarian: reset otomatis.
                jalankanReset();
                return;
            }

            input.focus();
        });
    }

    /* ---------- saran pencarian ---------- */

    const dataSaran = @json($saranPencarian);

    const MIN_HURUF = 2;
    const MAKS_SARAN = 8;

    let hasilSaran = [];
    let indeksAktif = -1;

    function escapeHtml(teks) {
        return String(teks)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function sorot(teks, kata) {

        const posisi = teks.toLowerCase().indexOf(kata);

        if (posisi < 0) {
            return escapeHtml(teks);
        }

        return escapeHtml(teks.slice(0, posisi))
            + '<mark>'
            + escapeHtml(teks.slice(posisi, posisi + kata.length))
            + '</mark>'
            + escapeHtml(teks.slice(posisi + kata.length));
    }

    // 0 = diawali kata yang diketik, 1 = salah satu kata diawali,
    // 2 = mengandung, -1 = tidak cocok.
    function nilaiKecocokan(item, kata) {

        const nama = item.nama.toLowerCase();
        const kode = (item.kode || '').toLowerCase();

        if (nama.startsWith(kata) || kode.startsWith(kata)) {
            return 0;
        }

        const kataKata = nama.split(/[\s\/\-,().]+/);

        if (kataKata.some(function (k) { return k.startsWith(kata); })) {
            return 1;
        }

        if (nama.includes(kata) || kode.includes(kata)) {
            return 2;
        }

        return -1;
    }

    function tutupSaran() {
        kotakSaran.classList.remove('show');
        kotakSaran.innerHTML = '';
        hasilSaran = [];
        indeksAktif = -1;
    }

    function tandaiAktif() {

        const semua = kotakSaran.querySelectorAll('.laporan-suggest-item');

        semua.forEach(function (el, i) {
            el.classList.toggle('active', i === indeksAktif);
        });

        if (semua[indeksAktif]) {
            semua[indeksAktif].scrollIntoView({ block: 'nearest' });
        }
    }

    function pilihSaran(item) {

        input.value = item.nama;

        tutupSaran();

        // form.submit() tidak memicu event submit, jadi tandai manual.
        jalankanFilter();
    }

    function tampilkanSaran() {

        const kata = input.value.trim().toLowerCase();

        if (kata.length < MIN_HURUF) {
            tutupSaran();
            return;
        }

        hasilSaran = dataSaran
            .map(function (item) {
                return { item: item, nilai: nilaiKecocokan(item, kata) };
            })
            .filter(function (x) { return x.nilai >= 0; })
            .sort(function (a, b) {
                return a.nilai - b.nilai
                    || a.item.nama.localeCompare(b.item.nama);
            })
            .slice(0, MAKS_SARAN)
            .map(function (x) { return x.item; });

        indeksAktif = -1;

        if (hasilSaran.length === 0) {

            kotakSaran.innerHTML =
                '<div class="laporan-suggest-kosong">Tidak ada saran. Tekan Enter untuk mencari.</div>';

            kotakSaran.classList.add('show');

            return;
        }

        kotakSaran.innerHTML = hasilSaran.map(function (item, i) {

            return '<div class="laporan-suggest-item" data-i="' + i + '">'
                + '<span class="laporan-suggest-nama">' + sorot(item.nama, kata) + '</span>'
                + (item.kode
                    ? '<span class="laporan-suggest-kode">' + sorot(item.kode, kata) + '</span>'
                    : '')
                + '</div>';

        }).join('');

        kotakSaran.classList.add('show');
    }

    input.addEventListener('input', function () {

        aturTombolHapus();

        // Reset otomatis: kolom dikosongkan saat sedang menampilkan
        // hasil pencarian -> kembali ke semua data.
        if (input.value.trim() === '' && PENCARIAN_AWAL.trim() !== '') {

            tutupSaran();

            jalankanReset();

            return;
        }

        tampilkanSaran();
    });

    input.addEventListener('focus', function () {

        if (input.value.trim().length >= MIN_HURUF) {
            tampilkanSaran();
        }
    });

    input.addEventListener('keydown', function (event) {

        const terbuka = kotakSaran.classList.contains('show') && hasilSaran.length > 0;

        if (event.key === 'ArrowDown' && terbuka) {

            event.preventDefault();

            indeksAktif = (indeksAktif + 1) % hasilSaran.length;
            tandaiAktif();

        } else if (event.key === 'ArrowUp' && terbuka) {

            event.preventDefault();

            indeksAktif = (indeksAktif - 1 + hasilSaran.length) % hasilSaran.length;
            tandaiAktif();

        } else if (event.key === 'Enter' && terbuka && indeksAktif >= 0) {

            event.preventDefault();

            pilihSaran(hasilSaran[indeksAktif]);

        } else if (event.key === 'Escape') {

            tutupSaran();
        }
    });

    // mousedown (bukan click) supaya terjadi sebelum input kehilangan fokus.
    kotakSaran.addEventListener('mousedown', function (event) {

        const el = event.target.closest('.laporan-suggest-item');

        if (!el) return;

        event.preventDefault();

        const item = hasilSaran[parseInt(el.dataset.i, 10)];

        if (item) {
            pilihSaran(item);
        }
    });

    document.addEventListener('click', function (event) {

        if (!event.target.closest('.laporan-search-box')) {
            tutupSaran();
        }
    });

});

</script>


{{-- =========================================================
     CHART.JS
========================================================= --}}

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>

document.addEventListener('DOMContentLoaded', function () {

    const canvas = document.getElementById('grafikRealisasi');

    if (!canvas) return;

    if (typeof Chart === 'undefined') {
        console.error('Chart.js belum tersedia.');
        return;
    }

    let labels = @json($chartLabels ?? []);
    let pagu = @json($chartPagu ?? []);
    let realisasi = @json($chartRealisasi ?? []);

    if (!Array.isArray(labels)) labels = [];
    if (!Array.isArray(pagu)) pagu = [];
    if (!Array.isArray(realisasi)) realisasi = [];

    pagu = pagu.map(function (value) { return Number(value) || 0; });
    realisasi = realisasi.map(function (value) { return Number(value) || 0; });

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                { label: 'Pagu Diajukan', data: pagu, backgroundColor: '#20d9c5', borderRadius: 5, borderSkipped: false },
                { label: 'Realisasi', data: realisasi, backgroundColor: '#20e64d', borderRadius: 5, borderSkipped: false }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function (context) {
                            const value = Number(context.raw || 0);
                            return context.dataset.label + ': Rp ' + value.toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#555', font: { size: 10 }, maxRotation: 45, minRotation: 0 } },
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0,0,0,.06)' },
                    ticks: {
                        color: '#555',
                        font: { size: 10 },
                        callback: function (value) {
                            const number = Number(value);
                            if (number >= 1000000000) return 'Rp ' + (number / 1000000000).toFixed(1) + ' M';
                            if (number >= 1000000) return 'Rp ' + (number / 1000000).toFixed(0) + ' Jt';
                            if (number >= 1000) return 'Rp ' + (number / 1000).toFixed(0) + ' Rb';
                            return 'Rp ' + number;
                        }
                    }
                }
            }
        }
    });

});

</script>

@endsection