<?php

namespace App\Helpers;

use App\Models\Notification;
use App\Models\User;

class NotificationHelper
{
    /*
    |--------------------------------------------------------------------------
    | KIRIM NOTIFIKASI KE USER TERTENTU
    |--------------------------------------------------------------------------
    */

    public static function sendToUser(
        int $userId,
        string $type,
        string $title,
        string $message,
        array $data = []
    ): Notification {

        return Notification::create([
            'recipient_id' => $userId,
            'type'         => $type,
            'title'        => $title,
            'message'      => $message,
            'data'         => $data,
            'read_at'      => null,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | KIRIM NOTIFIKASI KE SEMUA ADMIN
    |--------------------------------------------------------------------------
    */

    public static function sendToAdmins(
        string $type,
        string $title,
        string $message,
        array $data = []
    ): void {

        $admins = User::whereIn('role', [
            'admin',
            'superadmin',
        ])->get();

        foreach ($admins as $admin) {

            self::sendToUser(
                $admin->id,
                $type,
                $title,
                $message,
                $data
            );
        }
    }


    /*
    |--------------------------------------------------------------------------
    | ICON NOTIFIKASI
    |--------------------------------------------------------------------------
    */

    public static function icon(string $type): string
    {
        return match ($type) {

            'user_register'
                => '<i class="fa fa-user-plus text-primary"></i>',

            'user_approved'
                => '<i class="fa fa-user-check text-success"></i>',

            'user_rejected'
                => '<i class="fa fa-user-times text-danger"></i>',

            'kegiatan'
                => '<i class="fa fa-clipboard-list text-warning"></i>',

            'anggaran'
                => '<i class="fa fa-money-bill-wave text-success"></i>',

            'spj'
                => '<i class="fa fa-file-invoice text-info"></i>',

            'revisi'
                => '<i class="fa fa-redo text-danger"></i>',

            'disetujui'
                => '<i class="fa fa-check-circle text-success"></i>',

            'cair'
                => '<i class="fa fa-money-check-alt text-success"></i>',

            default
                => '<i class="fa fa-bell text-secondary"></i>',
        };
    }


    /*
    |--------------------------------------------------------------------------
    | LABEL TYPE
    |--------------------------------------------------------------------------
    */

    public static function label(string $type): string
    {
        return match ($type) {

            'user_register'
                => 'Pendaftaran Akun',

            'user_approved'
                => 'Akun Disetujui',

            'user_rejected'
                => 'Akun Ditolak',

            'kegiatan'
                => 'Kegiatan',

            'anggaran'
                => 'Anggaran',

            'spj'
                => 'SPJ Baru',

            'revisi'
                => 'Revisi SPJ',

            'disetujui'
                => 'SPJ Disetujui',

            'cair'
                => 'SPJ Cair',

            default
                => 'Informasi',

        };
    }


    /*
    |--------------------------------------------------------------------------
    | CEK APAKAH NOTIFIKASI MILIK ADMIN
    |--------------------------------------------------------------------------
    */

    public static function isAdminNotification(Notification $notification): bool
    {
        $user = User::find($notification->recipient_id);

        if (!$user) {
            return false;
        }

        return in_array($user->role, [
            'admin',
            'superadmin',
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | CEK APAKAH NOTIFIKASI MILIK USER BIASA
    |--------------------------------------------------------------------------
    */

    public static function isUserNotification(Notification $notification): bool
    {
        $user = User::find($notification->recipient_id);

        if (!$user) {
            return false;
        }

        return $user->role === 'user';
    }
}