<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AuditExport implements WithMultipleSheets
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function sheets(): array
    {
        return [
            new CoverSheet(),
            new ExecutiveSheet($this->data),
            new DetailSheet($this->data),
        ];
    }
}