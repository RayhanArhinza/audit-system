<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class DetailSheet implements FromArray, WithTitle, WithStyles, ShouldAutoSize, WithColumnFormatting
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function title(): string
    {
        return 'Detail Audit';
    }

    public function array(): array
    {
        $result = [
            ['CHECK', 'FIELD', 'VALUE', 'STATUS']
        ];

        foreach ($this->data as $item) {
            $row = json_decode($item->data, true);

            foreach ($row as $key => $val) {
                if (!in_array($key, ['check', 'description'])) {
                    $result[] = [
                        $row['check'],
                        $key,
                        $val,
                        $item->status
                    ];
                }
            }
        }

        return $result;
    }

    public function styles(Worksheet $sheet)
    {
        // Header
        $sheet->getStyle('A1:D1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => 'solid',
                'startColor' => ['rgb' => '4F81BD']
            ]
        ]);

        // Calculate total rows dynamically
        $totalRows = 1; // Header row
        foreach ($this->data as $item) {
            $row = json_decode($item->data, true);
            foreach ($row as $key => $val) {
                if (!in_array($key, ['check', 'description'])) {
                    $totalRows++;
                }
            }
        }

        // Border - dynamic range
        $sheet->getStyle("A1:D{$totalRows}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => 'thin',
                ],
            ],
        ]);

        // Freeze header
        $sheet->freezePane('A2');

        return [];
    }

    public function columnFormats(): array
    {
        return [
            'C' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
        ];
    }
}