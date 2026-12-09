<?php

namespace Database\Seeders;

use App\Models\Spj;
use Illuminate\Database\Seeder;

class SpjSeeder extends Seeder
{
    public function run(): void
    {
        // Biar semua status kebagian datanya (bukan random murni),
        // supaya pas testing kelihatan jelas tiap card kehitung.
        Spj::factory()->count(4)->state(['status' => 'menunggu'])->create();
        Spj::factory()->count(2)->state(['status' => 'revisi'])->create();
        Spj::factory()->count(3)->state(['status' => 'disetujui'])->create();
        Spj::factory()->count(3)->state(['status' => 'cair'])->create();
    }
}