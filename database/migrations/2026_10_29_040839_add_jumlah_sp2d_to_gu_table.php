<?php

use App\Models\Gu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tabel = (new Gu)->getTable();

        if (! Schema::hasColumn($tabel, 'jumlah_sp2d')) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->decimal('jumlah_sp2d', 15, 2)->nullable();
            });
        }
    }

    public function down(): void
    {
        $tabel = (new Gu)->getTable();

        if (Schema::hasColumn($tabel, 'jumlah_sp2d')) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->dropColumn('jumlah_sp2d');
            });
        }
    }
};