<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class ExecutiveSheet implements FromArray, WithTitle, WithStyles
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
            $status = strtoupper(trim($item->status));

            if ($status === 'ERROR') $hasError = true;
            if ($status === 'WARNING') $hasWarning = true;

            $result[] = [
                $row['check'] ?? '-',
                $status,
                $row['description'] ?? '-'
            ];
        }

        $risk = 'LOW';
        if ($hasError) $risk = 'HIGH';
        elseif ($hasWarning) $risk = 'MEDIUM';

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
        // Header style
        $sheet->getStyle('A3:C3')->getFont()->setBold(true);

        // 🔥 CONDITIONAL FORMATTING (INI YANG BENAR)
        $range = "B4:B" . (3 + count($this->data));

        $valid = new Conditional();
        $valid->setConditionType(Conditional::CONDITION_CONTAINSTEXT);
        $valid->setOperatorType(Conditional::OPERATOR_CONTAINSTEXT);
        $valid->setText("VALID");
        $valid->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('C6EFCE');

        $warning = new Conditional();
        $warning->setConditionType(Conditional::CONDITION_CONTAINSTEXT);
        $warning->setOperatorType(Conditional::OPERATOR_CONTAINSTEXT);
        $warning->setText("WARNING");
        $warning->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('FFEB9C');

        $error = new Conditional();
        $error->setConditionType(Conditional::CONDITION_CONTAINSTEXT);
        $error->setOperatorType(Conditional::OPERATOR_CONTAINSTEXT);
        $error->setText("ERROR");
        $error->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('FFC7CE');

        $sheet->getStyle($range)->setConditionalStyles([$valid, $warning, $error]);

        return [];
    }
}