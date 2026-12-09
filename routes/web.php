<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CaptchaController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\AnggaranController;
use App\Http\Controllers\AnggaranDokumenController;
use App\Http\Controllers\SpjController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\User\AnggaranController as UserAnggaranController;
use App\Http\Controllers\User\LaporanController as UserLaporanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\DokumenTypeController;
use App\Http\Controllers\Admin\RabDetailController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\GuController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\MasterUraianController;
use App\Http\Controllers\SpjLsController;
/*
|--------------------------------------------------------------------------
| HALAMAN AWAL
|--------------------------------------------------------------------------
*/

Route::get('/', function () {

    if (auth()->check()) {

        /** @var \App\Models\User $user */
        $user = auth()->user();

        return redirect()->route(
            $user->dashboardRouteName()
        );
    }

    return view('home');

})->name('home');


/*
|--------------------------------------------------------------------------
| CAPTCHA (GAMBAR 3 KARAKTER) - dibatasi 30x per menit per IP
|--------------------------------------------------------------------------
*/

Route::get('/captcha', [CaptchaController::class, 'image'])
    ->middleware('throttle:30,1')
    ->name('captcha.image');


/*
|--------------------------------------------------------------------------
| LOGIN - POST dibatasi 10x per menit per IP
|--------------------------------------------------------------------------
*/

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('login.process');


/*
|--------------------------------------------------------------------------
| REGISTER
|--------------------------------------------------------------------------
*/

Route::get('/register', [AuthController::class, 'showRegister'])->name('register');

Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:10,1')
    ->name('register.process');


/*
|--------------------------------------------------------------------------
| LUPA PASSWORD / RESET PASSWORD
|--------------------------------------------------------------------------
| Nama route harus persis seperti ini (password.request, password.email,
| password.reset, password.update) karena dipakai Laravel untuk membuat
| tautan di email reset.
| POST dibatasi 5x per menit per IP supaya tidak disalahgunakan
| untuk mengirim email berulang-ulang.
*/

Route::middleware('guest')->group(function () {

    Route::get('/lupa-password', [PasswordResetController::class, 'showLinkRequestForm'])
        ->name('password.request');

    Route::post('/lupa-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])
        ->name('password.reset');

    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:5,1')
        ->name('password.update');

});


/*
|--------------------------------------------------------------------------
| PENDING
|--------------------------------------------------------------------------
*/

Route::get('/pending', [AuthController::class, 'pending'])->name('pending');


/*
|--------------------------------------------------------------------------
| LOGOUT
|--------------------------------------------------------------------------
| Logout resmi lewat POST (tombol di sidebar).
| GET /logout hanya mengalihkan ke login, supaya kalau URL ini dibuka
| langsung / di-refresh tidak muncul halaman error.
*/

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/logout', function () {
    return redirect()->route('login');
});


/*
|--------------------------------------------------------------------------
| SEMUA ROUTE AUTHENTICATED
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {


    /*
    |--------------------------------------------------------------------------
    | DASHBOARD USER
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', function () {

        abort_unless(
            auth()->user()->role === 'user',
            403
        );

        $bagianId = auth()->user()->bagian_id;

        $spjs = \App\Models\Spj::with([
            'subKegiatan.kegiatan',
            'subKegiatans.kegiatan',
        ])
        ->where('bagian_id', $bagianId)
        ->latest()
        ->get();

        $totalSpj = $spjs->count();

        $belumDiperiksa = $spjs
            ->where('status', 'menunggu')
            ->count();

        $revisi = $spjs
            ->where('status', 'revisi')
            ->count();

        $disetujui = $spjs
            ->where('status', 'disetujui')
            ->count();

        $cair = $spjs
            ->where('status', 'cair')
            ->count();

        return view(
            'user.pages.dashboarduser',
            compact(
                'spjs',
                'totalSpj',
                'belumDiperiksa',
                'revisi',
                'disetujui',
                'cair'
            )
        );

    })->name('dashboard');


    /*
    |--------------------------------------------------------------------------
    | USER (ANGGARAN, LAPORAN, SPJ SPMGU, SPJ LS)
    |--------------------------------------------------------------------------
    */

    Route::prefix('user')
        ->name('user.')
        ->group(function () {

            Route::get('/anggaran', [UserAnggaranController::class, 'index'])
                ->name('anggaran.index');

            // Tambah kegiatan (master baru)
            Route::post('/anggaran/kegiatan', [UserAnggaranController::class, 'storeKegiatan'])
                ->name('anggaran.storeKegiatan');

            // Tambah sub kegiatan / ajukan
            Route::post('/anggaran/sub-kegiatan', [UserAnggaranController::class, 'storeSubKegiatan'])
                ->name('anggaran.storeSubKegiatan');

            // Laporan (bagian sendiri)
            Route::get('/laporan', [UserLaporanController::class, 'index'])
                ->name('laporan.index');

            Route::get('/laporan/{kegiatan}/riwayat', [UserLaporanController::class, 'riwayat'])
                ->name('laporan.riwayat');

            // SPJ tahap SPMGU (hanya bagian sendiri) - GET /user/spj-spmgu
            // Memakai view yang sama dengan admin, data dikunci ke bagian_id
            // akun yang login (lihat SpjController@spmguUser).
            Route::get('/spj-spmgu', [SpjController::class, 'spmguUser'])
                ->name('spj.spmgu');

            // SPJ LS (hanya bagian sendiri) - GET /user/spj-ls
            Route::get('/spj-ls', [SpjLsController::class, 'indexUser'])
                ->name('spj.ls');

        });


    /*
    |--------------------------------------------------------------------------
    | SPJ USER
    |--------------------------------------------------------------------------
    */

    Route::get('/spj', [SpjController::class, 'index'])->name('spj.index');

    Route::get('/spj/create', [SpjController::class, 'create'])->name('spj.create');

    Route::post('/spj', [SpjController::class, 'store'])->name('spj.store');

    // Import uraian belanja dari Excel hasil konversi PDF.
    // Kegiatan dan Sub Kegiatan tetap dari dropdown master.
    Route::post('/spj/import-uraian-excel', [SpjController::class, 'importUraianExcel'])
        ->name('spj.import-uraian-excel');

    // Import belanja
    Route::post('/spj/import-belanja', [SpjController::class, 'importBelanja'])
        ->name('spj.import-belanja');

    // Tambah jenis dokumen baru (dari jendela Kelengkapan Dokumen, via fetch)
    Route::post('/spj/dokumen-master', [SpjController::class, 'storeDokumenMaster'])
        ->name('spj.dokumen-master.store');

    // Ajukan kelengkapan dokumen
    Route::post('/spj/{spj}/dokumen-checklist', [SpjController::class, 'submitDokumenChecklist'])
        ->name('spj.dokumenChecklist.submit');

    // Konfirmasi perbaikan dokumen oleh pengaju (checkbox "Sudah saya perbaiki")
    Route::post('/spj/{spj}/dokumen-item/konfirmasi-perbaikan', [SpjController::class, 'konfirmasiPerbaikanDokumen'])
        ->name('spj.dokumenItem.konfirmasiPerbaikan');

    // Tambah dokumen per uraian oleh pengaju (saat revisi)
    Route::post('/spj/{spj}/dokumen-item/tambah', [SpjController::class, 'tambahDokumenItem'])
        ->name('spj.dokumenItem.tambah');

    // Upload / konfirmasi revisi
    Route::post('/spj/{spj}/upload-revisi', [SpjController::class, 'uploadRevisi'])
        ->name('spj.uploadRevisi');

    // Detail SPJ user
    Route::get('/spj/{spj}', [SpjController::class, 'show'])->name('spj.show');

    // Export / import SPJ
    Route::get('/spj-export', [SpjController::class, 'export'])->name('spj.export');

    Route::get('/spj-template', [SpjController::class, 'template'])->name('spj.template');

    Route::post('/spj-import', [SpjController::class, 'import'])->name('spj.import');


    /*
    |--------------------------------------------------------------------------
    | ADMIN DASHBOARD + ADMIN USERS
    |--------------------------------------------------------------------------
    */

    Route::middleware('admin')->group(function () {

        Route::get('/admin/dashboard', [AdminController::class, 'dashboard'])
            ->name('admin.dashboard');

        Route::get('/admin/users', [AdminController::class, 'users'])
            ->name('admin.users');

        Route::patch('/admin/users/{user}/approve', [AdminController::class, 'approve'])
            ->name('admin.users.approve');

        Route::patch('/admin/users/{user}/reject', [AdminController::class, 'reject'])
            ->name('admin.users.reject');

        Route::put('/admin/users/{user}', [AdminController::class, 'updateUser'])
            ->name('admin.users.update');

        Route::patch('/admin/users/{user}/promote', [AdminController::class, 'promoteToAdmin'])
            ->name('admin.users.promote');

        // Jadikan admin (tombol biru di halaman Data User).
        // Memakai promoteToAdmin() yang sama; hanya Super Admin (403 untuk lainnya).
        Route::patch('/admin/users/{user}/make-admin', [AdminController::class, 'promoteToAdmin'])
            ->name('admin.users.make-admin');

        Route::delete('/admin/users/{user}', [AdminController::class, 'destroyUser'])
            ->name('admin.users.destroy');

    });


    /*
    |--------------------------------------------------------------------------
    | NOTIFICATION
    |--------------------------------------------------------------------------
    */

    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');

    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])
        ->name('notifications.read');

    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])
        ->name('notifications.readAll');


    /*
    |--------------------------------------------------------------------------
    | ADMIN  (prefix URL: /admin, prefix name: admin.)
    |--------------------------------------------------------------------------
    */

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('admin')
        ->group(function () {

            // ---- TOTAL ANGGARAN SETDA ----

            // Form "Tambah Total Anggaran" di halaman Kegiatan & Dokumen
            Route::post('/anggaran-master', [AdminController::class, 'storeAnggaranMaster'])
                ->name('anggaran-master.store');

            // Edit total anggaran + pagu Semester 1 & 2 (ikon pensil di kartu)
            Route::patch('/anggaran-master/total', [AnggaranController::class, 'updateTotal'])
                ->name('anggaran-master.updateTotal');


            // ---- DATA ANGGARAN ----
            // Master: DATA KEGIATAN SETDA.xlsx
            // Alur: Kegiatan -> Sub Kegiatan -> Pagu Anggaran (per semester)

            Route::get('/anggaran', [AnggaranController::class, 'index'])
                ->name('anggaran.index');

            // Import master Excel (struktur Kegiatan / Sub Kegiatan)
            Route::post('/anggaran/import', [AnggaranController::class, 'import'])
                ->name('anggaran.import');

            // BARU - Import Master Anggaran (file Excel SPD).
            // Mengisi pagu dasar tiap Sub Kegiatan (dicocokkan lewat kode).
            // Field request: file (xlsx/xls/csv). Dipakai tombol
            // "Import Excel Master" di halaman Kegiatan & Dokumen.
            // Method AnggaranController@importMaster harus ada.
            Route::post('/anggaran/import-master', [AnggaranController::class, 'importMaster'])
                ->name('anggaran.importMaster');

            // BARU - Import URAIAN BELANJA master dari dokumen SPD.
            // Mengisi tabel master_uraian_belanjas (tahun + semester berjalan)
            // yang dibaca tombol "Ambil Data Anggaran" di form Ajukan SPJ.
            // Field request: file_uraian (xlsx/xls/csv).
            // URL: POST /admin/master-uraian/import
            Route::post('/master-uraian/import', [MasterUraianController::class, 'import'])
                ->name('master-uraian.import');

            // Tambah kegiatan (master baru)
            Route::post('/anggaran/kegiatan', [AnggaranController::class, 'storeKegiatan'])
                ->name('anggaran.storeKegiatan');

            // Tambah sub kegiatan (langsung diajukan)
            Route::post('/anggaran/sub-kegiatan', [AnggaranController::class, 'storeSubKegiatan'])
                ->name('anggaran.storeSubKegiatan');

            // Dropdown sub kegiatan (dipakai saat memilih Kegiatan)
            Route::get('/anggaran/kegiatan/{kegiatan}/sub-kegiatan', [AnggaranController::class, 'subKegiatanByKegiatan'])
                ->name('anggaran.subKegiatan');

            // Update pagu satu sub kegiatan
            // (pagu_semesters; sub_kegiatans.pagu_anggaran disinkronkan otomatis)
            Route::patch('/anggaran/sub-kegiatan/{subKegiatan}', [AnggaranController::class, 'update'])
                ->name('anggaran.update');

            // Simpan semua pagu (tombol "Simpan Semua")
            // Request: pagu[sub_kegiatan_id] => nilai. Jika ada yang gagal, tidak ada yang disimpan.
            Route::patch('/anggaran/pagu-semua', [AnggaranController::class, 'updatePaguSemua'])
                ->name('anggaran.updatePaguSemua');

            // Buka semester baru (semester TIDAK berganti otomatis)
            Route::post('/anggaran/semester-baru', [AnggaranController::class, 'bukaSemesterBaru'])
                ->name('anggaran.bukaSemesterBaru');

            // Export anggaran
            Route::get('/anggaran/export', [AnggaranController::class, 'export'])
                ->name('anggaran.export');

            // Detail anggaran
            Route::get('/anggaran/{id}', [AnggaranController::class, 'show'])
                ->name('anggaran.show');

            // Hapus kegiatan
            Route::delete('/anggaran/kegiatan/{kegiatanId}', [AnggaranController::class, 'destroyKegiatan'])
                ->name('anggaran.destroyKegiatan');

            // Hapus anggaran / sub kegiatan
            Route::delete('/anggaran/{id}', [AnggaranController::class, 'destroy'])
                ->name('anggaran.destroy');


            // ---- ADMIN SPJ ----

            // Daftar SPJ (tujuan redirect setelah SPJ dicairkan)
            Route::get('/spj', [SpjController::class, 'index'])
                ->name('spj.index');

            // Daftar SPJ tahap SPMGU (menu sidebar admin)
            // PENTING: harus DI ATAS GET /spj/{spj}, kalau tidak "spmgu" dibaca
            // sebagai ID SPJ dan menghasilkan 404.
            Route::get('/spj/spmgu', [SpjController::class, 'spmgu'])
                ->name('spj.spmgu');

            // Daftar SPJ LS (menu sidebar admin) - GET /admin/spj-ls
            Route::get('/spj-ls', [SpjLsController::class, 'index'])
                ->name('spj.ls');

            // Hapus SPJ dari halaman daftar SPJ LS / SPMGU
            Route::delete('/spj-hapus/{spj}', [SpjController::class, 'destroy'])
                ->name('spj.hapus');

            // Detail SPJ admin
            Route::get('/spj/{spj}', [SpjController::class, 'show'])
                ->name('spj.show');

            // Revisi SPJ (kembalikan ke pengaju)
            Route::post('/spj/{spj}/revisi', [SpjController::class, 'revise'])
                ->name('spj.revise');

            // BARU - Buka kembali SPJ yang sudah disetujui untuk direvisi
            // (tombol "Revisi" di halaman SPJ berstatus Disetujui).
            // Status turun ke 'revisi', belum dikirim ke pengaju.
            Route::patch('/spj/{spj}/buka-revisi', [SpjController::class, 'bukaRevisi'])
                ->name('spj.bukaRevisi');

            // Setujui SPJ
            Route::patch('/spj/{spj}/setujui', [SpjController::class, 'approve'])
                ->name('spj.approve');

            // Cairkan SPJ
            Route::patch('/spj/{spj}/cairkan', [SpjController::class, 'cairkan'])
                ->name('spj.cairkan');

            // SPMGU ditolak
            Route::patch('/spj/{spj}/spmgu-ditolak', [SpjController::class, 'spmguDitolak'])
                ->name('spj.spmgu.ditolak');

            // SPMGU turun (memakai method cairkan() yang sama)
            Route::patch('/spj/{spj}/spmgu-turun', [SpjController::class, 'cairkan'])
                ->name('spj.spmgu.turun');


            // ---- GU (GANTI UANG) & MODAL UANG PERSEDIAAN ----
            // URL /admin/gu/..., nama route admin.gu.*

            Route::post('/gu', [GuController::class, 'store'])->name('gu.store');

            Route::post('/gu/{gu}/tambah', [GuController::class, 'tambah'])->name('gu.tambah');

            // Keluarkan SPJ dari GU (hanya GU Draft / Diajukan, dicek di controller)
            Route::delete('/gu/{gu}/spj', [GuController::class, 'keluarkan'])->name('gu.keluarkan');

            Route::patch('/gu/{gu}/ajukan', [GuController::class, 'ajukan'])->name('gu.ajukan');

            Route::patch('/gu/{gu}/sp2d-cair', [GuController::class, 'cairkan'])->name('gu.cairkan');

            Route::delete('/gu/{gu}', [GuController::class, 'destroy'])->name('gu.destroy');

            Route::post('/uang-persediaan', [GuController::class, 'simpanModalUp'])->name('up.simpan');

            Route::post('/uang-persediaan/isi-ulang', [GuController::class, 'isiUlangUp'])->name('up.isiulang');


            // ---- VERIFIKASI & EDIT DOKUMEN / RAB ----

            // Verifikasi dokumen
            Route::patch('/spj/dokumen/{dokumen}/verifikasi', [SpjController::class, 'verifikasiDokumen'])
                ->name('spj.verifikasiDokumen');

            // Verifikasi item dokumen (JS halaman detail SPJ)
            Route::post('/spj/{spj}/dokumen-item/verify', [SpjController::class, 'verifyDokumenItem'])
                ->name('spj.dokumenItem.verify');

            // Verifikasi item dokumen per baris uraian (RAB detail)
            Route::post('/spj/{spj}/dokumen-item/verify-rab', [SpjController::class, 'verifyRabDokumenItem'])
                ->name('spj.dokumenItem.verifyRab');

            // Update uraian belanja (edit inline kolom "uraian" tabel Rincian Belanja)
            Route::post('/spj/{spj}/uraian', [SpjController::class, 'updateUraian'])
                ->name('spj.uraian.update');

            // Update nominal RAB detail (anggaran / realisasi sebelumnya /
            // realisasi periode ini / sisa anggaran). Sisa anggaran dihitung
            // ulang otomatis di server saat 3 kolom lain diubah.
            Route::post('/spj/{spj}/rab-detail', [SpjController::class, 'updateRabDetail'])
                ->name('spj.rabDetail.update');

            // Update catatan per item dokumen (edit inline kolom "catatan")
            Route::post('/spj/{spj}/dokumen-item/catatan', [SpjController::class, 'updateCatatanDokumen'])
                ->name('spj.dokumenItem.catatan');

            // Update catatan verifikator (level SPJ, autosave saat blur).
            // Murni ketikan verifikator, terpisah dari catatan per dokumen.
            Route::post('/spj/{spj}/catatan-verifikator', [SpjController::class, 'updateCatatanVerifikator'])
                ->name('spj.catatanVerifikator.update');

            // Hapus SPJ
            Route::delete('/spj/{spj}', [SpjController::class, 'destroy'])
                ->name('spj.destroy');


            // ---- RAB DETAIL (KOREKSI OLEH ADMIN) ----

            Route::get('/rab-details/{rabDetail}', [RabDetailController::class, 'show'])
                ->name('rab-details.show');

            Route::put('/rab-details/{rabDetail}', [RabDetailController::class, 'update'])
                ->name('rab-details.update');


            // ---- LAPORAN ----

            Route::get('/laporan', [LaporanController::class, 'index'])
                ->name('laporan.index');

            Route::get('/laporan/{kegiatan}/riwayat', [LaporanController::class, 'riwayat'])
                ->name('laporan.riwayat');

        });


    /*
    |--------------------------------------------------------------------------
    | SUPER ADMIN
    |--------------------------------------------------------------------------
    */

    Route::prefix('superadmin')
        ->name('superadmin.')
        ->middleware('superadmin')
        ->group(function () {

            Route::get('/dashboard', [SuperAdminController::class, 'dashboard'])
                ->name('dashboard');

            // Endpoint JSON polling dashboard Super Admin
            Route::get('/dashboard-data', [SuperAdminController::class, 'dashboardData'])
                ->name('dashboard-data');

            Route::get('/admins', [SuperAdminController::class, 'admins'])
                ->name('admins');

            Route::post('/admins', [SuperAdminController::class, 'storeAdmin'])
                ->name('admins.store');

            Route::patch('/admins/{user}/approve', [SuperAdminController::class, 'approveAdmin'])
                ->name('admins.approve');

            Route::patch('/admins/{user}/demote', [SuperAdminController::class, 'demoteAdmin'])
                ->name('admins.demote');

            Route::put('/admins/{user}', [SuperAdminController::class, 'updateAdmin'])
                ->name('admins.update');

            Route::delete('/admins/{user}', [SuperAdminController::class, 'destroyAdmin'])
                ->name('admins.destroy');

        });


    /*
    |--------------------------------------------------------------------------
    | PROFILE
    |--------------------------------------------------------------------------
    */

    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');

    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');

    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.password.update');


    /*
    |--------------------------------------------------------------------------
    | MESSAGE
    |--------------------------------------------------------------------------
    */

    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');

    Route::get('/messages/create', [MessageController::class, 'create'])->name('messages.create');

    Route::post('/messages', [MessageController::class, 'store'])->name('messages.store');

    Route::get('/messages/{message}', [MessageController::class, 'show'])->name('messages.show');

    Route::post('/messages/{message}/reply', [MessageController::class, 'reply'])
        ->name('messages.reply');


    /*
    |--------------------------------------------------------------------------
    | JENIS DOKUMEN
    |--------------------------------------------------------------------------
    */

    Route::get('/dokumen-jenis', [DokumenTypeController::class, 'index'])
        ->name('dokumen-types.index');

    Route::post('/dokumen-jenis', [DokumenTypeController::class, 'store'])
        ->name('dokumen-types.store');

    Route::put('/dokumen-jenis/{dokumenType}', [DokumenTypeController::class, 'update'])
        ->name('dokumen-types.update');

    Route::delete('/dokumen-jenis/{dokumenType}', [DokumenTypeController::class, 'destroy'])
        ->name('dokumen-types.destroy');


    /*
    |--------------------------------------------------------------------------
    | DOKUMEN ANGGARAN (GLOBAL, SEMUA ROLE)
    |--------------------------------------------------------------------------
    | Tidak terikat ke Kegiatan/Sub Kegiatan tertentu.
    | Semua role boleh menambah dan melihat.
    | Hapus: admin/super_admin bebas, user hanya miliknya sendiri
    | (diatur di AnggaranDokumenController).
    */

    Route::post('/anggaran-dokumen', [AnggaranDokumenController::class, 'store'])
        ->name('anggaran-dokumen.store');

    Route::delete('/anggaran-dokumen/{anggaranDokumen}', [AnggaranDokumenController::class, 'destroy'])
        ->name('anggaran-dokumen.destroy');


    /*
    |--------------------------------------------------------------------------
    | PUSH NOTIFICATION
    |--------------------------------------------------------------------------
    */

    Route::post('/push/subscribe', [PushSubscriptionController::class, 'store'])
        ->name('push.subscribe');

    Route::post('/push/unsubscribe', [PushSubscriptionController::class, 'destroy'])
        ->name('push.unsubscribe');

    Route::get('/notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');

});