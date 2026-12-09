{{--
    =========================================================
    PROGRES SPJ - PARTIAL (READ ONLY)
    =========================================================
    Simpan di: resources/views/partials/progres_spj.blade.php

    Dipanggil dari LaporanController::tampilProgresSpj()
    saat popup Laporan dibuka dengan ?mode=progres.

    Variabel:
    - $spj
    - $rabsBySubKegiatan
    - $totalDiajukan
    - $sisaAnggaran

    Tidak ada input / checkbox / tombol aksi. Hanya tampilan.
--}}

@php
    $rabsBySubKegiatan = $rabsBySubKegiatan ?? collect();
    $paguDiajukan      = $totalDiajukan ?? 0;
    $sisaAnggaran      = $sisaAnggaran ?? 0;

    $status = strtolower((string) $spj->status);
    $statusUntukTimeline = $status === 'cair' ? 'spmgu' : $status;
    $selesai = $statusUntukTimeline === 'spmgu';

    $statusOrder  = ['menunggu', 'revisi', 'disetujui', 'spmgu'];
    $statusLabels = [
        'menunggu'  => 'Menunggu',
        'revisi'    => 'Revisi',
        'disetujui' => 'Disetujui',
        'spmgu'     => 'SPMGU',
    ];

    $currentIndex = array_search($statusUntukTimeline, $statusOrder);
    $currentIndex = $currentIndex === false ? 0 : $currentIndex;

    // Tanggal tiap tahap diambil dari riwayat yang benar-benar tercatat.
    $tanggalTahap = [];
    foreach ($statusOrder as $tahap) {
        $r = $spj->riwayats
            ->filter(function ($x) use ($tahap) {
                $s = strtolower((string) $x->status_sesudah);
                return $tahap === 'spmgu' ? in_array($s, ['spmgu', 'cair']) : $s === $tahap;
            })
            ->sortByDesc('created_at')
            ->first();

        $tanggalTahap[$tahap] = $r && $r->created_at
            ? $r->created_at->format('d-m-Y H:i')
            : ($tahap === 'menunggu' && $spj->created_at ? $spj->created_at->format('d-m-Y H:i') : null);
    }

    $banner = [
        'menunggu'  => ['cls' => 'wait', 'text' => 'SPJ sudah diajukan dan sedang menunggu pemeriksaan admin.'],
        'revisi'    => ['cls' => 'rev',  'text' => 'SPJ dikembalikan dan perlu diperbaiki oleh pengaju.'],
        'disetujui' => ['cls' => 'ok',   'text' => 'SPJ sudah disetujui dan menunggu proses SPMGU.'],
        'spmgu'     => ['cls' => 'ok',   'text' => 'SPJ sudah masuk SPMGU. Seluruh proses selesai.'],
    ][$statusUntukTimeline] ?? ['cls' => 'wait', 'text' => '-'];

    $kegiatanGroups = $spj->spjSubKegiatans->groupBy(function ($psk) {
        return optional(optional($psk->subKegiatan)->kegiatan)->id ?? 0;
    });

    $namaKegiatanSubjudul = $spj->spjSubKegiatans
        ->map(function ($p) {
            return optional(optional($p->subKegiatan)->kegiatan)->nama_kegiatan;
        })
        ->filter()
        ->unique()
        ->implode('; ');

    $rp = function ($n) {
        return 'Rp ' . number_format((float) $n, 0, ',', '.');
    };
@endphp

<style>
    .pg-wrap { font-size: 13px; color: #212529; }

    .pg-stage { border-radius: 10px; padding: 14px 18px; margin-bottom: 22px; }
    .pg-stage small { display: block; font-size: 12px; }
    .pg-stage strong { display: block; font-size: 22px; margin: 2px 0; }
    .pg-stage.ok   { background: #e3f6ea; color: #17803d; }
    .pg-stage.wait { background: #fff6e0; color: #8a6d0a; }
    .pg-stage.rev  { background: #ffeae6; color: #b52e16; }

    .pg-timeline { display: flex; justify-content: space-between; position: relative; margin: 10px 10px 28px; }
    .pg-timeline::before { content: ""; position: absolute; left: 6%; right: 6%; top: 21px; height: 2px; background: #d7d7d7; }
    .pg-step { position: relative; z-index: 2; text-align: center; width: 25%; font-size: 13px; font-weight: 700; color: #777; }
    .pg-step small { display: block; font-weight: 400; font-size: 11.5px; color: #8a8f98; margin-top: 2px; min-height: 15px; }
    .pg-circle { width: 44px; height: 44px; border-radius: 50%; margin: 0 auto 8px; display: flex; align-items: center; justify-content: center; background: #9aa0a6; color: #fff; font-weight: 700; font-size: 16px; }
    .pg-step.done .pg-circle { background: #22b35e; }
    .pg-step.active .pg-circle { background: #fff; color: #0d9fe8; border: 3px solid #0d9fe8; }
    .pg-step.revision .pg-circle { background: #e63b12; }

    .pg-title { font-size: 15px; font-weight: 700; border-bottom: 2px solid #0d9fe8; padding-bottom: 8px; margin: 26px 0 15px; }
    .pg-title.first { margin-top: 0; }

    .pg-info td { padding: 4px 0; vertical-align: top; }
    .pg-info .lbl { width: 170px; font-weight: 600; }

    .pg-box { border: 1px solid #e2e6ea; border-radius: 10px; padding: 14px; background: #fafcfd; height: 100%; }
    .pg-box .lbl { font-size: 11px; color: #8a8f98; margin-bottom: 4px; }
    .pg-box .val { font-size: 17px; font-weight: 700; }

    .pg-group { border: 1px solid #e3e8f0; border-radius: 12px; padding: 14px 16px; margin-bottom: 14px; background: #fbfcff; }
    .pg-group:last-child { margin-bottom: 0; }
    .pg-group-title { font-size: 13px; font-weight: 700; }
    .pg-group-kode { font-size: 11.5px; color: #8a94a6; margin-bottom: 10px; }

    .pg-table { width: 100%; border-collapse: collapse; font-size: 12px; }
    .pg-table th { background: #f5f7f9; font-weight: 700; text-align: center; }
    .pg-table th, .pg-table td { border: 1px solid #c9cdd1; padding: 8px; vertical-align: middle; }
    .pg-table .r { text-align: right; }
    .pg-table .c { text-align: center; }

    .pg-badge { display: inline-flex; align-items: center; gap: 5px; border-radius: 12px; padding: 4px 9px; font-size: 10.5px; font-weight: 700; white-space: nowrap; }
    .pg-badge.green  { background: #eaf8ee; color: #188653; }
    .pg-badge.yellow { background: #fff9ec; color: #8a6d0a; }
    .pg-badge.red    { background: #fff1ee; color: #c63d22; }
    .pg-badge.gray   { background: #f1f3f5; color: #777; }
    .pg-hint { display: block; font-size: 10.5px; color: #8a8f98; margin-top: 3px; }

    tr.pg-row-ok   { background: #f5fbf7; }
    tr.pg-row-wait { background: #fffbef; }
    tr.pg-row-bad  { background: #fff5f3; }

    .pg-uraian-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 10px; }
    .pg-uraian-title { font-size: 13px; font-weight: 700; }
    .pg-uraian-kode { font-size: 11.5px; color: #8a94a6; margin-left: 8px; }

    .pg-note { background: #f7f7f7; border: 1px solid #ddd; border-radius: 8px; padding: 12px; font-size: 13px; }
    .pg-note-muted { color: #8a8f98; }

    .pg-catatan { border-top: 1px dashed #e3e8f0; padding-top: 12px; margin-top: 12px; }
    .pg-catatan-label { font-size: 12px; font-weight: 700; color: #59636e; text-transform: uppercase; letter-spacing: .02em; margin-bottom: 6px; }

    .pg-info-box { border-radius: 10px; padding: 14px 16px; font-size: 13px; margin-top: 18px; }
    .pg-info-box.ok  { background: #edf9f3; border: 1px solid #d4f0e1; color: #19734d; }
    .pg-info-box.rev { background: #fff0ed; border: 1px solid #f3cfc6; color: #b52e16; }
    .pg-info-box strong { display: block; margin-bottom: 3px; }

    .pg-history { border-left: 3px solid #0d9fe8; padding: 8px 0 8px 14px; margin-bottom: 12px; }
    .pg-history-status { font-weight: 700; font-size: 12px; }
    .pg-history-meta { color: #8a8f98; font-size: 11px; margin-top: 2px; }
    .pg-history-catatan { margin-top: 4px; font-size: 12px; color: #444; line-height: 1.5; }
    .pg-history-catatan .judul { font-weight: 700; color: #212529; }
    .pg-history-catatan .poin { display: block; margin-left: 4px; }

    @media (max-width: 768px) {
        .pg-step { font-size: 11px; }
        .pg-circle { width: 36px; height: 36px; }
        .pg-timeline::before { top: 17px; }
        .pg-info .lbl { width: 120px; }
    }
</style>

<div class="pg-wrap">

    {{-- Dibaca JS halaman Laporan untuk mengisi subjudul popup --}}
    <div hidden data-subjudul="{{ ($spj->kode_spj ?: ('SPJ #' . $spj->id)) . ' — ' . ($namaKegiatanSubjudul !== '' ? $namaKegiatanSubjudul : 'Tanpa kegiatan') }}"></div>


    {{-- ================= TAHAP SAAT INI ================= --}}
    <div class="pg-stage {{ $banner['cls'] }}">
        <small>Tahap saat ini</small>
        <strong>{{ $statusLabels[$statusUntukTimeline] ?? ucfirst($status) }}</strong>
        <small>{{ $banner['text'] }}</small>
    </div>


    {{-- ================= PERJALANAN SPJ ================= --}}
    <div class="pg-title first">Perjalanan SPJ</div>

    <div class="pg-timeline">
        @foreach($statusOrder as $i => $item)
            @php
                $isDone   = $selesai || $i < $currentIndex;
                $isActive = !$selesai && $i === $currentIndex;
                $cls = $isDone ? 'done' : ($isActive ? ($item === 'revisi' ? 'revision' : 'active') : '');
            @endphp

            <div class="pg-step {{ $cls }}">
                <div class="pg-circle">
                    @if($isDone)
                        <i class="fa fa-check"></i>
                    @else
                        {{ $i + 1 }}
                    @endif
                </div>
                {{ $statusLabels[$item] }}
                <small>{{ $tanggalTahap[$item] ?? '' }}</small>
            </div>
        @endforeach
    </div>


    {{-- ================= A. INFORMASI SPJ ================= --}}
    <div class="pg-title">A. Informasi SPJ</div>

    <table class="pg-info">
        <tr><td class="lbl">ID SPJ</td><td>: {{ $spj->kode_spj ?? '-' }}</td></tr>
        <tr><td class="lbl">Tanggal Pengajuan</td><td>: {{ optional($spj->tanggal_pengajuan)->format('d-m-Y') ?? '-' }}</td></tr>
        <tr><td class="lbl">Pengaju</td><td>: {{ optional($spj->user)->name ?? '-' }}</td></tr>
        <tr><td class="lbl">Bagian</td><td>: {{ $spj->bagian ?? '-' }}</td></tr>
    </table>

    @if($status === 'disetujui')
        @php
            $riwayatDisetujui = $spj->riwayats->where('status_sesudah', 'disetujui')->sortByDesc('created_at')->first();
        @endphp
        <div class="pg-info-box ok">
            <strong><i class="fa fa-hourglass-half me-1"></i> SPJ sudah disetujui dan menunggu SPMGU.</strong>
            Disetujui oleh {{ optional(optional($riwayatDisetujui)->user)->name ?? '-' }}
            pada {{ optional(optional($riwayatDisetujui)->created_at)->format('d-m-Y') ?? '-' }}
        </div>
    @elseif($selesai)
        <div class="pg-info-box ok">
            <strong><i class="fa fa-coins me-1"></i> SPJ sudah direalisasikan melalui SPMGU.</strong>
            @if(!empty($spj->nominal_cair))
                Nominal: {{ $rp($spj->nominal_cair) }}
            @endif
            @if(!empty($spj->tanggal_cair))
                &nbsp;•&nbsp; Tanggal:
                {{ \Illuminate\Support\Carbon::parse($spj->tanggal_cair)->format('d-m-Y') }}
            @endif
        </div>
    @elseif($status === 'revisi')
        <div class="pg-info-box rev">
            <strong><i class="fa fa-exclamation-triangle me-1"></i> SPJ sedang dalam perbaikan.</strong>
            Dokumen berwarna merah masih perlu diperbaiki oleh pengaju. Lihat Catatan Admin di Bagian D.
        </div>
    @endif


    {{-- ================= B. INFORMASI ANGGARAN ================= --}}
    <div class="pg-title">B. Informasi Anggaran</div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="pg-box">
                <div class="lbl">Total Pagu Diajukan</div>
                <div class="val">{{ $rp($paguDiajukan) }}</div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="pg-box">
                <div class="lbl">Sisa Anggaran</div>
                <div class="val">{{ $rp($sisaAnggaran) }}</div>
            </div>
        </div>
    </div>


    {{-- ================= C. KEGIATAN & SUB KEGIATAN ================= --}}
    <div class="pg-title">C. Kegiatan &amp; Sub Kegiatan yang Diajukan</div>

    @forelse($kegiatanGroups as $rows)

        @php $kegiatanContoh = optional($rows->first()->subKegiatan)->kegiatan; @endphp

        <div class="pg-group">

            <div class="pg-group-title">{{ optional($kegiatanContoh)->nama_kegiatan ?? '-' }}</div>
            <div class="pg-group-kode">Kode Rekening: {{ optional($kegiatanContoh)->kode_rekening ?? '-' }}</div>

            <div class="table-responsive">
                <table class="pg-table">
                    <thead>
                        <tr>
                            <th width="45">No</th>
                            <th>Kode Sub Kegiatan</th>
                            <th>Nama Sub Kegiatan</th>
                            <th width="170">Pagu Diajukan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $psk)
                            @php
                                $sub = $psk->subKegiatan;

                                $rabDetails = ($rabsBySubKegiatan->get(optional($sub)->id) ?? collect())
                                    ->flatMap(function ($rab) { return $rab->details ?? collect(); });
                            @endphp

                            <tr>
                                <td class="c">{{ $loop->iteration }}</td>
                                <td>{{ optional($sub)->kode_sub_kegiatan ?? optional($sub)->kode ?? '-' }}</td>
                                <td>{{ optional($sub)->nama_sub_kegiatan ?? optional($sub)->nama ?? '-' }}</td>
                                <td class="r">{{ $rp($psk->anggaran_diajukan ?? 0) }}</td>
                            </tr>

                            @if($rabDetails->isNotEmpty())
                                <tr>
                                    <td colspan="4" style="padding:0 0 12px 0; border-top:0;">
                                        <div class="table-responsive" style="margin:0 12px;">
                                            <table class="pg-table" style="margin-bottom:0;">
                                                <thead>
                                                    <tr>
                                                        <th>Kode Rekening</th>
                                                        <th>Uraian</th>
                                                        <th>Anggaran</th>
                                                        <th>Realisasi SPJ Sebelumnya</th>
                                                        <th>Realisasi SPJ Periode Ini</th>
                                                        <th>Sisa Anggaran</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($rabDetails as $detail)
                                                        <tr>
                                                            <td>{{ $detail->kode_rekening ?? '-' }}</td>
                                                            <td>{{ $detail->uraian ?? '-' }}</td>
                                                            <td class="r">{{ $rp($detail->anggaran ?? $detail->jumlah ?? 0) }}</td>
                                                            <td class="r">{{ $rp($detail->akumulasi_spj_sebelumnya ?? 0) }}</td>
                                                            <td class="r">{{ $rp($detail->jumlah_spj_periode_ini ?? 0) }}</td>
                                                            <td class="r">{{ $rp($detail->sisa_anggaran ?? 0) }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>

        </div>

    @empty
        <div class="pg-note">Belum ada Kegiatan/Sub Kegiatan pada SPJ ini.</div>
    @endforelse


    {{-- ================= D. KELENGKAPAN DOKUMEN & CATATAN ADMIN ================= --}}
    <div class="pg-title">D. Kelengkapan Dokumen &amp; Catatan Admin</div>

    @php $adaBarisUraian = false; @endphp

    @foreach($kegiatanGroups as $rowsDok)
        @foreach($rowsDok as $pskDok)
            @php
                $rabDetailsDok = ($rabsBySubKegiatan->get(optional($pskDok->subKegiatan)->id) ?? collect())
                    ->flatMap(function ($rab) { return $rab->details ?? collect(); });
            @endphp

            @foreach($rabDetailsDok as $detailDok)
                @php
                    $adaBarisUraian = true;

                    $itemsSemua = $detailDok->dokumenItems ?? collect();
                    $itemsAda   = $itemsSemua->where('ada', true)->values();

                    $jumlahDiterima = $itemsAda->where('diverifikasi', true)->count();
                    $jumlahAda      = $itemsAda->count();

                    $badgeUraian = ($jumlahAda > 0 && $jumlahDiterima === $jumlahAda)
                        ? 'green'
                        : ($jumlahDiterima > 0 ? 'yellow' : ($status === 'revisi' ? 'red' : 'gray'));
                @endphp

                <div class="pg-group">

                    <div class="pg-uraian-head">
                        <div>
                            <span class="pg-uraian-title">{{ $detailDok->uraian ?? '-' }}</span>
                            @if($detailDok->kode_rekening)
                                <span class="pg-uraian-kode">{{ $detailDok->kode_rekening }}</span>
                            @endif
                        </div>

                        <span class="pg-badge {{ $badgeUraian }}">
                            {{ $jumlahDiterima }}/{{ $jumlahAda }} Diterima
                        </span>
                    </div>

                    @if($itemsAda->isNotEmpty())
                        <div class="table-responsive">
                            <table class="pg-table mb-0">
                                <thead>
                                    <tr>
                                        <th width="45">No</th>
                                        <th>Dokumen</th>
                                        <th width="90">Ada</th>
                                        <th>Catatan</th>
                                        <th width="190">Status Dokumen</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($itemsAda as $di)
                                        @php
                                            $dokStatus = $di->diverifikasi
                                                ? 'green'
                                                : (!empty($di->dikonfirmasi_pengaju_at) ? 'yellow' : 'red');

                                            $rowCls = $dokStatus === 'green'
                                                ? 'pg-row-ok'
                                                : ($dokStatus === 'yellow'
                                                    ? 'pg-row-wait'
                                                    : ($status === 'revisi' ? 'pg-row-bad' : ''));
                                        @endphp

                                        <tr class="{{ $rowCls }}">
                                            <td class="c">{{ $loop->iteration }}</td>

                                            <td>
                                                {{ optional($di->masterDokumen)->nama ?? '-' }}
                                                @if((int) $di->jumlah > 1)
                                                    <span class="text-muted">(x{{ $di->jumlah }})</span>
                                                @endif
                                            </td>

                                            <td class="c">
                                                <span class="pg-badge green"><i class="fa fa-check-circle"></i> Ada</span>
                                            </td>

                                            <td>{{ $di->catatan ?: '-' }}</td>

                                            <td class="c">
                                                @if($dokStatus === 'green')
                                                    <span class="pg-badge green">
                                                        <i class="fa fa-check-circle"></i> Diterima
                                                    </span>
                                                    @if($di->diverifikasi_at)
                                                        <span class="pg-hint">{{ $di->diverifikasi_at->format('d-m-Y') }}</span>
                                                    @endif

                                                @elseif($dokStatus === 'yellow')
                                                    <span class="pg-badge yellow">
                                                        <i class="fa fa-hourglass-half"></i> Menunggu Diterima
                                                    </span>
                                                    <span class="pg-hint">
                                                        Dikonfirmasi {{ $di->dikonfirmasi_pengaju_at->format('d-m-Y') }}
                                                    </span>

                                                @elseif($status === 'revisi')
                                                    <span class="pg-badge red">
                                                        <i class="fa fa-times-circle"></i> Perlu Diperbaiki
                                                    </span>

                                                @else
                                                    <span class="pg-badge gray">
                                                        <i class="fa fa-clock"></i> Belum Diperiksa
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="pg-note">Belum ada dokumen yang dicentang oleh pengaju untuk baris ini.</div>
                    @endif

                    <div class="pg-catatan">
                        <div class="pg-catatan-label">Catatan Admin</div>

                        <div class="pg-note">
                            @if($detailDok->correction_note)
                                {{ $detailDok->correction_note }}

                                @if($detailDok->corrected_at)
                                    <span class="pg-hint">
                                        Oleh {{ optional($detailDok->correctedBy)->name ?? 'Admin' }}
                                        pada {{ $detailDok->corrected_at->format('d-m-Y') }}
                                    </span>
                                @endif
                            @else
                                <span class="pg-note-muted">Belum ada catatan untuk uraian ini.</span>
                            @endif
                        </div>
                    </div>

                </div>
            @endforeach
        @endforeach
    @endforeach

    @unless($adaBarisUraian)
        <div class="pg-note">Belum ada Uraian Belanja pada SPJ ini.</div>
    @endunless


    {{-- ================= E. RIWAYAT PROGRES ================= --}}
    <div class="pg-title">E. Riwayat Progres</div>

    @forelse($spj->riwayats->sortBy('created_at') as $riwayat)

        <div class="pg-history">

            <div class="pg-history-status">
                {{ ucfirst($riwayat->status_sebelum ?? 'baru') }}
                →
                {{ ucfirst($riwayat->status_sesudah) }}
            </div>

            <div class="pg-history-meta">
                {{ optional($riwayat->user)->name ?? 'Sistem' }}
                •
                {{ optional($riwayat->created_at)->format('d-m-Y H:i') }}
            </div>

            @if($riwayat->catatan)
                @php
                    $potongan = [];

                    foreach (preg_split('/\r\n|\r|\n/', $riwayat->catatan) as $baris) {
                        $b = trim($baris);

                        if ($b === '') {
                            continue;
                        }

                        if (substr($b, 0, 2) === '- ') {
                            $potongan[] = '<span class="poin">' . e($b) . '</span>';
                        } elseif (substr($b, -1) === ':') {
                            $potongan[] = '<span class="judul">' . e($b) . '</span>';
                        } else {
                            $potongan[] = e($b);
                        }
                    }

                    $catatanHtml = implode('<br>', $potongan);
                @endphp

                <div class="pg-history-catatan">{!! $catatanHtml !!}</div>
            @endif

        </div>

    @empty
        <div class="text-muted small">Belum ada riwayat progres.</div>
    @endforelse

</div>