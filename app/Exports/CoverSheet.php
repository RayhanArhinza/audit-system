<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CoverSheet implements FromArray, WithTitle, WithStyles
{
    public function title(): string
    {
        return 'Cover';
    }

    public function array(): array
    {
        return [
            ['AUDIT REPORT'],
            ['Financial Statement Audit'],
            [],
            ['Company', 'PT YOUR COMPANY'],
            ['Period', '2024'],
            ['Audit Date', date('Y-m-d')],
            ['Prepared By', 'Internal Audit System'],
            [],
            ['Scope'],
            ['Audit laporan keuangan meliputi neraca, laba rugi, arus kas, ekuitas, dan CALK'],
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Judul besar
        $sheet->mergeCells('A1:D1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 18],
        ]);

        $sheet->mergeCells('A2:D2');
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['size' => 12],
        ]);

        return [];
    }
}