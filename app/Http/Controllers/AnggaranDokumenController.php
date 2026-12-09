<?php

namespace App\Http\Controllers;

use App\Models\AnggaranDokumen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AnggaranDokumenController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | CEK AKSES
    |--------------------------------------------------------------------------
    |
    | Semua role login (admin, super_admin, user) boleh
    | menambah dan melihat daftar dokumen.
    |
    */

    private function allowAccess(): void
    {
        abort_unless(
            Auth::check()
            && in_array(
                Auth::user()->role,
                ['admin', 'super_admin', 'user'],
                true
            ),
            403
        );
    }

    /*
    |--------------------------------------------------------------------------
    | STORE
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $this->allowAccess();

        $validated = $request->validate(
            [
                'nama' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'keterangan' => [
                    'nullable',
                    'string',
                ],
            ],
            [
                'nama.required' => 'Nama Dokumen wajib diisi.',
            ]
        );

        AnggaranDokumen::create([
            'nama' => $validated['nama'],
            'keterangan' => $validated['keterangan'] ?? null,
            'user_id' => Auth::id(),
        ]);

        return back()->with(
            'success',
            'Dokumen "' . $validated['nama'] . '" berhasil dicatat.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DESTROY
    |--------------------------------------------------------------------------
    |
    | ADMIN / SUPER ADMIN : boleh hapus dokumen siapa saja.
    | USER                : hanya boleh hapus dokumen miliknya sendiri.
    |
    */

    public function destroy(AnggaranDokumen $anggaranDokumen)
    {
        $this->allowAccess();

        $user = Auth::user();

        $isAdmin = in_array(
            $user->role,
            ['admin', 'super_admin'],
            true
        );

        abort_unless(
            $isAdmin || (int) $anggaranDokumen->user_id === (int) $user->id,
            403,
            'Anda hanya bisa menghapus dokumen yang Anda catat sendiri.'
        );

        $nama = $anggaranDokumen->nama;

        $anggaranDokumen->delete();

        return back()->with(
            'success',
            'Dokumen "' . $nama . '" berhasil dihapus.'
        );
    }
}