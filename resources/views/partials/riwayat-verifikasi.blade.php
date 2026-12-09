{{--
    =========================================================
    RIWAYAT VERIFIKASI - PARTIAL
    =========================================================
    Dipakai oleh:
    - LaporanController method riwayat (admin)
    - User\LaporanController method riwayat (user)

    Menampilkan riwayat verifikasi SPJ. Isinya hanya perubahan
    status yang benar-benar tercatat di tabel spj_riwayats; tidak
    ada langkah atau label yang ditambahkan oleh tampilan ini.

    Dari halaman Laporan (admin), riwayat dibuka per SPJ lewat
    parameter spj, jadi hanya riwayat SPJ itu yang tampil. Kalau
    dibuka tanpa parameter, riwayat semua SPJ di kegiatan tampil
    dan tiap baris diberi label kode SPJ.

    Kolom "catatan" bisa multi-baris (mis. ringkasan "Yang perlu
    direvisi"). Teks catatan dirakit jadi satu string HTML di blok
    PHP (tiap baris di-escape dengan e()) lalu dicetak sekali,
    supaya tidak ada spasi liar dari struktur template.

    CATATAN: jangan menulis karakter "at" diikuti nama direktif
    di dalam komentar Blade, karena Blade tetap mengompilasinya
    dan bisa menyebabkan error "Malformed foreach statement".
--}}

<style>

    .rv-history-item {
        border-left: 3px solid #0d9fe8;
        padding: 8px 0 8px 14px;
        margin-bottom: 12px;
    }

    .rv-history-status {
        font-weight: 700;
        font-size: 12px;
        color: #212529;
    }

    .rv-history-meta {
        color: #8a8f98;
        font-size: 11px;
        margin-top: 2px;
    }

    .rv-history-kode {
        display: inline-block;
        background: #eef6fd;
        color: #0877af;
        font-size: 10px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 10px;
        margin-left: 6px;
    }

    .rv-history-catatan {
        margin-top: 4px;
        font-size: 12px;
        color: #444;
        line-height: 1.5;
    }

    .rv-history-catatan .rv-catatan-judul {
        font-weight: 700;
        color: #212529;
    }

    .rv-history-catatan .rv-catatan-poin {
        display: block;
        margin-left: 4px;
    }

    .rv-empty {
        text-align: center;
        padding: 30px 10px;
        color: #8a8f98;
    }

    .rv-empty i {
        display: block;
        font-size: 30px;
        margin-bottom: 8px;
    }

</style>

@forelse($riwayats as $riwayat)

    <div class="rv-history-item">

        <div class="rv-history-status">

            {{ ucfirst($riwayat->status_sebelum ?? 'baru') }}
            →
            {{ ucfirst($riwayat->status_sesudah) }}

            @if(optional($riwayat->spj)->kode_spj)
                <span class="rv-history-kode">
                    {{ $riwayat->spj->kode_spj }}
                </span>
            @endif

        </div>

        <div class="rv-history-meta">
            {{ optional($riwayat->user)->name ?? 'Sistem' }}
            •
            {{ optional($riwayat->created_at)->format('d-m-Y H:i') }}
        </div>

        @if($riwayat->catatan)

            @php
                $barisCatatan = preg_split('/\r\n|\r|\n/', $riwayat->catatan);
                $potongan = [];

                foreach ($barisCatatan as $baris) {
                    $barisTrim = trim($baris);

                    if ($barisTrim === '') {
                        continue;
                    }

                    if (substr($barisTrim, 0, 2) === '- ') {
                        $potongan[] = '<span class="rv-catatan-poin">'
                            . e($barisTrim)
                            . '</span>';
                    } elseif (substr($barisTrim, -1) === ':') {
                        $potongan[] = '<span class="rv-catatan-judul">'
                            . e($barisTrim)
                            . '</span>';
                    } else {
                        $potongan[] = e($barisTrim);
                    }
                }

                $catatanHtml = implode('<br>', $potongan);
            @endphp

            <div class="rv-history-catatan">{!! $catatanHtml !!}</div>

        @endif

    </div>

@empty

    <div class="rv-empty">
        <i class="fa fa-folder-open"></i>
        Belum ada riwayat verifikasi.
    </div>

@endforelse