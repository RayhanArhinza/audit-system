<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExecutiveSheet implements FromArray, WithTitle, WithStyles, ShouldAutoSize
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function title(): string
    {
        return 'Executive Summary';
    }

    public function array(): array
    {
        $result = [
            ['EXECUTIVE SUMMARY'],
            [],
            ['Check', 'Status', 'Description']
        ];

        $hasError = false;
        $hasWarning = false;

        foreach ($this->data as $item) {
            $row = json_decode($item->data, true);

            if ($item->status == 'ERROR') $hasError = true;
            if ($item->status == 'WARNING') $hasWarning = true;

            $result[] = [
                $row['check'],
                $item->status,
                $row['description'] ?? '-'
            ];
        }

        // Risk Level
        $risk = 'LOW';
        if ($hasError) $risk = 'HIGH';
        elseif ($hasWarning) $risk = 'MEDIUM';

        // Kesimpulan
        $result[] = [];
        $result[] = ['OVERALL STATUS', $hasError ? 'ERROR' : 'VALID'];
        $result[] = ['RISK LEVEL', $risk];
        $result[] = [];
        $result[] = ['KESIMPULAN'];
        $result[] = [
            $hasError
                ? 'Terdapat anomali, perlu investigasi'
                : 'Laporan keuangan valid dan konsisten'
        ];

        return $result;
    }

    public function styles(Worksheet $sheet)
    {
        // Title
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14]
        ]);

        // Header table
        $sheet->getStyle('A3:C3')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => 'solid',
                'startColor' => ['rgb' => 'D9E1F2']
            ]
        ]);

        // Calculate dynamic row count (header row + data rows)
        $lastDataRow = 3 + count($this->data);

        // Border for data table
        $sheet->getStyle("A3:C{$lastDataRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => 'thin',
                ],
            ],
        ]);

        // Conditional formatting for status column
        foreach ($this->data as $index => $item) {
            $rowNum = 4 + $index; // Starting from row 4 (after header)
            
            $color = 'C6EFCE'; // Green for VALID
            if ($item->status === 'ERROR') {
                $color = 'FFC7CE'; // Red
            } elseif ($item->status === 'WARNING') {
                $color = 'FFEB9C'; // Yellow
            }

            $sheet->getStyle("B{$rowNum}")->applyFromArray([
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => $color]
                ]
            ]);
        }

        return [];
    }
}