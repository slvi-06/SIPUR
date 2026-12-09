<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SpjTemplateExport implements
    FromArray,
    WithHeadings,
    WithStyles,
    WithColumnWidths
{
    public function array(): array
    {
        return [
            [
                'SPJ/2026/001',
                '5.1.02.01',
                'Contoh Uraian Belanja',
                '2',
                'paket',
                '1500000',
            ],
        ];
    }

    public function headings(): array
    {
        return [
            'kode_spj',
            'kode_sub_kegiatan',
            'uraian',
            'volume',
            'satuan',
            'harga_satuan',
            'tanggal_pengajuan',
        ];
    }

    public function styles(
        Worksheet $sheet
    ): array {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                ],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 20,
            'B' => 22,
            'C' => 35,
            'D' => 12,
            'E' => 15,
            'F' => 20,
            'G' => 20,
        ];
    }
}