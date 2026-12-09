<?php

/*
| Periode awal pagu. Hanya dipakai SEKALI, saat belum ada data pagu semester.
| Setelah itu semester berganti lewat tombol "Buka Semester Baru".
|
| Isi di .env kalau periode saat ini bukan "Semester 1 tahun ini":
|   PAGU_TAHUN_AWAL=2026
|   PAGU_SEMESTER_AWAL=2
*/

return [
    'tahun_awal' => env('PAGU_TAHUN_AWAL'),
    'semester_awal' => (int) env('PAGU_SEMESTER_AWAL', 1),
];