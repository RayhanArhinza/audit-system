<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class NeracaSheet implements FromArray, WithTitle
{
    protected $path;

    public function __construct($path)
    {
        $this->path = $path;
    }

    public function title(): string
    {
        return 'NERACA';
    }

    public function array(): array
    {
        if (!$this->path) return [['NO DATA']];

        $data = Excel::toArray([], storage_path('app/'.$this->path))[0];

        foreach ($data as $i => $row) {
            if ($i === 0) continue; // skip header

            // 🔥 FIX TANGGAL
            if (isset($row[0]) && is_numeric($row[0])) {
                try {
                    $data[$i][0] = Date::excelToDateTimeObject($row[0])->format('Y-m-d');
                } catch (\Exception $e) {
                    // biarkan jika gagal
                }
            }
        }

        return $data;
    }
}