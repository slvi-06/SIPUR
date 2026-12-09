<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {

            if (!Schema::hasColumn('notifications', 'related_id')) {
                $table->unsignedBigInteger('related_id')
                    ->nullable()
                    ->after('data');
            }

            if (!Schema::hasColumn('notifications', 'related_type')) {
                $table->string('related_type')
                    ->nullable()
                    ->after('related_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {

            if (Schema::hasColumn('notifications', 'related_type')) {
                $table->dropColumn('related_type');
            }

            if (Schema::hasColumn('notifications', 'related_id')) {
                $table->dropColumn('related_id');
            }
        });
    }
};