<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| dokumen_diupdate_at
|--------------------------------------------------------------------------
|
| Menandai kapan TERAKHIR KALI pengaju mengubah nilai (ada/catatan) pada
| sebuah SpjDokumenItem yang SEBELUMNYA sudah pernah diverifikasi admin.
|
| Dipakai untuk membedakan 3 keadaan di kolom "Status Verifikasi"
| (backend.spj.show, bagian D):
|
|   - Belum Diverifikasi : diverifikasi_at masih NULL (belum pernah
|                           diperiksa admin sama sekali).
|
|   - Diperbarui          : diverifikasi_at SUDAH pernah terisi, TAPI
|                           dokumen_diupdate_at lebih baru dari
|                           diverifikasi_at -- artinya pengaju mengubah
|                           dokumen ini SETELAH admin sempat
|                           memverifikasinya. Perlu diperiksa ulang.
|
|   - Terverifikasi       : diverifikasi_at terisi dan (dokumen_diupdate_at
|                           kosong ATAU tidak lebih baru dari
|                           diverifikasi_at) -- verifikasi admin masih
|                           berlaku atas nilai yang ada sekarang.
|
| Kolom ini HANYA diisi dari sisi pengaju (SpjController::submitDokumenChecklist),
| dan otomatis "kalah" lagi begitu admin memverifikasi ulang (diverifikasi_at
| ikut diperbarui jadi now() lewat SpjController::verifyDokumenItem, sehingga
| diverifikasi_at > dokumen_diupdate_at lagi dan badge balik ke
| "Terverifikasi").
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spj_dokumen_items', function (Blueprint $table) {
            $table->timestamp('dokumen_diupdate_at')
                ->nullable()
                ->after('diverifikasi_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('spj_dokumen_items', function (Blueprint $table) {
            $table->dropColumn('dokumen_diupdate_at');
        });
    }
};