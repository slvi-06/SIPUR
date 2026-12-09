<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| GANTI KOLOM 'bagian' (STRING BEBAS) -> 'bagian_id' (FOREIGN KEY)
|--------------------------------------------------------------------------
|
| Sebelumnya kolom 'bagian' di tabel users diisi bebas (user ketik
| sendiri), tidak tersambung ke tabel 'bagians'. Ini membuat fitur
| "hak akses per Bagian" tidak bisa diandalkan (nama bisa typo,
| beda kapitalisasi, dsb).
|
| Migration ini mengganti kolom tersebut dengan 'bagian_id' yang
| benar-benar merujuk ke tabel 'bagians'.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {

            if (Schema::hasColumn('users', 'bagian')) {
                $table->dropColumn('bagian');
            }

            if (!Schema::hasColumn('users', 'bagian_id')) {
                $table->foreignId('bagian_id')
                    ->nullable()
                    ->after('name')
                    ->constrained('bagians')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {

            if (Schema::hasColumn('users', 'bagian_id')) {
                $table->dropConstrainedForeignId('bagian_id');
            }

            if (!Schema::hasColumn('users', 'bagian')) {
                $table->string('bagian')->nullable()->after('name');
            }
        });
    }
};
