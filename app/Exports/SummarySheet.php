<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SummarySheet implements FromArray, WithTitle, WithStyles, ShouldAutoSize
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function title(): string
    {
        return 'Summary';
    }

    public function array(): array
    {
        $result = [
            ['AUDIT CHECK', 'STATUS', 'DESCRIPTION']
        ];

        foreach ($this->data as $item) {
            $row = json_decode($item->data, true);

            $result[] = [
                $row['check'],
                $item->status,
                $row['description']
            ];
        }

        return $result;
    }

    public function styles(Worksheet $sheet)
    {
        // Header bold + warna
        $sheet->getStyle('A1:C1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => 'solid',
                'startColor' => ['rgb' => '4F81BD']
            ]
        ]);

        return [];
    }
}