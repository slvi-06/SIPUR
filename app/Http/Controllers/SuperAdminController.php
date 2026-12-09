<?php

namespace App\Http\Controllers;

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

class SuperAdminController extends Controller
{
    use DashboardMetricsTrait;

    // ==========================
    // DASHBOARD SUPER ADMIN
    // ==========================

    public function dashboard()
    {
        // User (role user) yang belum disetujui
        // Dipakai untuk notifikasi
        $pendingUsers = User::where('role', 'user')
            ->where('status', 'pending')
            ->latest()
            ->get();


        // =====================================================
        // CARD RINGKASAN (Total Anggaran & Sisa Anggaran)
        // =====================================================
        //
        // PENTING: rumus diambil dari DashboardMetricsTrait, yaitu
        // trait yang SAMA yang dipakai AdminController. Ini yang
        // membuat Dashboard Super Admin selalu sinkron dengan
        // Dashboard Admin — bukan cuma tampilan mirip, tapi memang
        // memanggil query yang identik ke database yang sama.
        //
        // Catatan: $totalAnggaran dan $sisaAnggaran di bawah ditimpa
        // oleh DashboardAnggaranService (lihat $detailPagu) supaya
        // Sisa Anggaran = Total Anggaran - realisasi SPJ yang sudah
        // cair, sama seperti Dashboard Admin (termasuk bisa negatif).
        //

        $ringkasan = $this->getRingkasanAnggaran();

        $totalAnggaran = $ringkasan['totalAnggaran'];
        $totalRealisasiCair = $ringkasan['totalRealisasiCair'];
        $sisaAnggaran = $ringkasan['sisaAnggaran'];


        // =====================================================
        // GRAFIK PAGU DAN REALISASI (PER BULAN)
        // =====================================================
        //
        // Disamakan dengan Dashboard Admin dan halaman Laporan
        // (lihat DashboardMetricsTrait::getChartPaguRealisasiPerBulan()).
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
        // DATA ADMIN (khusus Super Admin)
        // =====================================================
        //
        // Ini bagian yang membedakan Dashboard Super Admin dari
        // Dashboard Admin: ringkasan jumlah admin aktif dan daftar
        // admin terbaru, supaya Super Admin bisa memantau siapa saja
        // yang punya akses admin tanpa harus buka menu "Data Admin".
        //

        $totalAdmin = User::where('role', 'admin')->count();

        $adminAktif = User::where('role', 'admin')
            ->where('status', 'active')
            ->count();

        $daftarAdmin = User::where('role', 'admin')
            ->latest()
            ->take(5)
            ->get();


        // =====================================================
        // DETAIL PAGU ANGGARAN
        // =====================================================
        //
        // Sama seperti di AdminController: berisi totalAnggaran,
        // totalRealisasi, sisaAnggaran, statusPagu, dll. Nilainya
        // menimpa $totalAnggaran & $sisaAnggaran di atas.
        //

        $detailPagu = app(DashboardAnggaranService::class)->getDetailPagu();


        // =====================================================
        // UANG PERSEDIAAN (UP) & GANTI UANG (GU)
        // =====================================================
        //
        // Sama persis dengan AdminController: dikirim ke view sebagai
        // modalUp = modal UP, saldoUp = saldo UP, guKe = GU ke berapa.
        //

        $up = app(UangPersediaanService::class)->ringkasan();

        return view(
            'superadmin.dashboard',
            array_merge(
                compact(
                    'pendingUsers',
                    'totalAnggaran',
                    'totalRealisasiCair',
                    'sisaAnggaran',
                    'chartLabels',
                    'chartPagu',
                    'chartRealisasi',
                    'aktivitasTerbaru',
                    'totalAdmin',
                    'adminAktif',
                    'daftarAdmin'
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
    // DATA DASHBOARD (JSON)
    // ==========================
    //
    // Catatan: tampilan Dashboard Super Admin sekarang sudah tidak
    // memakai polling (disamakan dengan Dashboard Admin), jadi method
    // ini tidak dipanggil lagi oleh view. Dibiarkan supaya route
    // 'superadmin.dashboard-data' yang sudah terdaftar tidak error.
    // Kalau route-nya sudah dihapus dari routes/web.php, method ini
    // boleh dihapus juga.
    //

    public function dashboardData()
    {
        $ringkasan = $this->getRingkasanAnggaran();

        $chartData = $this->getChartPaguRealisasiPerBulan();

        $aktivitasTerbaru = $this->getAktivitasTerbaru();

        $totalAdmin = User::where('role', 'admin')->count();

        $adminAktif = User::where('role', 'admin')
            ->where('status', 'active')
            ->count();

        $pendingCount = User::where('role', 'user')
            ->where('status', 'pending')
            ->count();

        $detailPagu = app(DashboardAnggaranService::class)->getDetailPagu();

        $up = app(UangPersediaanService::class)->ringkasan();

        return response()->json([
            'totalAnggaran' => $ringkasan['totalAnggaran'],
            'sisaAnggaran' => $ringkasan['sisaAnggaran'],
            'totalAdmin' => $totalAdmin,
            'adminAktif' => $adminAktif,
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
            'detailPagu' => $detailPagu,
            'modalUp' => $up['modal'],
            'saldoUp' => $up['saldo'],
            'guKe' => $up['gu_ke'],
        ]);
    }


    // ==========================
    // DATA ADMIN
    // ==========================

    public function admins(Request $request)
    {
        $admins = User::with('bagian')
            ->where('role', 'admin')
            ->when($request->search, function ($q) use ($request) {

                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('nip', 'like', "%{$request->search}%");

            })
            ->latest()
            ->paginate(10);

        return view(
            'superadmin.admins.index',
            compact('admins')
        );
    }


    // ==========================
    // TAMBAH ADMIN
    // ==========================

    public function storeAdmin(Request $request)
    {
        $validated = $request->validate([
            'nip' => [
                'required',
                'string',
                'max:30',
                'unique:users,nip',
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
                'unique:users,email',
            ],

            'password' => [
                'required',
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

        User::create([
            'nip' => $validated['nip'],
            'name' => $validated['name'],
            'bagian_id' => $bagian->id,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'admin',

            // Dibuat langsung oleh Super Admin sehingga
            // langsung aktif, tidak perlu menunggu persetujuan.
            'status' => 'active',
        ]);

        return back()->with(
            'status',
            'Akun admin baru berhasil ditambahkan.'
        );
    }


    // ==========================
    // APPROVE ADMIN
    // ==========================

    public function approveAdmin(User $user)
    {
        $user->update([
            'status' => 'active',
        ]);

        return back()->with(
            'status',
            "Akun admin {$user->name} berhasil disetujui."
        );
    }


    // ==========================
    // REJECT / NONAKTIFKAN ADMIN
    // ==========================

    public function demoteAdmin(User $user)
    {
        $nama = $user->name;

        $user->update([
            'role' => 'user',
            'status' => 'active',
        ]);

        return back()->with(
            'status',
            "{$nama} dinonaktifkan sebagai admin dan dikembalikan menjadi user."
        );
    }


    // ==========================
    // EDIT ADMIN
    // ==========================

    public function updateAdmin(Request $request, User $user)
    {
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

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return back()->with(
            'status',
            "Data admin {$user->name} berhasil diperbarui."
        );
    }


    // ==========================
    // HAPUS ADMIN
    // ==========================

    public function destroyAdmin(User $user)
    {
        $nama = $user->name;

        $user->delete();

        return back()->with(
            'status',
            "Akun admin {$nama} berhasil dihapus."
        );
    }
}