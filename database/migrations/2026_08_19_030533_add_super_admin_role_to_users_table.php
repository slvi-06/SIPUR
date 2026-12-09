<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(
            "ALTER TABLE users MODIFY COLUMN role ENUM('super_admin','admin','user') NOT NULL DEFAULT 'user'"
        );
    }

    public function down(): void
    {
        // Ubah dulu data super_admin (kalau ada) jadi admin
        // supaya tidak gagal saat enum dikembalikan.
        DB::table('users')
            ->where('role', 'super_admin')
            ->update(['role' => 'admin']);

        DB::statement(
            "ALTER TABLE users MODIFY COLUMN role ENUM('admin','user') NOT NULL DEFAULT 'user'"
        );
    }
};
