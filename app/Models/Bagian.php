<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bagian extends Model
{
    protected $fillable = ['nama', 'slug'];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    // FIX: relasi baru -- dibutuhkan supaya SpjController@create()
    // bisa mengambil daftar Kegiatan/Sub Kegiatan milik Bagian
    // tertentu langsung dari sisi Bagian (Bagian::find($id)->subKegiatans).
    public function subKegiatans()
    {
        return $this->hasMany(SubKegiatan::class);
    }

    /*
    |--------------------------------------------------------------------------
    | CARI BAGIAN BERDASARKAN NAMA (case-insensitive)
    |--------------------------------------------------------------------------
    |
    | Dipakai karena beberapa form lama (register, edit user, edit profil)
    | masih mengirim nama bagian dalam bentuk teks (dari dropdown statis),
    | bukan bagian_id langsung.
    |
    */

    public static function findByName(?string $nama): ?self
    {
        if (! $nama || trim($nama) === '') {
            return null;
        }

        return static::whereRaw('LOWER(nama) = ?', [strtolower(trim($nama))])->first();
    }
}