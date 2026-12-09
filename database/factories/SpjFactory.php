<?php

namespace Database\Factories;

use App\Models\Spj;
use App\Models\SubKegiatan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SpjFactory extends Factory
{
    protected $model = Spj::class;

    public function definition(): array
    {
        // Status yang dipakai di halaman SPJ:
        // menunggu_verifikasi, revisi, disetujui, cair
        $status = $this->faker->randomElement([
            'menunggu',
            'revisi',
            'disetujui',
            'cair',
        ]);

        $tanggalPengajuan = $this->faker->dateTimeBetween('-2 months', 'now');

        // Ambil id random dari data yang sudah ada.
        // Kalau tabelnya masih kosong, fallback bikin 1 record baru.
        $subKegiatanId = SubKegiatan::inRandomOrder()->value('id')
            ?? SubKegiatan::factory()->create()->id;

        $userId = User::inRandomOrder()->value('id')
            ?? User::factory()->create()->id;

        $verifikatorId = User::inRandomOrder()->value('id') ?? $userId;

        $data = [
            'kode_spj' => 'SPJ-' . now()->format('Y') . '-' . str_pad(
                (string) $this->faker->unique()->numberBetween(1, 9999),
                4,
                '0',
                STR_PAD_LEFT
            ),
            'sub_kegiatan_id' => $subKegiatanId,
            'user_id' => $userId,
            'tanggal_pengajuan' => $tanggalPengajuan,
            'status' => $status,
            'catatan_revisi' => null,
            'diverifikasi_at' => null,
            'diverifikasi_oleh' => null,
            'disetujui_at' => null,
            'disetujui_oleh' => null,
            'dicairkan_at' => null,
        ];

        // Isi kolom pendukung sesuai status, biar datanya masuk akal
        // ketika dicek di alur verifikasi/persetujuan/pencairan.
        if (in_array($status, ['revisi', 'disetujui', 'cair'])) {
            $data['diverifikasi_at'] = $this->faker->dateTimeBetween($tanggalPengajuan, 'now');
            $data['diverifikasi_oleh'] = $verifikatorId;
        }

        if ($status === 'revisi') {
            $data['catatan_revisi'] = $this->faker->randomElement([
                'Nominal pada kwitansi tidak sesuai dengan lampiran.',
                'Dokumen pendukung belum lengkap, mohon dilengkapi.',
                'Tanggal transaksi tidak sesuai periode kegiatan.',
            ]);
        }

        if (in_array($status, ['disetujui', 'cair'])) {
            $data['disetujui_at'] = $this->faker->dateTimeBetween($data['diverifikasi_at'], 'now');
            $data['disetujui_oleh'] = $verifikatorId;
        }

        if ($status === 'cair') {
            $data['dicairkan_at'] = $this->faker->dateTimeBetween($data['disetujui_at'], 'now');
        }

        return $data;
    }
}