<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\SpjNotification;
use Illuminate\Support\Facades\Notification as NotificationFacade;

/**
 * Helper kecil untuk kirim notifikasi push SPJ.
 *
 * Semua method dibungkus try/catch: kalau push gagal (misalnya endpoint
 * kedaluwarsa atau VAPID belum diisi), proses SPJ tetap jalan normal
 * dan errornya hanya dicatat di log.
 *
 * Contoh pemakaian di SpjController:
 *
 *   use App\Support\SpjPush;
 *
 *   SpjPush::keAdmin('SPJ Baru Diajukan', 'Ada SPJ baru menunggu verifikasi.', route('spj.index'));
 *   SpjPush::keUserId($spj->user_id, 'SPJ Disetujui', 'SPJ kamu telah disetujui.', route('spj.index'));
 */
class SpjPush
{
    /**
     * Kirim ke semua admin dan super_admin.
     */
    public static function keAdmin(string $judul, string $isi, ?string $url = null): void
    {
        try {
            $admins = User::whereIn('role', ['admin', 'super_admin'])->get();

            if ($admins->isEmpty()) {
                return;
            }

            // Pakai alias facade: di project ini ada model App\Models\Notification
            NotificationFacade::send($admins, new SpjNotification($judul, $isi, $url));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Kirim ke satu user (objek User).
     */
    public static function keUser(?User $user, string $judul, string $isi, ?string $url = null): void
    {
        if (!$user) {
            return;
        }

        try {
            $user->notify(new SpjNotification($judul, $isi, $url));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Kirim ke satu user berdasarkan id (misalnya kolom pemilik SPJ).
     */
    public static function keUserId($userId, string $judul, string $isi, ?string $url = null): void
    {
        if (!$userId) {
            return;
        }

        self::keUser(User::find($userId), $judul, $isi, $url);
    }
}