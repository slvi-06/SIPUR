<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| BUAT TABEL bagians
|--------------------------------------------------------------------------
|
| CATATAN PERBAIKAN: model App\Models\Bagian dan
| database\seeders\BagianSeeder sudah ada sejak awal di project ini,
| tapi migration yang benar-benar membuat tabelnya di database
| ternyata TIDAK PERNAH ADA. Akibatnya tabel 'bagians' tidak pernah
| terbentuk, dan BagianSeeder selalu gagal dengan error
| "Base table or view not found: bagians".
|
| Migration ini melengkapi yang kurang tersebut. Diberi timestamp
| SEBELUM migration yang menambahkan 'bagian_id' ke tabel users &
| spjs, supaya tabel 'bagians' sudah pasti ada duluan saat foreign
| key ke tabel ini dibuat.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bagians')) {
            return;
        }

        Schema::create('bagians', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('slug')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bagians');
    }
};
