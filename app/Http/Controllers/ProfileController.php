<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Models\User;
class ProfileController extends Controller
{
    /**
     * =========================================================
     * PROFILE
     * =========================================================
     */
    public function index()
    {
        $user = Auth::user();

        return view('profile.index', compact('user'));
    }


    /**
     * =========================================================
     * HALAMAN PENGATURAN AKUN
     * =========================================================
     */
    public function edit()
    {
        $user = Auth::user();

        return view('profile.edit', compact('user'));
    }


    /**
     * =========================================================
     * UPDATE PROFILE
     * =========================================================
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'nip' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('users', 'nip')->ignore($user->id),
            ],

            'bagian' => [
                'nullable',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],

            'profile_photo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],

            'password' => [
                'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);


        /**
         * =====================================================
         * DATA DASAR
         * =====================================================
         */

        $user->name = $validated['name'];
        $user->nip = $validated['nip'] ?? null;

        if (!empty($validated['bagian'])) {
            $bagian = \App\Models\Bagian::findByName($validated['bagian']);

            if ($bagian) {
                $user->bagian_id = $bagian->id;
            }
        }

        $user->email = $validated['email'];


        /**
         * =====================================================
         * FOTO PROFILE
         * =====================================================
         */

        if ($request->hasFile('profile_photo')) {

            // Hapus foto lama
            if (
                $user->profile_photo &&
                Storage::disk('public')->exists($user->profile_photo)
            ) {
                Storage::disk('public')->delete(
                    $user->profile_photo
                );
            }


            // Simpan foto baru
            $path = $request
                ->file('profile_photo')
                ->store('profile', 'public');

            $user->profile_photo = $path;
        }


        /**
         * =====================================================
         * PASSWORD
         * =====================================================
         */

        if (!empty($validated['password'])) {

            $user->password = Hash::make(
                $validated['password']
            );
        }


        /**
         * =====================================================
         * SIMPAN
         * =====================================================
         */

        $user->save();


        return redirect()
            ->route('profile.edit')
            ->with(
                'success',
                'Pengaturan akun berhasil diperbarui.'
            );
    }
}