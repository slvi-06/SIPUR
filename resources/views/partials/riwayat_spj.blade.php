{{--
=========================================================================
 ISI POPUP: PROGRES SPJ dan RIWAYAT REVISI (per satu SPJ)

 Simpan di: resources/views/partials/riwayat_spj.blade.php
 (atau resources/views/SPJ/riwayat-spj.blade.php, keduanya dikenali trait)

 $mode = 'progres'  -> hanya progres
         'riwayat'  -> hanya tabel riwayat
         null       -> keduanya
=========================================================================
--}}

@php
    $mode = $mode ?? null;

    $kategoriLabel = [
        'dt' => 'Dokumen tidak lengkap',
        'nm' => 'Nominal tidak cocok',
        'ts' => 'Tanda tangan / stempel',
        'fb' => 'Foto buram / tidak terbaca',
    ];

    $tahapUrut = [
        'menunggu'  => 'Menunggu',
        'revisi'    => 'Revisi',
        'disetujui' => 'Disetujui',
        'spmgu'     => 'SPMGU',
    ];

    $tahapInfo = [
        'menunggu'  => 'SPJ sudah dikirim dan menunggu diperiksa admin.',
        'revisi'    => 'Admin meminta perbaikan. Bagian yang ditandai perlu diunggah ulang.',
        'disetujui' => 'SPJ sudah disetujui admin dan menunggu diproses ke SPMGU.',
        'spmgu'     => 'SPJ sudah masuk SPMGU. Seluruh proses selesai.',
    ];

    $normalTahap = function ($nilai) {
        $t = mb_strtolower(trim((string) $nilai));

        if ($t === '') return null;
        if (\Illuminate\Support\Str::contains($t, ['spmgu', 'cair', 'turun']) || $t === 'selesai') return 'spmgu';
        if (\Illuminate\Support\Str::contains($t, ['setuju', 'approve', 'verified', 'valid'])) return 'disetujui';
        if (\Illuminate\Support\Str::contains($t, ['revisi', 'tolak', 'perbaik'])) return 'revisi';
        if (\Illuminate\Support\Str::contains($t, ['menunggu', 'pending', 'diajukan', 'kirim'])) return 'menunggu';

        return null;
    };

    $tebakKategori = function (string $teks) {
        $t = mb_strtolower($teks);
        $k = [];

        if (preg_match('/buram|kabur|blur|tidak terbaca|tak terbaca|terpotong/u', $t)) $k[] = 'fb';
        if (preg_match('/nominal|tidak sesuai|berbeda|selisih/u', $t)) $k[] = 'nm';
        if (preg_match('/tanda tangan|stempel|paraf|ttd/u', $t)) $k[] = 'ts';
        if (preg_match('/lengkap|lampir|unggah|tercantum|belum terverifikasi/u', $t) || empty($k)) $k[] = 'dt';

        return $k;
    };

    /* ---------- Progres ---------- */

    $tahapSekarang = $normalTahap($tahap ?? null);
    $urutKunci     = array_keys($tahapUrut);
    $posisi        = $tahapSekarang ? array_search($tahapSekarang, $urutKunci, true) : false;

    $log = [];
    foreach ((array) ($logTahap ?? []) as $kunci => $nilai) {
        $kunciBaku = $normalTahap($kunci);
        if ($kunciBaku) $log[$kunciBaku] = $nilai;
    }

    /* ---------- Riwayat ---------- */

    $rows = collect($riwayat ?? [])->map(function ($r) use ($kategoriLabel, $tebakKategori) {

        if (!is_array($r)) {
            $r = method_exists($r, 'toArray') ? $r->toArray() : (array) $r;
        }

        $alasan = trim((string) ($r['alasan'] ?? $r['catatan'] ?? ''));

        $kategori = collect($r['kategori'] ?? [])
            ->map(function ($k) { return mb_strtolower(trim((string) $k)); })
            ->filter(function ($k) use ($kategoriLabel) { return isset($kategoriLabel[$k]); })
            ->values()
            ->all();

        if (empty($kategori)) {
            $kategori = $tebakKategori($alasan);
        }

        $rincian = collect($r['rincian'] ?? [])->map(function ($rc) use ($tebakKategori) {
            $baris = array_values(array_filter((array) ($rc['alasan'] ?? [])));

            return [
                'bagian'   => (string) ($rc['bagian'] ?? '-'),
                'alasan'   => $baris,
                'kategori' => $tebakKategori(implode(' ', $baris)),
            ];
        })->values()->all();

        if (!empty($rincian) && empty($r['kategori'])) {
            $kategori = array_values(array_unique(array_merge(...array_column($rincian, 'kategori'))));
        }

        return [
            'rincian'  => $rincian,
            'tanggal'  => (string) ($r['tanggal'] ?? '-'),
            'bagian'   => (string) ($r['bagian'] ?? '-'),
            'kategori' => $kategori,
            'alasan'   => $alasan !== '' ? $alasan : '-',
            'lama'     => (string) ($r['lama'] ?? '-'),
        ];
    })->values();

    $pernahRevisi = $rows->isNotEmpty() || !empty($log['revisi']) || $tahapSekarang === 'revisi';
@endphp


<div class="rv">

    {{-- Subjudul popup (dibaca JS halaman): "SPJ-111111 — Nama Kegiatan" --}}
    <span hidden data-subjudul="{{ ($spjIni ?? '') !== '' ? $spjIni . ' — ' . ($namaKegiatan ?? '') : ($namaKegiatan ?? '') }}"></span>

    {{-- =====================================================
         PROGRES SPJ
    ====================================================== --}}
    @if($mode !== 'riwayat')
    <div class="rv-panel" data-panel="progres">

        @if($posisi === false)

            <div class="rv-kosong">Data progres belum tersedia untuk SPJ ini.</div>

        @else

            <div class="rv-now {{ $tahapSekarang === 'revisi' ? 'rv-now-warn' : '' }}">
                <span class="rv-now-label">Tahap saat ini</span>
                <b>{{ $tahapUrut[$tahapSekarang] }}</b>
                <div>{{ $tahapInfo[$tahapSekarang] }}</div>
            </div>

            <div class="rv-jd">Perjalanan SPJ</div>

            <ol class="rv-steps">
                @foreach($tahapUrut as $kunci => $label)
                    @php
                        $i = array_search($kunci, $urutKunci, true);

                        if ($i < $posisi) {
                            $kelas = 'done';
                        } elseif ($i === $posisi) {
                            $kelas = 'now';
                        } else {
                            $kelas = 'todo';
                        }

                        if ($kunci === 'revisi' && $i < $posisi && !$pernahRevisi) {
                            $kelas = 'skip';
                        }

                        if ($kunci === 'revisi' && $kelas === 'now') {
                            $kelas .= ' warn';
                        }

                        $tercapai = $i <= $posisi ? 'reach' : '';
                        $waktu    = $log[$kunci] ?? null;
                    @endphp

                    <li class="rv-step {{ $kelas }} {{ $tercapai }}">
                        <span class="rv-dot">
                            @if(\Illuminate\Support\Str::startsWith($kelas, 'done'))
                                &#10003;
                            @elseif($kelas === 'skip')
                                &ndash;
                            @else
                                {{ $i + 1 }}
                            @endif
                        </span>
                        <div class="rv-step-text">
                            <b>{{ $label }}</b>
                            <small>
                                @if($kelas === 'skip')
                                    Tidak ada revisi
                                @elseif($waktu)
                                    {{ $waktu }}
                                @elseif(\Illuminate\Support\Str::startsWith($kelas, 'now'))
                                    Sedang berjalan
                                @elseif($kelas === 'todo')
                                    Belum
                                @else
                                    Selesai
                                @endif
                            </small>
                        </div>
                    </li>
                @endforeach
            </ol>

            @if($tahapSekarang === 'revisi' && $rows->isNotEmpty())
                <div class="rv-tip">
                    Bagian yang perlu diperbaiki ada di <b>Riwayat Revisi</b> (menu Aksi).
                </div>
            @endif

        @endif

    </div>
    @endif


    {{-- =====================================================
         RIWAYAT REVISI (hanya SPJ yang diklik)
    ====================================================== --}}
    @if($mode !== 'progres')
    <div class="rv-panel" data-panel="riwayat">

        @if($rows->isEmpty())

            <div class="rv-kosong">Belum ada revisi pada SPJ ini.</div>

        @else

            <div class="rv-scroll">
                <table class="rv-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Bagian yang direvisi</th>
                            <th>Kategori kesalahan</th>
                            <th>Alasan admin</th>
                            <th>Lama perbaikan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $no => $row)
                            @php
                                $rinci = $row['rincian'];
                                $span  = max(1, count($rinci));
                            @endphp

                            @if(empty($rinci))

                                <tr class="rv-row" data-k="{{ implode(' ', $row['kategori']) }}">
                                    <td class="rv-nowrap">{{ $no + 1 }}</td>
                                    <td class="rv-nowrap">{{ $row['tanggal'] }}</td>
                                    <td>{{ $row['bagian'] }}</td>
                                    <td>
                                        @foreach($row['kategori'] as $k)
                                            <span class="rv-ch">{{ $kategoriLabel[$k] }}</span>
                                        @endforeach
                                    </td>
                                    <td>{{ $row['alasan'] }}</td>
                                    <td class="rv-nowrap">{{ $row['lama'] }}</td>
                                </tr>

                            @else

                                @foreach($rinci as $j => $rc)
                                    <tr class="rv-row" data-k="{{ implode(' ', $rc['kategori']) }}">

                                        @if($j === 0)
                                            <td class="rv-nowrap" rowspan="{{ $span }}">{{ $no + 1 }}</td>
                                            <td class="rv-nowrap" rowspan="{{ $span }}">{{ $row['tanggal'] }}</td>
                                        @endif

                                        <td><b>{{ $rc['bagian'] }}</b></td>

                                        <td>
                                            @foreach($rc['kategori'] as $k)
                                                <span class="rv-ch">{{ $kategoriLabel[$k] }}</span>
                                            @endforeach
                                        </td>

                                        <td>
                                            @forelse($rc['alasan'] as $baris)
                                                <div>{{ $baris }}</div>
                                            @empty
                                                -
                                            @endforelse
                                        </td>

                                        @if($j === 0)
                                            <td class="rv-nowrap" rowspan="{{ $span }}">{{ $row['lama'] }}</td>
                                        @endif

                                    </tr>
                                @endforeach

                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="rv-hint">
                Total <b class="rv-count">{{ $rows->count() }}</b> kali direvisi.
            </div>

        @endif

    </div>
    @endif

</div>