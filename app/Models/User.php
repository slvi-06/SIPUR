<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use NotificationChannels\WebPush\HasPushSubscriptions;
use App\Models\Notification;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasPushSubscriptions;


    // ==========================
    // DATA YANG BOLEH DIISI
    // ==========================

    protected $fillable = [
    'nip',
    'name',
    'bagian_id',
    'email',
    'password',
    'role',
    'status',
    'photo',
];


    // ==========================
    // DATA YANG DISEMBUNYIKAN
    // ==========================

    protected $hidden = [
        'password',
        'remember_token',
    ];


    // ==========================
    // CEK ADMIN
    // ==========================

    public function isAdmin()
    {
        return $this->role === 'admin';
    }


    // ==========================
    // CEK SUPER ADMIN
    // ==========================

    public function isSuperAdmin()
    {
        return $this->role === 'super_admin';
    }


    // ==========================
    // CEK ADMIN / SUPER ADMIN
    // (Punya hak akses setingkat admin ke atas)
    // ==========================

    public function isAdminOrAbove()
    {
        return in_array($this->role, ['admin', 'super_admin']);
    }


    // ==========================
    // ROUTE DASHBOARD SESUAI ROLE
    // ==========================

    public function dashboardRouteName()
    {
        return match ($this->role) {
            'super_admin' => 'superadmin.dashboard',
            'admin' => 'admin.dashboard',
            default => 'dashboard',
        };
    }



/*
|--------------------------------------------------------------------------
| PESAN TERKIRIM
|--------------------------------------------------------------------------
*/

public function sentMessages()
{
    return $this->hasMany(
        \App\Models\Message::class,
        'sender_id'
    );
}


/*
|--------------------------------------------------------------------------
| PESAN MASUK
|--------------------------------------------------------------------------
*/

public function receivedMessages()
{
    return $this->hasMany(
        \App\Models\Message::class,
        'recipient_id'
    );
}


/*
|--------------------------------------------------------------------------
| JUMLAH PESAN BELUM DIBACA
|--------------------------------------------------------------------------
*/

public function unreadMessagesCount()
{
    return $this->receivedMessages()
        ->whereNull('read_at')
        ->count();
}

public function bagian()
{
    return $this->belongsTo(Bagian::class);
}


// ==========================
// NAMA BAGIAN (STRING)
// ==========================
//
// Accessor kompatibilitas: banyak kode & view lama memakai
// $user->bagian sebagai teks nama bagian (peninggalan saat
// kolomnya masih string). Sekarang datanya berupa relasi
// (bagian_id -> tabel bagians), jadi accessor ini yang
// menerjemahkannya balik jadi nama, supaya kode lama tidak
// perlu diubah satu per satu.
//
// Untuk akses relasi Bagian secara utuh (misal eager load
// ->with('bagian')), tetap pakai method bagian() di atas.

public function getBagianAttribute()
{
    return optional($this->getRelationValue('bagian'))->nama;
}

public function notifications()
{
    return $this->hasMany(Notification::class, 'recipient_id');
}

}