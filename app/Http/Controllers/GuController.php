<?php

namespace App\Http\Controllers;

use App\Models\Gu;
use App\Models\GuRiwayat;
use App\Models\Spj;
use App\Models\UangPersediaan;
use App\Models\UpIsiUlang;
use App\Services\UangPersediaanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * GU (Ganti Uang) & Modal Uang Persediaan.
 *
 * Route (routes/web.php, prefix admin., middleware admin):
 *   POST   /admin/gu                  -> store          admin.gu.store
 *   POST   /admin/gu/{gu}/tambah      -> tambah         admin.gu.tambah
 *   PATCH  /admin/gu/{gu}/ajukan      -> ajukan         admin.gu.ajukan
 *   PATCH  /admin/gu/{gu}/sp2d-cair   -> cairkan        admin.gu.cairkan
 *   DELETE /admin/gu/{gu}             -> destroy        admin.gu.destroy
 *   POST   /admin/uang-persediaan     -> simpanModalUp  admin.up.simpan
 *   POST   /admin/uang-persediaan/isi-ulang -> isiUlangUp admin.up.isiulang
 *
 * Field form dari halaman SPJ SPMGU (spmgu.blade.php):
 *   spj_ids[]     : id SPJ yang dicentang
 *   tanggal_cair  : tanggal SP2D cair
 *   nomor_sp2d    : nomor SP2D (WAJIB saat GU ditandai cair)
 *   jumlah_sp2d   : jumlah SP2D yang cair (WAJIB, tidak boleh > total SPJ di GU)
 *   modal         : nominal Modal Awal UP (hanya diisi sekali per tahun)
 *   (isi ulang)   : nomor_sp2d, jumlah_sp2d, tanggal_sp2d  (semuanya WAJIB)
 *
 * Saldo UP (dihitung UangPersediaanService):
 *   saldo = modal - total SPJ di GU yang sudah DIAJUKAN
 *           + total jumlah_sp2d GU yang sudah cair
 *           + total Isi Ulang Kas UP (tabel up_isi_ulangs).
 * - Mengajukan GU mengurangi saldo; ditolak kalau saldo tidak cukup.
 * - Saldo bertambah lewat: (1) nomor SP2D + jumlah saat GU ditandai cair,
 *   (2) tombol Isi Ulang Kas UP (wajib nomor SP2D + jumlah).
 *
 * Setiap aksi dicatat ke tabel gu_riwayats (siapa, kapan, jumlah SPJ, nominal).
 */
class GuController extends Controller
{
    /* ------------------------------------------------------------------
       MODAL AWAL UANG PERSEDIAAN
    ------------------------------------------------------------------ */

    public function simpanModalUp(Request $request)
    {
        /* terima "50000000", "50.000.000", atau "Rp 50.000.000" */
        $bersih = preg_replace('/[^0-9]/', '', (string) $request->input('modal'));

        $request->merge(['modal' => $bersih === '' ? null : $bersih]);

        $request->validate(
            ['modal' => ['required', 'numeric', 'min:0']],
            [
                'modal.required' => 'Nominal modal awal UP wajib diisi.',
                'modal.numeric'  => 'Nominal modal awal UP harus berupa angka.',
                'modal.min'      => 'Nominal modal awal UP tidak boleh minus.',
            ]
        );

        $tahun = (int) now()->year;

        /* modal awal hanya diisi sekali per tahun. Menambah uang kas lewat Isi Ulang Kas UP. */
        if ((float) (UangPersediaan::where('tahun', $tahun)->value('modal') ?? 0) > 0) {
            return back()->with(
                'error',
                'Modal awal UP tahun ' . $tahun . ' sudah diisi. Untuk menambah kas UP, pakai tombol Isi Ulang Kas UP.'
            );
        }

        UangPersediaan::updateOrCreate(
            ['tahun' => $tahun],
            ['modal' => (float) $request->input('modal')]
        );

        return back()->with(
            'success',
            'Modal awal UP tahun ' . $tahun . ' disimpan: Rp ' . number_format((float) $request->input('modal'), 0, ',', '.')
        );
    }


    /* ------------------------------------------------------------------
       ISI ULANG KAS UP
       Menambah saldo UP. Nomor SP2D, jumlah, dan tanggal WAJIB diisi.
       Setiap isi ulang tersimpan di tabel up_isi_ulangs (jadi riwayat).
    ------------------------------------------------------------------ */

    public function isiUlangUp(Request $request)
    {
        /* jumlah boleh diketik "4000000", "4.000.000", atau "Rp 4.000.000" */
        $bersih = preg_replace('/[^0-9]/', '', (string) $request->input('jumlah_sp2d'));

        $request->merge(['jumlah_sp2d' => $bersih === '' ? null : $bersih]);

        $request->validate(
            [
                'nomor_sp2d'   => ['required', 'string', 'max:100'],
                'jumlah_sp2d'  => ['required', 'numeric', 'min:1'],
                'tanggal_sp2d' => ['required', 'date'],
            ],
            [
                'nomor_sp2d.required'   => 'Nomor SP2D wajib diisi untuk isi ulang kas UP.',
                'nomor_sp2d.max'        => 'Nomor SP2D maksimal 100 karakter.',
                'jumlah_sp2d.required'  => 'Jumlah isi ulang wajib diisi.',
                'jumlah_sp2d.numeric'   => 'Jumlah isi ulang harus berupa angka.',
                'jumlah_sp2d.min'       => 'Jumlah isi ulang harus lebih dari 0.',
                'tanggal_sp2d.required' => 'Tanggal SP2D wajib diisi.',
                'tanggal_sp2d.date'     => 'Tanggal SP2D tidak valid.',
            ]
        );

        $tahun  = (int) now()->year;
        $nomor  = trim((string) $request->input('nomor_sp2d'));
        $jumlah = (float) $request->input('jumlah_sp2d');

        /* kas UP baru ada setelah modal awal diisi */
        if ((float) (UangPersediaan::where('tahun', $tahun)->value('modal') ?? 0) <= 0) {
            return back()->with('error', 'Isi modal awal UP tahun ' . $tahun . ' dulu sebelum isi ulang kas.');
        }

        /* nomor SP2D yang sama tidak boleh dipakai dua kali pada tahun yang sama */
        if (UpIsiUlang::where('tahun', $tahun)->where('nomor_sp2d', $nomor)->exists()) {
            return back()->with('error', 'Nomor SP2D ' . $nomor . ' sudah pernah dipakai untuk isi ulang kas UP tahun ini.');
        }

        UpIsiUlang::create([
            'tahun'        => $tahun,
            'nomor_sp2d'   => $nomor,
            'tanggal_sp2d' => $request->input('tanggal_sp2d'),
            'jumlah'       => $jumlah,
            'user_id'      => auth()->id(),
        ]);

        return back()->with(
            'success',
            'Kas UP diisi ulang Rp ' . number_format($jumlah, 0, ',', '.') . ' (SP2D No. ' . $nomor . '). Saldo UP bertambah.'
        );
    }


    /* ------------------------------------------------------------------
       BUAT GU BARU DARI SPJ YANG DICENTANG
    ------------------------------------------------------------------ */

    public function store(Request $request)
    {
        $ids = $this->idSpj($request);

        if (empty($ids)) {
            return back()->with('error', 'Pilih minimal satu SPJ.');
        }

        $tahun = (int) now()->year;

        $hasil = DB::transaction(function () use ($ids, $tahun) {

            $spjs = $this->spjBolehMasuk($ids);

            if ($spjs->isEmpty()) {
                return null;
            }

            /* nomor urut otomatis per tahun anggaran: GU terakhir + 1 */
            $nomor = (int) Gu::where('tahun', $tahun)->max('nomor_urut') + 1;

            $gu = new Gu();
            $gu->tahun      = $tahun;
            $gu->nomor_urut = $nomor;
            $gu->status     = Gu::STATUS_DRAFT;
            $gu->save();

            Spj::whereIn('id', $spjs->pluck('id'))->update(['gu_id' => $gu->id]);

            $this->catat($gu, 'dibuat', [
                'jumlah_spj' => $spjs->count(),
                'nominal'    => (float) $spjs->sum('nominal_cair'),
            ]);

            return ['gu' => $gu, 'jumlah' => $spjs->count()];
        });

        if ($hasil === null) {
            return back()->with('error', 'SPJ yang dipilih tidak bisa dimasukkan ke GU (belum cair atau sudah punya GU).');
        }

        return back()->with(
            'success',
            'GU ke-' . $hasil['gu']->nomor_urut . ' / ' . $hasil['gu']->tahun . ' dibuat dengan ' . $hasil['jumlah'] . ' SPJ.'
        );
    }


    /* ------------------------------------------------------------------
       TAMBAH SPJ KE GU DRAFT YANG ADA
    ------------------------------------------------------------------ */

    public function tambah(Request $request, Gu $gu)
    {
        if ($gu->status !== Gu::STATUS_DRAFT) {
            return back()->with('error', 'SPJ hanya bisa ditambahkan ke GU yang masih Draft.');
        }

        $ids = $this->idSpj($request);

        if (empty($ids)) {
            return back()->with('error', 'Pilih minimal satu SPJ.');
        }

        $jumlah = DB::transaction(function () use ($ids, $gu) {

            $spjs = $this->spjBolehMasuk($ids);

            if ($spjs->isEmpty()) {
                return 0;
            }

            Spj::whereIn('id', $spjs->pluck('id'))->update(['gu_id' => $gu->id]);

            $this->catat($gu, 'tambah', [
                'jumlah_spj' => $spjs->count(),
                'nominal'    => (float) $spjs->sum('nominal_cair'),
            ]);

            return $spjs->count();
        });

        if ($jumlah === 0) {
            return back()->with('error', 'SPJ yang dipilih tidak bisa dimasukkan ke GU (belum cair atau sudah punya GU).');
        }

        return back()->with(
            'success',
            $jumlah . ' SPJ ditambahkan ke GU ke-' . $gu->nomor_urut . ' / ' . $gu->tahun . '.'
        );
    }


    /* ------------------------------------------------------------------
       AJUKAN GU (DRAFT -> DIAJUKAN)
    ------------------------------------------------------------------ */

    public function ajukan(Gu $gu)
    {
        if ($gu->status !== Gu::STATUS_DRAFT) {
            return back()->with('error', 'Hanya GU berstatus Draft yang bisa diajukan.');
        }

        $jumlah = Spj::where('gu_id', $gu->id)->count();

        if ($jumlah === 0) {
            return back()->with('error', 'GU masih kosong, tambahkan SPJ dulu.');
        }

        /* Mengajukan GU mengurangi saldo UP sebesar total SPJ di dalamnya.
           Kalau saldo tidak cukup (akan minus), pengajuan ditolak. */
        $total = $this->nominalGu($gu);
        $saldo = (float) app(UangPersediaanService::class)->ringkasan((int) $gu->tahun)['saldo'];

        if ($total > $saldo) {
            return back()->with(
                'error',
                'Saldo UP tidak cukup. Total GU Rp ' . number_format($total, 0, ',', '.') .
                ', saldo UP Rp ' . number_format($saldo, 0, ',', '.') .
                '. Kurangi SPJ di GU ini, atau input SP2D GU sebelumnya dulu.'
            );
        }

        DB::transaction(function () use ($gu, $jumlah, $total) {
            $gu->status = Gu::STATUS_DIAJUKAN;
            $this->isiKolom($gu, ['diajukan_at'], now());
            $gu->save();

            $this->catat($gu, 'diajukan', [
                'jumlah_spj' => $jumlah,
                'nominal'    => $total,
            ]);
        });

        return back()->with(
            'success',
            'GU ke-' . $gu->nomor_urut . ' / ' . $gu->tahun . ' diajukan. Saldo UP berkurang Rp ' . number_format($total, 0, ',', '.') . '.'
        );
    }


    /* ------------------------------------------------------------------
       SP2D CAIR (DIAJUKAN -> SP2D CAIR)
       Nomor SP2D wajib. Saldo UP pulih otomatis lewat UangPersediaanService.
    ------------------------------------------------------------------ */

    public function cairkan(Request $request, Gu $gu)
    {
        /* jumlah boleh diketik "4000000", "4.000.000", atau "Rp 4.000.000" */
        $bersih = preg_replace('/[^0-9]/', '', (string) $request->input('jumlah_sp2d'));

        $request->merge(['jumlah_sp2d' => $bersih === '' ? null : $bersih]);

        $request->validate(
            [
                'tanggal_cair' => ['required', 'date'],
                'nomor_sp2d'   => ['required', 'string', 'max:100'],
                'jumlah_sp2d'  => ['required', 'numeric', 'min:1'],
            ],
            [
                'tanggal_cair.required' => 'Tanggal SP2D cair wajib diisi.',
                'tanggal_cair.date'     => 'Tanggal SP2D cair tidak valid.',
                'nomor_sp2d.required'   => 'Nomor SP2D wajib diisi.',
                'nomor_sp2d.max'        => 'Nomor SP2D maksimal 100 karakter.',
                'jumlah_sp2d.required'  => 'Jumlah SP2D wajib diisi.',
                'jumlah_sp2d.numeric'   => 'Jumlah SP2D harus berupa angka.',
                'jumlah_sp2d.min'       => 'Jumlah SP2D harus lebih dari 0.',
            ]
        );

        if ($gu->status !== Gu::STATUS_DIAJUKAN) {
            return back()->with('error', 'Hanya GU berstatus Diajukan yang bisa ditandai SP2D cair.');
        }

        $nomorSp2d = trim((string) $request->input('nomor_sp2d'));
        $jumlah    = (float) $request->input('jumlah_sp2d');
        $totalGu   = $this->nominalGu($gu);

        /* jumlah SP2D tidak boleh melebihi total SPJ di GU ini, kalau tidak saldo bisa melebihi modal */
        if ($jumlah > $totalGu) {
            return back()->with(
                'error',
                'Jumlah SP2D (Rp ' . number_format($jumlah, 0, ',', '.') . ') melebihi total SPJ di GU ini (Rp ' . number_format($totalGu, 0, ',', '.') . ').'
            );
        }

        DB::transaction(function () use ($gu, $request, $nomorSp2d, $jumlah) {
            $gu->status      = Gu::STATUS_SP2D_CAIR;
            $gu->jumlah_sp2d = $jumlah;   /* inilah yang menambah saldo UP (lihat UangPersediaanService) */

            /* kolom tanggal / nomor diisi kalau ada di tabel gus */
            $this->isiKolom($gu, ['tanggal_cair', 'sp2d_cair_at', 'tanggal_sp2d', 'dicairkan_at'], $request->input('tanggal_cair'));
            $this->isiKolom($gu, ['nomor_sp2d', 'no_sp2d'], $nomorSp2d);

            $gu->save();

            $this->catat($gu, 'sp2d_cair', [
                'jumlah_spj'   => Spj::where('gu_id', $gu->id)->count(),
                'nominal'      => $jumlah,   /* di riwayat, nominal SP2D cair = jumlah yang diinput */
                'nomor_sp2d'   => $nomorSp2d,
                'tanggal_sp2d' => $request->input('tanggal_cair'),
            ]);
        });

        return back()->with(
            'success',
            'GU ke-' . $gu->nomor_urut . ' / ' . $gu->tahun . ' SP2D cair (No. ' . $nomorSp2d . ', Rp ' . number_format($jumlah, 0, ',', '.') . '). Saldo UP bertambah.'
        );
    }


    /* ------------------------------------------------------------------
       HAPUS GU (HANYA DRAFT)
    ------------------------------------------------------------------ */

    public function destroy(Gu $gu)
    {
        if ($gu->status !== Gu::STATUS_DRAFT) {
            return back()->with('error', 'Hanya GU berstatus Draft yang bisa dihapus.');
        }

        DB::transaction(function () use ($gu) {

            /* ambil angka SEBELUM SPJ dilepas, supaya riwayat mencatat isi GU yang dihapus */
            $jumlah  = Spj::where('gu_id', $gu->id)->count();
            $nominal = $this->nominalGu($gu);

            $this->catat($gu, 'dihapus', [
                'jumlah_spj' => $jumlah,
                'nominal'    => $nominal,
            ]);

            Spj::where('gu_id', $gu->id)->update(['gu_id' => null]);
            $gu->delete();
        });

        return back()->with('success', 'GU dihapus. SPJ di dalamnya dilepas kembali.');
    }


    /* ------------------------------------------------------------------
       HELPER
    ------------------------------------------------------------------ */

    /** catat satu baris riwayat GU (siapa, kapan, jumlah SPJ, nominal). */
    protected function catat(Gu $gu, string $aksi, array $extra = []): void
    {
        GuRiwayat::create(array_merge([
            'gu_id'      => $gu->id,
            'tahun'      => $gu->tahun,
            'nomor_urut' => $gu->nomor_urut,
            'aksi'       => $aksi,
            'user_id'    => auth()->id(),
        ], $extra));
    }

    /** total nominal_cair seluruh SPJ yang ada di GU ini. */
    protected function nominalGu(Gu $gu): float
    {
        return (float) Spj::where('gu_id', $gu->id)->sum('nominal_cair');
    }

    /** id SPJ dari form (spj_ids[]), dibersihkan jadi array integer unik. */
    protected function idSpj(Request $request): array
    {
        return collect((array) $request->input('spj_ids', []))
            ->map(function ($id) { return (int) $id; })
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /** SPJ yang boleh masuk GU: status cair (tahap SPMGU) dan belum punya GU. */
    protected function spjBolehMasuk(array $ids)
    {
        return Spj::query()
            ->whereIn('id', $ids)
            ->where('status', 'cair')
            ->whereNull('gu_id')
            ->get(['id', 'nominal_cair']);
    }

    /** isi kolom pertama yang ada di tabel gus dari daftar kandidat. */
    protected function isiKolom(Gu $gu, array $kandidat, $nilai): void
    {
        foreach ($kandidat as $kolom) {
            if (Schema::hasColumn($gu->getTable(), $kolom)) {
                $gu->{$kolom} = $nilai;
                return;
            }
        }
    }
}