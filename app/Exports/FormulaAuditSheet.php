<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FormulaAuditSheet implements FromArray, WithTitle, WithStyles, ShouldAutoSize
{
    protected $type;

    public function __construct($type)
    {
        $this->type = $type;
    }

    public function title(): string
    {
        return 'Audit Formula Check';
    }

    public function array(): array
    {
        // Header Tabel
        $result = [
            ['CHECK ITEM', 'NILAI 1', 'NILAI 2', 'SELISIH', 'STATUS (FORMULA EXCEL)']
        ];

        // ---------------------------------------------------------
        // LOGIKA RUMUS EXCEL BERDASARKAN TIPE AUDIT
        // Catatan: Sesuaikan Range Sel (misal B2:B1000) dengan 
        // format asli dari file excel yang diupload.
        // ---------------------------------------------------------

        if ($this->type === 'laporan-keuangan') {
            $result[] = [
                'Balance Neraca (Total Aset vs Kewajiban+Ekuitas)',
                // Misal: Sum kolom Aset di sheet Neraca
                "=SUM('Neraca'!D2:D1000)", 
                // Misal: Sum kolom Kewajiban & Ekuitas
                "=SUM('Neraca'!E2:E1000)", 
                // Selisih (Kolom B - Kolom C)
                "=B2-C2",                  
                // Rumus IF untuk Status
                "=IF(D2=0, \"VALID\", \"ERROR\")" 
            ];
            $result[] = [
                'Cek Saldo Kas (Neraca vs Arus Kas)',
                // Ambil nilai Kas dari Neraca (Misal di sel D5)
                "='Neraca'!D5",
                // Ambil Saldo akhir dari Arus Kas (Misal di sel D20)
                "='Arus Kas'!D20",
                "=B3-C3",
                "=IF(D3=0, \"VALID\", \"ERROR\")"
            ];
        } 
        
        elseif ($this->type === 'kas-bank') {
            $result[] = [
                'Rekonsiliasi Bank (Buku Besar vs Rekening Koran)',
                // Total Masuk di Buku Besar Kas Bank
                "=SUM('Buku Besar Kas Bank'!C2:C1000)", 
                // Total Kredit di Rekening Koran
                "=SUM('Rekening Koran'!D2:D1000)",      
                "=ABS(B2-C2)",
                "=IF(D2<1000, \"VALID (Toleransi)\", \"WARNING\")"
            ];
        }

        return $result;
    }

    public function styles(Worksheet $sheet)
    {
        // Styling Header
        $sheet->getStyle('A1:E1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => 'solid',
                'startColor' => ['rgb' => '7030A0'] // Warna ungu untuk bedakan dengan sheet lain
            ]
        ]);

        // Beri warna background khusus untuk kolom Status (Kolom E)
        $sheet->getStyle('E2:E10')->applyFromArray([
            'font' => ['bold' => true]
        ]);

        return [];
    }
}