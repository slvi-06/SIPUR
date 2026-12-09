<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use App\Notifications\SipurWebPush;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    public function sendToBagian(
        string $bagian,
        string $type,
        string $title,
        string $message,
        ?string $relatedType = null,
        ?int $relatedId = null,
        ?int $excludeUserId = null
    ) {
        $bagianModel = \App\Models\Bagian::findByName($bagian);

        if (! $bagianModel) {
            return;
        }

        $query = User::where('bagian_id', $bagianModel->id);

        if ($excludeUserId) {
            $query->where('id', '!=', $excludeUserId);
        }

        $users = $query->get();

        foreach ($users as $user) {
            $this->createAndPush($user, $bagian, $type, $title, $message, $relatedType, $relatedId);
        }
    }

    public function sendToUser(
        User $user,
        string $type,
        string $title,
        string $message,
        ?string $relatedType = null,
        ?int $relatedId = null
    ) {
        $this->createAndPush($user, $user->bagian, $type, $title, $message, $relatedType, $relatedId);
    }

    public function sendToRole(
        string $role,
        string $type,
        string $title,
        string $message,
        ?string $relatedType = null,
        ?int $relatedId = null
    ) {
        $users = User::where('role', $role)->get();

        foreach ($users as $user) {
            $this->createAndPush($user, $user->bagian, $type, $title, $message, $relatedType, $relatedId);
        }
    }

    /**
     * Pintu tunggal semua notifikasi SIPUR:
     * 1) simpan ke tabel notifikasi (untuk lonceng di aplikasi)
     * 2) kirim web push ke semua perangkat milik penerima
     */
    protected function createAndPush(
        User $user,
        ?string $bagian,
        string $type,
        string $title,
        string $message,
        ?string $relatedType,
        ?int $relatedId
    ) {
        $notification = Notification::create([
            'recipient_id' => $user->id,
            'bagian'       => $bagian,
            'type'         => $type,
            'title'        => $title,
            'message'      => $message,
            'related_type' => $relatedType,
            'related_id'   => $relatedId,
            'read_at'      => null,
        ]);

        $this->push($user, $notification);

        return $notification;
    }

    /**
     * Kirim web push. Kegagalan push TIDAK boleh menggagalkan aksi utama
     * (Setujui, Revisi, dll.), jadi semua error cuma dicatat di log.
     */
    protected function push(User $user, Notification $notification): void
    {
        try {
            // Penerima belum punya perangkat terdaftar: tidak ada yang dikirim
            if (! $user->pushSubscriptions()->exists()) {
                return;
            }

            $user->notify(new SipurWebPush(
                $notification->title,
                $notification->message,
                $this->resolveUrl($user, $notification->related_type, $notification->related_id)
            ));
        } catch (\Throwable $e) {
            Log::warning('Web push gagal dikirim', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);
        }
    }

    /**
     * Halaman yang dibuka saat popup notifikasi diklik.
     * Sesuaikan dengan route SIPUR, misalnya:
     *
     *   if ($relatedType === 'spj' && $relatedId) {
     *       return url('/admin/spj/' . $relatedId);
     *   }
     */
    protected function resolveUrl(User $user, ?string $relatedType, ?int $relatedId): string
    {
        return url('/dashboard');
    }
}