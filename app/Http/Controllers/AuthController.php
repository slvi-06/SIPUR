<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Notification;
use App\Rules\CaptchaCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // ==========================
    // HALAMAN REGISTER
    // ==========================

    public function showRegister()
    {
        return view('auth.signup');
    }


    // ==========================
    // PROSES REGISTER
    // ==========================

    public function register(Request $request)
    {
        $validated = $request->validate([
            'nip' => [
                'required',
                'string',
                'max:30',
                'unique:users,nip'
            ],

            'name' => [
                'required',
                'string',
                'max:255'
            ],

            'bagian' => [
                'required',
                'string',
                'max:100'
            ],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email'
            ],

            'password' => [
                'required',
                'confirmed',
                Password::defaults()
            ],
        ]);

        // Cari Bagian yang dipilih di form (form masih kirim nama teks,
        // dicocokkan ke tabel bagians supaya hak akses per Bagian valid).
        $bagian = \App\Models\Bagian::findByName($validated['bagian']);

        if (! $bagian) {
            return back()
                ->withErrors(['bagian' => 'Bagian yang dipilih tidak dikenali. Silakan pilih ulang.'])
                ->withInput();
        }

        // Membuat user baru
        $user = User::create([
            'nip' => $validated['nip'],
            'name' => $validated['name'],
            'bagian_id' => $bagian->id,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'user',
            'status' => 'pending',
        ]);


        // ==========================================
        // MEMBUAT NOTIFIKASI UNTUK SEMUA ADMIN
        // ==========================================

        $admins = User::where('role', 'admin')
            ->where('status', 'active')
            ->get();

        foreach ($admins as $admin) {

            Notification::create([

                'recipient_id' => $admin->id,

                'type' => 'user_register',

                'title' => 'Pendaftaran Akun Baru',

                'message' => $user->name . ' baru saja mendaftarkan akun.',

                'data' => [
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'nip' => $user->nip,
                    'bagian' => $user->bagian,
                    'email' => $user->email,
                ],

            ]);
        }


        return redirect()
            ->route('login')
            ->with(
                'status',
                'Akun berhasil didaftarkan. Tunggu persetujuan admin sebelum bisa login.'
            );
    }


    // ==========================
    // HALAMAN LOGIN
    // ==========================

    public function showLogin()
    {
        return view('auth.signin');
    }


    // ==========================
    // PROSES LOGIN
    // ==========================

    public function login(Request $request)
    {
        // Validasi input + captcha 3 karakter
        $credentials = $request->validate([
            'nip' => [
                'required',
                'string'
            ],

            'password' => [
                'required',
                'string'
            ],

            'captcha' => [
                'required',
                'string',
                new CaptchaCode,
            ],
        ], [
            'captcha.required' => 'Kode keamanan wajib diisi.',
        ]);


        // ==========================
        // THROTTLE PER NIP + IP
        // 5x gagal = dikunci 60 detik
        // ==========================

        $throttleKey = Str::lower($credentials['nip']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {

            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'nip' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
            ]);
        }


        // Cari user berdasarkan NIP
        $user = User::where(
            'nip',
            $credentials['nip']
        )->first();


        // Cek NIP dan password
        if (
            ! $user ||
            ! Hash::check(
                $credentials['password'],
                $user->password
            )
        ) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withErrors([
                    'nip' => 'NIP atau password salah.',
                ])
                ->onlyInput('nip');
        }


        // NIP dan password benar: reset hitungan gagal
        RateLimiter::clear($throttleKey);


        // ==========================
        // CEK STATUS USER
        // ==========================

        // User masih menunggu persetujuan
        if ($user->status === 'pending') {
            return redirect()->route('pending');
        }


        // User ditolak
        if ($user->status === 'rejected') {
            return back()
                ->withErrors([
                    'nip' => 'Pendaftaran akun kamu ditolak admin. Hubungi admin untuk informasi lebih lanjut.',
                ])
                ->onlyInput('nip');
        }


        // ==========================
        // LOGIN
        // ==========================

        Auth::login(
            $user,
            $request->boolean('remember')
        );

        $request->session()->regenerate();


        // ==========================
        // REDIRECT SESUAI ROLE
        // ==========================

        return redirect()
            ->intended(
                route($user->dashboardRouteName())
            );
    }


    // ==========================
    // HALAMAN PENDING
    // ==========================

    public function pending()
    {
        return view('auth.pending');
    }


    // ==========================
    // LOGOUT
    // ==========================

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}