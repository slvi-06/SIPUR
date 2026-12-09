<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | INDEX
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        $notifications = Notification::where(
            'recipient_id',
            Auth::id()
        )
            ->latest()
            ->paginate(15);

        return view(
            'notifications.index',
            compact('notifications')
        );
    }


    /*
    |--------------------------------------------------------------------------
    | MARK AS READ
    |--------------------------------------------------------------------------
    */

    public function read($id)
    {
        $notification = Notification::where(
            'id',
            $id
        )
            ->where(
                'recipient_id',
                Auth::id()
            )
            ->firstOrFail();

        if (!$notification->read_at) {
            $notification->update([
                'read_at' => now(),
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | JIKA TERKAIT SPJ
        |--------------------------------------------------------------------------
        */

        if (
            $notification->related_type === 'spj'
            &&
            $notification->related_id
        ) {
            return redirect()->route(
                'spj.show',
                $notification->related_id
            );
        }

        return redirect()->route(
            'notifications.index'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | MARK ALL AS READ
    |--------------------------------------------------------------------------
    */

    public function readAll()
    {
        Notification::where(
            'recipient_id',
            Auth::id()
        )
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
            ]);

        return back()->with(
            'success',
            'Semua notifikasi telah dibaca.'
        );
    }
}