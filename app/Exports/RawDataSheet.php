<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RawDataSheet implements FromArray, WithTitle, WithStyles, ShouldAutoSize
{
    protected $title;
    protected $data;

    public function __construct($title, $data)
    {
        // Excel memiliki limit maksimal 31 karakter untuk nama sheet
        $this->title = substr($title, 0, 31);
        $this->data = $data;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function array(): array
    {
        return $this->data;
    }

    public function styles(Worksheet $sheet)
    {
        // Format baris pertama (header) agar tebal dan berwarna agar lebih rapi
        $sheet->getStyle('A1:Z1')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => 'solid',
                'startColor' => ['rgb' => 'E2EFDA'] // Hijau muda soft
            ]
        ]);

        return [];
    }
}