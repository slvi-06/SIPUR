<?php

namespace Database\Seeders;

use App\Models\SpjDokumenType;
use Illuminate\Database\Seeder;

class SpjDokumenTypeSeeder extends Seeder
{
    public function run(): void
    {
        $map = [
            // Dokumen Transaksi
            'NOTA'                => 'Dokumen Transaksi',
            'KWITANSI'            => 'Dokumen Transaksi',
            'FAKTUR'              => 'Dokumen Transaksi',
            'BUKTI_TRANSFER'      => 'Dokumen Transaksi',
            'BUKTI_PEMBAYARAN'    => 'Dokumen Transaksi',
            'KUITANSI_PENERIMA'   => 'Dokumen Transaksi',

            // Dokumen Pendukung
            'SPK'                 => 'Dokumen Pendukung',
            'SURAT_PESANAN'       => 'Dokumen Pendukung',
            'BAST'                => 'Dokumen Pendukung',
            'BAP'                 => 'Dokumen Pendukung',

            // Dokumen Administratif
            'SURAT_TUGAS'         => 'Dokumen Administratif',
            'SPPD'                => 'Dokumen Administratif',
            'DAFTAR_HADIR'        => 'Dokumen Administratif',
            'DAFTAR_PENERIMA'     => 'Dokumen Administratif',
            'SURAT_PERNYATAAN'    => 'Dokumen Administratif',

            // Dokumentasi & Pelaporan
            'NOTULEN'             => 'Dokumentasi & Pelaporan',
            'DOKUMENTASI'         => 'Dokumentasi & Pelaporan',
            'FOTO_BUKTI'          => 'Dokumentasi & Pelaporan',
            'LAPORAN'             => 'Dokumentasi & Pelaporan',
            'LPJ'                 => 'Dokumentasi & Pelaporan',
        ];

        foreach ($map as $kode => $kategori) {
            SpjDokumenType::where('kode', $kode)->update(['kategori' => $kategori]);
        }
    }
}