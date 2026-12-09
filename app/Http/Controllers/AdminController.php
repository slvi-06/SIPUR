<?php

namespace App\Http\Controllers;

use App\Models\AnggaranMaster;
use App\Models\Kegiatan;
use App\Models\Rab;
use App\Models\Spj;
use App\Models\SpjRealisasi;
use App\Models\SubKegiatan;
use App\Models\User;
use App\Services\DashboardAnggaranService;
use App\Services\UangPersediaanService;
use App\Traits\DashboardMetricsTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    use DashboardMetricsTrait;

    // ==========================
    // DASHBOARD ADMIN
    // ==========================

    public function dashboard()
    {
        // Statistik user
        $stats = [
            'total_user' => User::where('role', 'user')->count(),

            'user_aktif' => User::where('role', 'user')
                ->where('status', 'active')
                ->count(),

            'user_pending' => User::where('role', 'user')
                ->where('status', 'pending')
                ->count(),

            'user_ditolak' => User::where('role', 'user')
                ->where('status', 'rejected')
                ->count(),
        ];

        // User yang belum disetujui
        // Dipakai untuk notifikasi admin
        $pendingUsers = User::where('role', 'user')
            ->where('status', 'pending')
            ->latest()
            ->get();


        // =====================================================
        // CARD RINGKASAN (Total Anggaran & Sisa Anggaran)
        // =====================================================
        //
        // Rumus diambil dari DashboardMetricsTrait supaya identik
        // dengan yang dipakai di Dashboard Super Admin.
        //
        // Catatan: $totalAnggaran dan $sisaAnggaran di bawah ditimpa
        // oleh DashboardAnggaranService (lihat $detailPagu) supaya
        // Sisa Anggaran = Total Anggaran - realisasi SPJ yang sudah cair.
        //

        $ringkasan = $this->getRingkasanAnggaran();

        $totalAnggaran = $ringkasan['totalAnggaran'];
        $totalRealisasiCair = $ringkasan['totalRealisasiCair'];
        $sisaAnggaran = $ringkasan['sisaAnggaran'];


        // =====================================================
        // GRAFIK PAGU DAN REALISASI (PER BULAN)
        // =====================================================
        //
        // Lihat DashboardMetricsTrait::getChartPaguRealisasiPerBulan().
        // Dashboard Super Admin & halaman Laporan tetap memakai
        // getChartPaguRealisasiPerKegiatan() (tidak berubah).
        //

        $chartData = $this->getChartPaguRealisasiPerBulan();

        $chartLabels = $chartData['chartLabels'];
        $chartPagu = $chartData['chartPagu'];
        $chartRealisasi = $chartData['chartRealisasi'];


        // =====================================================
        // AKTIVITAS TERBARU (dari SPJ)
        // =====================================================

        $aktivitasTerbaru = $this->getAktivitasTerbaru();


        // =====================================================
        // DETAIL PAGU ANGGARAN (ikon mata di kartu Total Anggaran)
        // =====================================================
        //
        // Berisi: totalAnggaran, totalRealisasi, sisaAnggaran,
        // statusPagu, paguInfo, riwayatRealisasi, dll.
        // Nilainya menimpa $totalAnggaran & $sisaAnggaran di atas.
        //

        $detailPagu = app(DashboardAnggaranService::class)->getDetailPagu();


        // =====================================================
        // UANG PERSEDIAAN (UP) & GANTI UANG (GU)
        // =====================================================
        //
        // Dikirim ke view dashboard admin:
        // modalUp = modal UP, saldoUp = saldo UP, guKe = GU ke berapa.
        //

        $up = app(UangPersediaanService::class)->ringkasan();

        return view(
            'pages.dashboard',
            array_merge(
                compact(
                    'stats',
                    'pendingUsers',
                    'totalAnggaran',
                    'totalRealisasiCair',
                    'sisaAnggaran',
                    'chartLabels',
                    'chartPagu',
                    'chartRealisasi',
                    'aktivitasTerbaru'
                ),
                $detailPagu,
                [
                    'modalUp' => $up['modal'],
                    'saldoUp' => $up['saldo'],
                    'guKe'    => $up['gu_ke'],
                ]
            )
        );
    }


    // ==========================
    // DATA DASHBOARD (JSON, untuk polling real-time)
    // ==========================
    //
    // Endpoint ini mengembalikan data yang sama persis dengan
    // dashboard() di atas, dalam format JSON. Dipakai kalau nanti
    // Dashboard Admin juga mau dibuat auto-update tanpa refresh,
    // sama seperti Dashboard Super Admin.
    //
    // Untuk mengaktifkan, tambahkan route:
    // Route::get('/dashboard-data', [AdminController::class, 'dashboardData'])
    //     ->name('admin.dashboard-data');
    //

    public function dashboardData()
    {
        $ringkasan = $this->getRingkasanAnggaran();

        $chartData = $this->getChartPaguRealisasiPerBulan();

        $aktivitasTerbaru = $this->getAktivitasTerbaru();

        $pendingCount = User::where('role', 'user')
            ->where('status', 'pending')
            ->count();

        return response()->json([
            'totalAnggaran' => $ringkasan['totalAnggaran'],
            'totalRealisasiCair' => $ringkasan['totalRealisasiCair'],
            'sisaAnggaran' => $ringkasan['sisaAnggaran'],
            'pendingCount' => $pendingCount,
            'chartLabels' => $chartData['chartLabels'],
            'chartPagu' => $chartData['chartPagu'],
            'chartRealisasi' => $chartData['chartRealisasi'],
            'aktivitasTerbaru' => $aktivitasTerbaru->map(function ($item) {
                return [
                    'keterangan' => $item['keterangan'],
                    'waktu_manusiawi' => $item['waktu_manusiawi'],
                ];
            })->values(),
        ]);
    }


    // ==========================
    // SIMPAN TAMBAHAN TOTAL ANGGARAN (SETDA)
    // ==========================

    public function storeAnggaranMaster(Request $request)
    {
        $validated = $request->validate([
            'jumlah' => ['required', 'numeric', 'min:0.01'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'jumlah.required' => 'Nominal anggaran wajib diisi.',
            'jumlah.numeric' => 'Nominal anggaran harus berupa angka.',
            'jumlah.min' => 'Nominal anggaran harus lebih dari 0.',
        ]);

        AnggaranMaster::create([
            'jumlah' => $validated['jumlah'],
            'keterangan' => $validated['keterangan'] ?? null,
            'tanggal' => now()->toDateString(),
            'created_by' => auth()->id(),
        ]);

        return back()->with(
            'status',
            'Total Anggaran berhasil ditambahkan sebesar Rp ' . number_format((float) $validated['jumlah'], 0, ',', '.') . '.'
        );
    }


    // ==========================
    // DATA USER
    // ==========================

    public function users(Request $request)
    {
        $users = User::with('bagian')
            ->where('role', 'user')
            ->when($request->search, function ($q) use ($request) {

                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('nip', 'like', "%{$request->search}%");

            })
            ->latest()
            ->paginate(10);

        return view(
            'admin.users.index',
            compact('users')
        );
    }


    // ==========================
    // APPROVE USER
    // ==========================

    public function approve(User $user)
    {
        $user->update([
            'status' => 'active'
        ]);

        return back()->with(
            'status',
            "Akun {$user->name} berhasil disetujui."
        );
    }


    // ==========================
    // REJECT USER
    // ==========================

    public function reject(User $user)
    {
        $user->update([
            'status' => 'rejected'
        ]);

        return back()->with(
            'status',
            "Akun {$user->name} ditolak."
        );
    }


    // ==========================
    // UPDATE / EDIT USER
    // ==========================

    public function updateUser(Request $request, User $user)
    {
        // Hanya Super Admin yang boleh mengedit data user.
        abort_unless(
            auth()->user()->isSuperAdmin(),
            403,
            'Hanya Super Admin yang boleh mengedit data user.'
        );

        $validated = $request->validate([
            'nip' => [
                'required',
                'string',
                'max:30',
                'unique:users,nip,' . $user->id,
            ],

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'bagian' => [
                'required',
                'string',
                'max:100',
            ],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email,' . $user->id,
            ],

            'password' => [
                'nullable',
                'confirmed',
                Password::defaults(),
            ],
        ]);

        $bagian = \App\Models\Bagian::findByName($validated['bagian']);

        abort_if(
            ! $bagian,
            422,
            'Bagian yang dipilih tidak dikenali.'
        );

        $user->nip = $validated['nip'];
        $user->name = $validated['name'];
        $user->bagian_id = $bagian->id;
        $user->email = $validated['email'];

        // Password hanya diubah kalau diisi
        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return back()->with(
            'status',
            "Data {$user->name} berhasil diperbarui."
        );
    }


    // ==========================
    // HAPUS USER
    // ==========================

    public function destroyUser(User $user)
    {
        // Hanya Super Admin yang boleh menghapus data user.
        abort_unless(
            auth()->user()->isSuperAdmin(),
            403,
            'Hanya Super Admin yang boleh menghapus data user.'
        );

        $nama = $user->name;

        $user->delete();

        return back()->with(
            'status',
            "Akun {$nama} berhasil dihapus."
        );
    }


    // ==========================
    // JADIKAN ADMIN
    // Khusus Super Admin
    // ==========================

    public function promoteToAdmin(User $user)
    {
        // Jaga-jaga: hanya Super Admin yang boleh
        // menaikkan role user menjadi admin.
        abort_unless(
            auth()->user()->isSuperAdmin(),
            403,
            'Hanya Super Admin yang boleh menjadikan user sebagai admin.'
        );

        // Hanya user dengan role 'user' yang bisa dinaikkan
        abort_unless(
            $user->role === 'user',
            400,
            'Akun ini bukan user biasa.'
        );

        $user->update([
            'role' => 'admin',
            'status' => 'active',
        ]);

        return back()->with(
            'status',
            "{$user->name} berhasil dijadikan admin."
        );
    }
}