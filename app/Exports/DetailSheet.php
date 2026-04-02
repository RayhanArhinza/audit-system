<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class DetailSheet extends DefaultValueBinder implements FromArray, WithTitle, WithCustomValueBinder
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function title(): string
    {
        return 'DETAIL_AUDIT';
    }

    /**
     * 🔥 CUSTOM VALUE BINDER - HANDLE FORMULA
     */
    public function bindValue(Cell $cell, $value)
    {
        // Jika value dimulai dengan '=', anggap sebagai formula
        if (is_string($value) && isset($value[0]) && $value[0] === '=') {
            $cell->setValueExplicit($value, DataType::TYPE_FORMULA);
            return true;
        }

        // Default binding untuk value lainnya
        return parent::bindValue($cell, $value);
    }

    public function array(): array
    {
        $result = [
            ['CHECK', 'FIELD', 'VALUE', 'STATUS']
        ];

        foreach ($this->data as $item) {

            $row = json_decode($item->data, true);

            foreach ($row as $key => $val) {

                // Skip kolom metadata
                if (in_array($key, ['check', 'description', 'source'])) continue;

                // 🔥 AMBIL FORMULA DARI SOURCE
                $formula = $row['source'][$key] ?? null;

                // 🔥 JIKA ADA FORMULA, GUNAKAN FORMULA. JIKA TIDAK, GUNAKAN VALUE
                if ($formula && (str_contains($formula, '!') || str_starts_with($formula, 'SUM') || str_starts_with($formula, 'ABS') || str_starts_with($formula, 'COUNTA'))) {
                    $value = "=" . $formula;
                } else {
                    $value = $val;
                }

                $result[] = [
                    $row['check'] ?? '-',
                    $key,
                    $value,  // 🔥 INI AKAN JADI FORMULA ATAU VALUE
                    strtoupper(trim($item->status))
                ];
            }
        }

        return $result;
    }
}