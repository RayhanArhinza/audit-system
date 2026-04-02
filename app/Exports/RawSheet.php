<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;

class RawSheet implements FromArray, WithTitle
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function title(): string
    {
        return 'RAW_DATA';
    }

    public function array(): array
    {
        $rows = [
            ['CHECK', 'FIELD', 'VALUE']
        ];

        foreach ($this->data as $item) {
            $row = json_decode($item->data, true);

            foreach ($row as $key => $val) {
                if (!in_array($key, ['check', 'description'])) {
                    $rows[] = [
                        $row['check'],
                        $key,
                        $val
                    ];
                }
            }
        }

        return $rows;
    }
}