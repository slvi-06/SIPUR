<?php

namespace App\Http\Controllers;

use App\Models\Rab;
use App\Models\Spj;
use App\Models\SubKegiatan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SpjLsController extends Controller
{
    /**
     * Admin / super admin: SPJ LS semua bagian.
     */
    public function index(Request $request)
    {
        abort_unless($request->user()?->isAdminOrAbove(), 403);

        return $this->tampilkan($request, null, route('admin.spj.ls'), 'SPJ Tahap SPM-LS');
    }

    /**
     * User: hanya SPJ LS bagiannya sendiri.
     * bagian_id SELALU diambil dari akun yang login, bukan dari URL.
     */
    public function indexUser(Request $request)
    {
        abort_unless($request->user()?->role === 'user', 403);

        $bagianId = (int) $request->user()->bagian_id;

        abort_unless(
            $bagianId > 0,
            403,
            'Akun Anda belum terhubung ke Bagian manapun. Hubungi admin.'
        );

        return $this->tampilkan($request, $bagianId, route('user.spj.ls'), 'SPJ LS Bagian Saya');
    }

    /**
     * Daftar SPJ LS (Langsung) tahap SPM-LS (status cair), dikelompokkan per bagian
     * dan bisa difilter per tanggal / bulan.
     *
     * $bagianId = null  -> semua bagian (admin)
     * $bagianId = angka -> hanya bagian itu (user)
     */
    private function tampilkan(Request $request, ?int $bagianId, string $routeFilter, string $judul)
    {
        $adminView = $bagianId === null;

        $input = $request->validate([
            'dari_tanggal'   => ['nullable', 'date_format:Y-m-d'],
            'sampai_tanggal' => ['nullable', 'date_format:Y-m-d'],
            'mode'           => ['nullable', 'in:tanggal,bulan'],
        ]);

        $dari        = $input['dari_tanggal'] ?? null;
        $sampai      = $input['sampai_tanggal'] ?? $dari;
        $dari        = $dari ?? $sampai;
        $filterAktif = $dari !== null;

        if ($filterAktif && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $model = new Spj();
        $kolom = Schema::getColumnListing($model->getTable());

        // Tanpa kolom jenis_spj, SPJ LS tidak bisa dibedakan dari GU.
        $kolomJenisAda = in_array('jenis_spj', $kolom, true);
        $kolomTanggal  = 'dicairkan_at';

        // Sama seperti SPMGU: hanya SPJ yang sudah cair.
        $query = Spj::query()->where('status', 'cair');

        if ($kolomJenisAda) {
            $query->where('jenis_spj', 'LS');
        } else {
            $query->whereRaw('1 = 0');
        }

        if ($bagianId !== null) {
            $query->where('bagian_id', $bagianId);
        }

        if ($filterAktif) {
            $query->whereDate($kolomTanggal, '>=', $dari)
                  ->whereDate($kolomTanggal, '<=', $sampai);
        }

        $daftarSpj = $query
            ->orderByDesc($kolomTanggal)
            ->orderByDesc($model->getKeyName())
            ->get();

        $rincian = $this->rincianPerSpj($daftarSpj->modelKeys());

        $baris = $daftarSpj->map(function (Spj $spj) use ($rincian, $kolomTanggal, $adminView) {
            $detail = $rincian[$spj->getKey()] ?? [];

            // Nilai diajukan = jumlah "Realisasi SPJ Periode Ini" seluruh uraian.
            $nilai = collect($detail)->sum(function ($grup) {
                return collect($grup['rows'])->sum('periode');
            });

            $kegiatan = collect($detail)->pluck('nama_kegiatan')
                ->reject(fn ($nama) => $nama === '-')
                ->unique()
                ->implode(', ');

            $status = $spj->status;
            $status = $status instanceof \BackedEnum ? $status->value : (string) $status;
            $kunci  = Str::slug($status) ?: 'tanpa-status';

            $tanggal = $spj->{$kolomTanggal};

            $rekening = trim($spj->penerima_bank . ' ' . $spj->penerima_rekening);

            return [
                'id'             => $spj->getKey(),
                'bagian'         => $this->namaBagian($spj),
                'kode'           => $spj->kode_spj ?: 'SPJ #' . $spj->getKey(),
                'kegiatan'       => $kegiatan ?: '-',
                'penerima'       => $spj->penerima_nama ?: '-',
                'npwp'           => $spj->penerima_npwp ?: '-',
                'rekening'       => $rekening ?: '-',
                'atas_nama'      => $spj->penerima_atas_nama ?: '-',
                'status'         => $kunci,
                'status_label'   => $status !== '' ? Str::headline($status) : 'Tanpa Status',
                'status_kelas'   => $this->kelasStatus($kunci),
                'tanggal'        => $tanggal ? Carbon::parse($tanggal)->format('d-m-Y') : '-',
                'nilai'          => (float) $nilai,
                'nominal_cair'   => (float) ($spj->nominal_cair ?? 0),
                'rincian'        => $detail,
                'url_verifikasi' => $adminView && Route::has('spj.show') ? route('spj.show', $spj->getKey()) : null,
                'url_hapus'      => $adminView && Route::has('admin.spj.hapus') ? route('admin.spj.hapus', $spj->getKey()) : null,
            ];
        });

        $daftarStatus = $baris->groupBy('status')->map(fn ($items) => [
            'label'  => $items->first()['status_label'],
            'jumlah' => $items->count(),
        ]);

        return view('backend.spj.ls', [
            'grouped'       => $baris->groupBy('bagian')->sortKeys(),
            'daftarStatus'  => $daftarStatus,
            'totalNilai'    => $baris->sum('nilai'),
            'filter'        => ['dari' => $dari, 'sampai' => $sampai],
            'filterAktif'   => $filterAktif,
            'kolomJenisAda' => $kolomJenisAda,
            'routeFilter'   => $routeFilter,
            'judul'         => $judul,
            'bolehHapus'    => $adminView,
        ]);
    }

    /**
     * Rincian belanja semua SPJ sekaligus (tidak query per baris).
     */
    private function rincianPerSpj(array $idSpj): array
    {
        if ($idSpj === []) {
            return [];
        }

        $rabs = Rab::query()
            ->whereIn('spj_id', $idSpj)
            ->with(['details' => fn ($q) => $q->orderBy('id')])
            ->orderBy('id')
            ->get();

        $subMap = SubKegiatan::query()
            ->with('kegiatan')
            ->whereIn('id', $rabs->pluck('sub_kegiatan_id')->filter()->unique()->values())
            ->get()
            ->keyBy('id');

        $hasil = [];

        foreach ($rabs as $rab) {
            $sub = $subMap->get($rab->sub_kegiatan_id);

            $hasil[$rab->spj_id][] = [
                'kode_kegiatan' => $sub?->kegiatan?->kode_rekening ?: '-',
                'nama_kegiatan' => $sub?->kegiatan?->nama_kegiatan ?: '-',
                'kode_sub'      => $sub?->kode ?: '-',
                'nama_sub'      => $sub?->nama ?: '-',
                'rows'          => $rab->details->map(fn ($d) => [
                    'kode'      => $d->kode_rekening ?: '-',
                    'uraian'    => $d->uraian,
                    'anggaran'  => (float) $d->anggaran,
                    'periode'   => (float) $d->jumlah_spj_periode_ini,
                    'akumulasi' => (float) $d->akumulasi_spj_sebelumnya,
                    'sisa'      => (float) $d->sisa_anggaran,
                ])->values()->all(),
            ];
        }

        return $hasil;
    }

    /**
     * Nama bagian bisa tersimpan sebagai teks, relasi di SPJ, atau relasi di user pembuat.
     */
    private function namaBagian(Spj $spj): string
    {
        $sumber = [$spj->bagian];

        if (method_exists($spj, 'user')) {
            $sumber[] = $spj->user?->bagian;
        }

        foreach ($sumber as $bagian) {
            if (is_object($bagian)) {
                $bagian = $bagian->nama ?? $bagian->nama_bagian ?? null;
            }

            if (is_string($bagian) && trim($bagian) !== '') {
                return trim($bagian);
            }
        }

        return 'Tanpa Bagian';
    }

    private function kelasStatus(string $status): string
    {
        return match (true) {
            str_contains($status, 'tolak'), str_contains($status, 'revisi'), str_contains($status, 'perbaik') => 'is-tolak',
            str_contains($status, 'cair'), str_contains($status, 'selesai')                                  => 'is-cair',
            str_contains($status, 'menunggu'), str_contains($status, 'diajukan'), str_contains($status, 'draft') => 'is-tunggu',
            default => '',
        };
    }
}