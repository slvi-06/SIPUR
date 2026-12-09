<?php

namespace App\Traits;

use App\Models\Kegiatan;
use App\Models\Spj;
use App\Models\SpjRiwayat;
use App\Models\SpjSubKegiatan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Data popup "Progres SPJ" dan "Riwayat Revisi" di halaman Laporan
 * (admin dan user). Dipakai oleh LaporanController dan User\LaporanController.
 *
 * - Riwayat Revisi : HANYA riwayat SPJ yang diklik.
 * - Progres SPJ    : HANYA SPJ yang diklik.
 *
 * Pilih isi popup lewat query string ?mode=progres atau ?mode=riwayat
 * (contoh: .../riwayat?spj=100&mode=riwayat). Tanpa mode, keduanya tampil.
 *
 * Nama view dicari otomatis di:
 *   partials/riwayat_spj.blade.php
 *   SPJ/riwayat-spj.blade.php
 *   spj/riwayat-spj.blade.php
 */
trait RiwayatSpjTrait
{
    protected function tampilPopupRiwayat(Kegiatan $kegiatan, ?int $bagianId, int $spjDipilih)
    {
        try {
            $data = $this->dataPopupRiwayat($kegiatan, $bagianId, $spjDipilih);

            $mode = request()->query('mode');
            $data['mode'] = in_array($mode, ['progres', 'riwayat'], true) ? $mode : null;

            return response(view($this->rvNamaView(), $data)->render());

        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;

        } catch (\Throwable $e) {
            report($e);

            $pesan = $this->rvTampilkanGalat()
                ? e(class_basename($e) . ': ' . $e->getMessage())
                  . '<br><small>' . e(basename($e->getFile()) . ' baris ' . $e->getLine()) . '</small>'
                : 'Terjadi kesalahan pada server.';

            return response(
                '<div class="rv-galat text-danger small" style="word-break:break-word">' . $pesan . '</div>',
                500
            );
        }
    }

    // Ubah jadi false kalau popup sudah jalan normal.
    protected function rvTampilkanGalat(): bool
    {
        return true;
    }

    protected function rvNamaView(): string
    {
        foreach (['partials.riwayat_spj', 'SPJ.riwayat-spj', 'spj.riwayat-spj'] as $nama) {
            if (view()->exists($nama)) {
                return $nama;
            }
        }

        return 'partials.riwayat_spj';
    }

    protected function dataPopupRiwayat(Kegiatan $kegiatan, ?int $bagianId, int $spjDipilih): array
    {
        // Pastikan SPJ yang diklik memang milik Kegiatan ini (dan Bagian user).
        $boleh = SpjSubKegiatan::where('spj_id', $spjDipilih)
            ->whereHas('subKegiatan', function ($q) use ($kegiatan, $bagianId) {
                $q->where('kegiatan_id', $kegiatan->id);

                if ($bagianId) {
                    $q->where('bagian_id', $bagianId);
                }
            })
            ->exists();

        abort_unless($boleh, 404);

        $spjIni = Spj::findOrFail($spjDipilih);

        // Riwayat HANYA milik SPJ ini.
        $daftar = SpjRiwayat::where('spj_id', $spjDipilih)
            ->with('user')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->values();

        /* ---------------- RIWAYAT REVISI ---------------- */

        $items = [];

        foreach ($daftar as $i => $r) {

            if (!$this->rvAdalahRevisi($r)) {
                continue;
            }

            // Lama perbaikan = dari revisi sampai pengaju kirim ulang.
            $selesai = null;

            foreach ($daftar->slice($i + 1) as $berikut) {
                if ($this->rvTahap($this->rvStatusTeks($berikut)) === 'menunggu') {
                    $selesai = $berikut->created_at;
                    break;
                }
            }

            $catatanMentah = (string) ($this->rvAtribut($r, [
                'catatan', 'keterangan', 'alasan', 'pesan',
            ]) ?? '-');

            $uraian = $this->rvUraikanCatatan($catatanMentah);

            $item = [
                'tanggal' => $r->created_at ? $r->created_at->format('d-m-Y') : '-',
                'bagian'  => (string) ($this->rvAtribut($r, [
                    'bagian', 'bagian_revisi', 'nama_dokumen', 'dokumen', 'uraian', 'judul',
                ]) ?? '-'),
                'alasan'  => $uraian['umum'] !== '' ? $uraian['umum'] : $catatanMentah,
                'rincian' => $uraian['rincian'],
                'lama'    => $this->rvDurasi($r->created_at, $selesai),
                '_ts'     => $r->created_at ? $r->created_at->timestamp : 0,
            ];

            $kategori = $this->rvKategori($r);

            if ($kategori !== null) {
                $item['kategori'] = $kategori;
            }

            $items[] = $item;
        }

        // Terbaru dulu.
        usort($items, function ($a, $b) {
            return $b['_ts'] <=> $a['_ts'];
        });

        foreach ($items as &$item) {
            unset($item['_ts']);
        }
        unset($item);

        /* ---------------- PROGRES ---------------- */

        $log = [];

        foreach ($daftar as $r) {
            $tahap = $this->rvTahap($this->rvStatusTeks($r));

            if ($tahap && $r->created_at) {
                $log[$tahap] = $r->created_at->format('d-m-Y H:i');
            }
        }

        if (empty($log['menunggu'])) {
            $awal = $spjIni->tanggal_pengajuan ?? $spjIni->created_at;

            if ($awal) {
                $log['menunggu'] = \Carbon\Carbon::parse($awal)->format('d-m-Y H:i');
            }
        }

        return [
            'riwayat'      => $items,
            'spjIni'       => $this->rvLabelSpj($spjIni),
            'namaKegiatan' => $kegiatan->nama_kegiatan,
            'tahap'        => $spjIni->status,
            'logTahap'     => $log,
        ];
    }

    /* =========================================================
       HELPER (awalan rv supaya tidak bentrok dengan controller)
    ========================================================= */

    protected function rvLabelSpj(Spj $spj): string
    {
        return $spj->kode_spj ?: ('SPJ #' . $spj->id);
    }

    protected function rvAtribut(Model $model, array $namaKolom)
    {
        $atribut = $model->getAttributes();

        foreach ($namaKolom as $nama) {

            if (!array_key_exists($nama, $atribut)) {
                continue;
            }

            $nilai = $model->getAttribute($nama);

            if ($nilai !== null && $nilai !== '') {
                return $nilai;
            }
        }

        return null;
    }

    protected function rvStatusTeks(Model $r): string
    {
        return mb_strtolower(trim((string) $this->rvAtribut($r, [
            'status_sesudah', 'status', 'aksi', 'tahap', 'jenis', 'tipe',
        ])));
    }

    protected function rvAdalahRevisi(Model $r): bool
    {
        $teks = $this->rvStatusTeks($r);

        if ($teks === '') {
            $teks = mb_strtolower((string) $this->rvAtribut($r, [
                'catatan', 'keterangan', 'alasan', 'pesan',
            ]));
        }

        return Str::contains($teks, 'revisi') || Str::contains($teks, 'tolak');
    }

    protected function rvTahap(string $teks): ?string
    {
        if ($teks === '') return null;

        if (Str::contains($teks, ['spmgu', 'cair', 'turun'])) return 'spmgu';
        if (Str::contains($teks, ['setuju', 'approve', 'verified'])) return 'disetujui';
        if (Str::contains($teks, ['revisi', 'tolak', 'perbaik'])) return 'revisi';
        if (Str::contains($teks, ['menunggu', 'pending', 'diajukan', 'kirim'])) return 'menunggu';

        return null;
    }

    /**
     * Pisahkan catatan admin menjadi: kalimat umum + rincian per bagian.
     *
     * Contoh catatan:
     *   SPJ dikembalikan untuk revisi. Kode SPJ diisi: "SPJ-07". Yang perlu direvisi:
     *   - Belanja Alat/Bahan untuk Kegiatan Kantor- Bahan Cetak
     *   - dokumen belum terverifikasi: Nota / Bukti Pembelian (catatan pengaju: foto buram)
     *   - Belanja Perjalanan Dinas Biasa
     *   - dokumen belum terverifikasi: Dokumentasi Kegiatan, Fotocopy
     *
     * Hasil: ['umum' => '...', 'rincian' => [['bagian' => '...', 'alasan' => ['...', '...']]]]
     * Kalau polanya tidak dikenali, rincian kosong (tabel menampilkan catatan apa adanya).
     */
    protected function rvUraikanCatatan(string $teks): array
    {
        $teks   = trim(preg_replace('/\s+/u', ' ', $teks));
        $umum   = $teks;
        $rincian = [];

        $pecah = preg_split('/Yang perlu direvisi\s*:?/iu', $teks, 2);

        if (count($pecah) === 2) {

            $umum = trim($pecah[0]);

            // Pemisah butir = tanda "-" yang didahului spasi / awal teks dan diikuti spasi.
            // "Kantor- Bahan Cetak" tidak terpecah karena tidak ada spasi sebelum "-".
            foreach (preg_split('/(?:^|\s)-\s+/u', trim($pecah[1])) as $token) {

                $token = trim($token);

                if ($token === '') {
                    continue;
                }

                if (preg_match('/^dokumen belum terverifikasi\s*:\s*(.*)$/iu', $token, $m)) {

                    if (empty($rincian)) {
                        continue;
                    }

                    $isi     = trim($m[1]);
                    $pengaju = null;

                    if (preg_match('/\(\s*catatan pengaju\s*:\s*(.*?)\)\s*$/iu', $isi, $mp)) {
                        $pengaju = trim($mp[1]);
                        $isi     = trim(preg_replace('/\(\s*catatan pengaju\s*:.*$/iu', '', $isi));
                    }

                    if ($isi !== '') {
                        $rincian[count($rincian) - 1]['alasan'][] = 'Dokumen belum terverifikasi: ' . $isi;
                    }

                    if ($pengaju) {
                        $rincian[count($rincian) - 1]['alasan'][] = 'Catatan pengaju: ' . $pengaju;
                    }

                    continue;
                }

                // Butir baru (nama bagian), boleh diikuti catatan admin setelah ": ".
                $nama = $token;
                $note = null;

                if (preg_match('/^(.*?)\s*:\s+(.+)$/u', $token, $mb)) {
                    $nama = trim($mb[1]);
                    $note = trim($mb[2]);
                }

                $rincian[] = ['bagian' => $nama, 'alasan' => $note ? [$note] : []];
            }
        }

        $umum = trim(preg_replace('/\s*Kode SPJ diisi\s*:\s*[“"][^”"]*[”"]\.?/u', '', $umum));

        return ['umum' => $umum, 'rincian' => $rincian];
    }

    protected function rvKategori(Model $r): ?array
    {
        $nilai = $this->rvAtribut($r, ['kategori', 'kategori_kesalahan']);

        if ($nilai === null) {
            return null;
        }

        if (is_string($nilai)) {
            $json  = json_decode($nilai, true);
            $nilai = is_array($json) ? $json : preg_split('/[\s,;|]+/', $nilai, -1, PREG_SPLIT_NO_EMPTY);
        }

        return is_array($nilai) ? array_values($nilai) : null;
    }

    protected function rvDurasi($dari, $sampai): string
    {
        if (!$dari || !$sampai) {
            return 'Belum diperbaiki';
        }

        $menit = (int) floor(max(0, $sampai->timestamp - $dari->timestamp) / 60);

        if ($menit < 1) return 'Kurang dari 1 menit';
        if ($menit < 60) return $menit . ' menit';
        if ($menit < 1440) return floor($menit / 60) . ' jam';

        return floor($menit / 1440) . ' hari';
    }
}