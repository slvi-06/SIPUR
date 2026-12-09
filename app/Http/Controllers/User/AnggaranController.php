<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\AnggaranDokumen;
use App\Models\Kegiatan;
use App\Models\SubKegiatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AnggaranController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | IZIN INPUT DATA ANGGARAN MILIK SENDIRI
    |--------------------------------------------------------------------------
    */

    protected function allowAnggaranInput(): void
    {
        abort_unless(
            Auth::check() && Auth::user()->role === 'user',
            403,
            'Hanya staff Bagian yang dapat mengisi Data Anggaran di sini.'
        );

        abort_unless(
            Auth::user()->bagian_id,
            422,
            'Akun Anda belum terhubung ke Bagian manapun. Hubungi admin.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | INDEX
    |--------------------------------------------------------------------------
    |
    | HANYA menampilkan kegiatan yang SUDAH DIAJUKAN oleh Bagian user.
    |
    | Data dari Excel tetap menjadi MASTER dan tidak langsung tampil.
    |
    */

    public function index(Request $request)
    {
        $this->allowAnggaranInput();

        $bagianId = Auth::user()->bagian_id;

        $search = $request->string('search')
            ->trim()
            ->toString();

        $anggarans = Kegiatan::query()

            /*
            |--------------------------------------------------------------------------
            | HANYA SUB KEGIATAN YANG SUDAH DIAJUKAN
            |--------------------------------------------------------------------------
            */
            ->whereHas('subKegiatans', function ($query) use ($bagianId) {
                $query
                    ->where('bagian_id', $bagianId)
                    ->where('diajukan', true);
            })

            ->with([
                'subKegiatans' => function ($query) use ($bagianId) {
                    $query
                        ->where('bagian_id', $bagianId)
                        ->where('diajukan', true)
                        ->orderBy('kode');
                },

                'subKegiatans.realisasis' => function ($query) {
                    $query->whereHas('spj', function ($q) {
                        $q->where('status', 'cair');
                    });
                },
            ])

            /*
            |--------------------------------------------------------------------------
            | SEARCH
            |--------------------------------------------------------------------------
            */
            ->when($search, function ($query) use ($search, $bagianId) {

                $query->where(function ($q) use ($search, $bagianId) {

                    $q->where('kode_rekening', 'like', "%{$search}%")

                        ->orWhere('nama_kegiatan', 'like', "%{$search}%")

                        ->orWhereHas('subKegiatans', function ($subQuery) use ($search, $bagianId) {

                            $subQuery
                                ->where('bagian_id', $bagianId)
                                ->where('diajukan', true)
                                ->where(function ($qq) use ($search) {
                                    $qq->where('kode', 'like', "%{$search}%")
                                        ->orWhere('nama', 'like', "%{$search}%");
                                });
                        });
                });
            })

            ->orderBy('kode_rekening')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | SUB KEGIATAN (FLAT, LINTAS KEGIATAN)
        |--------------------------------------------------------------------------
        |
        | Dipakai untuk section "Sub Kegiatan" yang berdiri sendiri.
        |
        | Relasi 'kegiatan' diisi manual dari $anggarans supaya
        | tidak query ulang ke database (menghindari N+1).
        |
        */

        $subKegiatans = $anggarans
            ->flatMap(function ($kegiatan) {
                return $kegiatan->subKegiatans->each(
                    function ($sub) use ($kegiatan) {
                        $sub->setRelation('kegiatan', $kegiatan);
                    }
                );
            })
            ->sortBy('kode')
            ->values();

        /*
        |--------------------------------------------------------------------------
        | TOTAL
        |--------------------------------------------------------------------------
        */

        $totalPagu = 0;
        $totalRealisasi = 0;

        foreach ($anggarans as $kegiatan) {

            foreach ($kegiatan->subKegiatans as $subKegiatan) {

                $totalPagu += (float) ($subKegiatan->pagu_anggaran ?? 0);

                foreach ($subKegiatan->realisasis as $realisasi) {
                    $totalRealisasi += (float) ($realisasi->jumlah ?? 0);
                }
            }
        }

        $totalSisa = max($totalPagu - $totalRealisasi, 0);

        $totalPersentase = $totalPagu > 0
            ? ($totalRealisasi / $totalPagu) * 100
            : 0;

        $totalPersentase = max(0, min(100, $totalPersentase));

        /*
        |--------------------------------------------------------------------------
        | MASTER KEGIATAN UNTUK DROPDOWN
        |--------------------------------------------------------------------------
        |
        | Tetap mengambil SEMUA master, jadi master Excel tetap
        | bisa dipilih ketika user mengajukan Sub Kegiatan.
        |
        */

        $kegiatanOptions = Kegiatan::query()
            ->orderBy('kode_rekening')
            ->get([
                'id',
                'kode_rekening',
                'nama_kegiatan',
            ]);

        /*
        |--------------------------------------------------------------------------
        | DOKUMEN (GLOBAL, SEMUA ROLE)
        |--------------------------------------------------------------------------
        */

        $dokumens = AnggaranDokumen::with('user:id,name')
            ->latest()
            ->get();

        return view(
            'backend.anggaran.index',
            compact(
                'anggarans',
                'subKegiatans',
                'totalPagu',
                'totalRealisasi',
                'totalSisa',
                'totalPersentase',
                'kegiatanOptions',
                'dokumens'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | TAMBAH KEGIATAN (MASTER BARU)
    |--------------------------------------------------------------------------
    */

    public function storeKegiatan(Request $request)
    {
        $this->allowAnggaranInput();

        $validated = $request->validate(
            [
                'kode_rekening' => ['required', 'string', 'max:100'],
                'nama_kegiatan' => ['required', 'string', 'max:255'],
            ],
            [
                'kode_rekening.required' => 'Kode Rekening wajib diisi.',
                'nama_kegiatan.required' => 'Nama Kegiatan wajib diisi.',
            ]
        );

        $sudahAda = Kegiatan::where('kode_rekening', $validated['kode_rekening'])
            ->where('nama_kegiatan', $validated['nama_kegiatan'])
            ->exists();

        if ($sudahAda) {
            return back()->with(
                'error',
                'Kegiatan dengan Kode Rekening dan Nama tersebut sudah ada di master.'
            );
        }

        Kegiatan::create($validated);

        return back()->with(
            'success',
            'Kegiatan "' . $validated['nama_kegiatan'] . '" berhasil ditambahkan.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | TAMBAH SUB KEGIATAN / AJUKAN (BAGIAN MILIK SENDIRI)
    |--------------------------------------------------------------------------
    */

    public function storeSubKegiatan(Request $request)
    {
        $this->allowAnggaranInput();

        $bagianId = Auth::user()->bagian_id;

        $validated = $request->validate(
            [
                'kegiatan_id' => ['required', 'integer', 'exists:kegiatans,id'],
                'kode' => ['required', 'string', 'max:100'],
                'nama' => ['required', 'string', 'max:255'],
            ],
            [
                'kegiatan_id.required' => 'Kegiatan wajib dipilih.',
                'kode.required' => 'Kode Sub Kegiatan wajib diisi.',
                'nama.required' => 'Nama Sub Kegiatan wajib diisi.',
            ]
        );

        $subKegiatan = SubKegiatan::where('kegiatan_id', $validated['kegiatan_id'])
            ->where('bagian_id', $bagianId)
            ->where('kode', $validated['kode'])
            ->first();

        if ($subKegiatan) {
            $subKegiatan->update([
                'nama' => $validated['nama'],
                'diajukan' => true,
            ]);
        } else {
            SubKegiatan::create([
                'kegiatan_id' => $validated['kegiatan_id'],
                'bagian_id' => $bagianId,
                'kode' => $validated['kode'],
                'nama' => $validated['nama'],
                'pagu_anggaran' => 0,
                'diajukan' => true,
            ]);
        }

        return back()->with(
            'success',
            'Sub Kegiatan "' . $validated['nama'] . '" berhasil diajukan.'
        );
    }
}