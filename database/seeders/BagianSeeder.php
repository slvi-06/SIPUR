<?php

namespace Database\Seeders;

use App\Models\Bagian;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BagianSeeder extends Seeder
{
    /*
    |--------------------------------------------------------------------------
    | DAFTAR 10 BAGIAN
    |--------------------------------------------------------------------------
    |
    | Nama & urutan disamakan persis dengan pilihan yang sudah ada
    | di dropdown form registrasi (resources/views/auth/signup.blade.php)
    | supaya tidak perlu mengubah tampilan sama sekali.
    |
    */

    public function run()
    {
        $bagians = [
            'PRK',
            'Umum',
            'Hukum',
            'Kesra',
            'Pemerintahan',
            'Prokompim',
            'BPJ',
            'Pembangunan',
            'Perekonomian',
            'Organisasi',
        ];

        foreach ($bagians as $nama) {
            Bagian::firstOrCreate(
                ['slug' => Str::slug($nama)],
                ['nama' => $nama]
            );
        }
    }
}
