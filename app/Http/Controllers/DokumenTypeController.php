<?php

namespace App\Http\Controllers;

use App\Models\SpjDokumenType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DokumenTypeController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | IZIN KELOLA JENIS DOKUMEN (ADMIN & SUPER ADMIN SAJA)
    |--------------------------------------------------------------------------
    */

    protected function allowManage(): void
    {
        abort_unless(
            Auth::check() &&
            in_array(Auth::user()->role, [
                'admin',
                'super_admin',
            ]),
            403
        );
    }

    /*
    |--------------------------------------------------------------------------
    | INDEX
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $this->allowManage();

        $search = trim((string) $request->search);

        $types = SpjDokumenType::query()
            ->when($search, function ($query) use ($search) {

                $query->where(function ($q) use ($search) {

                    $q->where('nama', 'like', "%{$search}%")
                        ->orWhere('kode', 'like', "%{$search}%");
                });
            })
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        return view(
            'backend.dokumen_types.index',
            compact('types', 'search')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | STORE
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $this->allowManage();

        $validated = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:255',
            ],

            'kode' => [
                'nullable',
                'string',
                'max:50',
                'unique:spj_dokumen_types,kode',
            ],

            'urutan' => [
                'nullable',
                'integer',
                'min:0',
            ],
        ]);

        SpjDokumenType::create([
            'nama' => $validated['nama'],
            'kode' => $validated['kode'] ?: null,
            'wajib' => $request->boolean('wajib'),
            'aktif' => $request->boolean('aktif', true),
            'urutan' => $validated['urutan'] ?? 0,
        ]);

        return back()->with(
            'success',
            'Jenis dokumen "' . $validated['nama'] . '" berhasil ditambahkan.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, SpjDokumenType $dokumenType)
    {
        $this->allowManage();

        $validated = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:255',
            ],

            'kode' => [
                'nullable',
                'string',
                'max:50',
                'unique:spj_dokumen_types,kode,' . $dokumenType->id,
            ],

            'urutan' => [
                'nullable',
                'integer',
                'min:0',
            ],
        ]);

        $dokumenType->update([
            'nama' => $validated['nama'],
            'kode' => $validated['kode'] ?: null,
            'wajib' => $request->boolean('wajib'),
            'aktif' => $request->boolean('aktif'),
            'urutan' => $validated['urutan'] ?? 0,
        ]);

        return back()->with(
            'success',
            'Jenis dokumen "' . $dokumenType->nama . '" berhasil diperbarui.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DESTROY
    |--------------------------------------------------------------------------
    */

    public function destroy(SpjDokumenType $dokumenType)
    {
        $this->allowManage();

        /*
        | Kalau jenis dokumen ini sudah pernah dipakai di data SPJ
        | (ada baris di spj_dokumens), jangan dihapus permanen -
        | tabel spj_dokumens.dokumen_type_id pakai restrictOnDelete()
        | jadi DB juga bakal menolak. Kasih pesan yang jelas & arahkan
        | untuk nonaktifkan saja supaya riwayat data lama tetap aman.
        */

        if ($dokumenType->dokumens()->exists()) {

            return back()->with(
                'error',
                'Jenis dokumen "' . $dokumenType->nama . '" tidak bisa dihapus karena sudah dipakai di data SPJ. Nonaktifkan saja supaya tidak muncul lagi di form baru.'
            );
        }

        $namaDihapus = $dokumenType->nama;

        $dokumenType->delete();

        return back()->with(
            'success',
            'Jenis dokumen "' . $namaDihapus . '" berhasil dihapus.'
        );
    }
}