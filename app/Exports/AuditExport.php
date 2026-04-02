<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AuditExport implements WithMultipleSheets
{
    protected $data;
    protected $paths;
    protected $type;

    public function __construct($data, $paths, $type)
    {
        $this->data  = $data;
        $this->paths = $paths;
        $this->type  = $type;
    }

    public function sheets(): array
    {
        $sheets = [];

        // ✅ SUMMARY
        $sheets[] = new ExecutiveSheet($this->data);
        $sheets[] = new SummarySheet($this->data);

        // ✅ DETAIL (INI SUMBER SEMUA FORMULA)
        $sheets[] = new DetailSheet($this->data);

        // ✅ RAW FILE UPLOAD - HANYA YANG ADA
        if (!empty($this->paths)) {
            foreach ($this->paths as $name => $path) {
                // ✅ PASTIKAN PATH ADA DAN VALID
                if (!empty($path) && is_string($path)) {
                    $sheets[] = new DynamicSheet($name, $path);
                }
            }
        }

        // ✅ FORMULA (PALING AKHIR)
        $sheets[] = new FormulaSheet($this->type);

        return $sheets;
    }
}