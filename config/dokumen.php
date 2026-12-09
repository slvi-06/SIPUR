<?php

// SESUAIKAN: ini contoh struktur & isi. Kode `key` harus unik se-file
// karena dipakai sebagai kunci JSON (dokumen_json) yang disimpan per baris
// Uraian Belanja, dan nanti sebagai isi kolom `dokumen_key` di tabel
// spj_uraian_dokumen. Kalau key sudah pernah dipakai di data lama, JANGAN
// diganti-ganti lagi supaya data lama tetap terbaca.
//
// Field per item:
// - key            : identifier unik, snake_case, dipakai sebagai dokumen_key
// - nama            : label yang tampil di modal
// - deskripsi       : keterangan singkat di bawah nama
// - wajib           : true/false, tampilkan badge "WAJIB" (opsional dipakai
//                      untuk validasi submit di controller/JS kalau perlu)
// - default_jumlah  : nilai awal counter saat dokumen pertama kali dicentang

return [

    [
        'kategori' => 'DOKUMEN TRANSAKSI',
        'items' => [
            [
                'key' => 'nota_bukti_pembelian',
                'nama' => 'Nota / Bukti Pembelian',
                'deskripsi' => 'Dokumen pendukung untuk melengkapi pengajuan SPJ.',
                'wajib' => true,
                'default_jumlah' => 1,
            ],
            [
                'key' => 'kwitansi_pembayaran',
                'nama' => 'Kwitansi Pembayaran',
                'deskripsi' => 'Dokumen pendukung untuk melengkapi pengajuan SPJ.',
                'wajib' => true,
                'default_jumlah' => 1,
            ],
            [
                'key' => 'faktur_invoice',
                'nama' => 'Faktur / Invoice',
                'deskripsi' => 'Dokumen pendukung untuk melengkapi pengajuan SPJ.',
                'wajib' => false,
                'default_jumlah' => 1,
            ],
            [
                'key' => 'bukti_transfer',
                'nama' => 'Bukti Transfer',
                'deskripsi' => 'Dokumen pendukung untuk melengkapi pengajuan SPJ.',
                'wajib' => false,
                'default_jumlah' => 1,
            ],
            [
                'key' => 'bukti_pembayaran',
                'nama' => 'Bukti Pembayaran',
                'deskripsi' => 'Dokumen pendukung untuk melengkapi pengajuan SPJ.',
                'wajib' => false,
                'default_jumlah' => 1,
            ],
            [
                'key' => 'dokumen_transaksi_lainnya',
                'nama' => 'Dokumen Transaksi Lainnya',
                'deskripsi' => 'Dokumen pendukung tambahan di luar daftar utama.',
                'wajib' => false,
                'default_jumlah' => 1,
            ],
        ],
    ],

    [
        'kategori' => 'DOKUMEN PELAKSANAAN',
        'items' => [
            [
                'key' => 'laporan_kegiatan',
                'nama' => 'Laporan Kegiatan',
                'deskripsi' => 'Dokumen pendukung untuk melengkapi pengajuan SPJ.',
                'wajib' => false,
                'default_jumlah' => 1,
            ],
            [
                'key' => 'foto_dokumentasi',
                'nama' => 'Foto Dokumentasi',
                'deskripsi' => 'Dokumen pendukung untuk melengkapi pengajuan SPJ.',
                'wajib' => false,
                'default_jumlah' => 1,
            ],
            [
                'key' => 'daftar_hadir',
                'nama' => 'Daftar Hadir',
                'deskripsi' => 'Dokumen pendukung untuk melengkapi pengajuan SPJ.',
                'wajib' => false,
                'default_jumlah' => 1,
            ],
        ],
    ],

    // SESUAIKAN: tambah kategori lain di sini sampai total 20 item
    // sesuai kebutuhan (mis. DOKUMEN ADMINISTRATIF, DOKUMEN LAINNYA, dst),
    // dengan pola yang sama seperti dua kategori di atas.

];