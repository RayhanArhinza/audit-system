<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Storage;

class DynamicSheet implements FromArray, WithTitle
{
    protected $name;
    protected $path;

    public function __construct($name, $path)
    {
        $this->name = $name;
        $this->path = $path;
    }

    public function title(): string
    {
        return strtoupper(str_replace('_', '_', $this->name));
    }

    public function array(): array
    {
        try {
            // ✅ CEK APAKAH FILE ADA
            $fullPath = storage_path('app/' . $this->path);

            if (!file_exists($fullPath)) {
                return [
                    ['ERROR: File tidak ditemukan'],
                    ['Path: ' . $this->path],
                    ['Name: ' . $this->name]
                ];
            }

            // ✅ CEK UKURAN FILE
            if (filesize($fullPath) === 0) {
                return [
                    ['ERROR: File kosong'],
                    ['Path: ' . $this->path]
                ];
            }

            // Baca file Excel yang diupload
            $imported = Excel::toArray([], $fullPath);

            // ✅ CEK APAKAH ADA DATA
            if (empty($imported) || empty($imported[0])) {
                return [
                    ['WARNING: Tidak ada data di file'],
                    ['Path: ' . $this->path]
                ];
            }

            $rows = $imported[0];

            // 🔥 HAPUS BARIS KOSONG DI AWAL
            // Baris dianggap kosong jika semua cell-nya null atau string kosong
            while (!empty($rows)) {
                $firstRow = $rows[0];
                $isEmpty = true;

                foreach ($firstRow as $cell) {
                    if ($cell !== null && trim((string) $cell) !== '') {
                        $isEmpty = false;
                        break;
                    }
                }

                if ($isEmpty) {
                    array_shift($rows); // Buang baris kosong di paling atas
                } else {
                    break; // Sudah ketemu baris berisi data, stop
                }
            }

            // ✅ Jika setelah dibersihkan masih kosong
            if (empty($rows)) {
                return [
                    ['WARNING: Tidak ada data di file setelah pembersihan baris kosong'],
                    ['Path: ' . $this->path]
                ];
            }

            return $rows;

        } catch (\Exception $e) {
            return [
                ['ERROR: File tidak dapat dibaca'],
                ['Message: ' . $e->getMessage()],
                ['Path: ' . $this->path],
                ['Line: ' . $e->getLine()]
            ];
        }
    }
}