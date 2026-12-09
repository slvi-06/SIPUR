<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    /**
     * Simpan subscription push milik user yang sedang login.
     * Dipanggil oleh public/js/push.js saat user klik "Aktifkan Notifikasi".
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'endpoint'    => 'required|url|max:500',
            'keys.p256dh' => 'required|string',
            'keys.auth'   => 'required|string',
            'encoding'    => 'nullable|string',
        ]);

        $request->user()->updatePushSubscription(
            $data['endpoint'],
            $data['keys']['p256dh'],
            $data['keys']['auth'],
            $data['encoding'] ?? 'aesgcm'
        );

        return response()->json(['success' => true]);
    }

    /**
     * Hapus subscription (user klik "Nonaktifkan Notifikasi").
     */
    public function destroy(Request $request)
    {
        $data = $request->validate([
            'endpoint' => 'required|url',
        ]);

        $request->user()->deletePushSubscription($data['endpoint']);

        return response()->json(['success' => true]);
    }
}