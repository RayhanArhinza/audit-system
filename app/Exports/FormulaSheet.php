<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class FormulaSheet implements WithTitle, WithEvents
{
    protected $type;

    public function __construct($type)
    {
        $this->type = $type;
    }

    public function title(): string
    {
        return 'AUDIT_FORMULA';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function ($event) {

                $sheet = $event->sheet->getDelegate();

                $sheet->setCellValue('A1', 'CHECK');
                $sheet->setCellValue('B1', 'RESULT');
                $sheet->setCellValue('C1', 'STATUS');

                $row = 2;

                foreach ($this->rules() as $rule) {

                    $sheet->setCellValue("A{$row}", $rule['label']);

                    $sheet->setCellValueExplicit(
                        "B{$row}",
                        $rule['formula'],
                        DataType::TYPE_FORMULA
                    );

                    $sheet->setCellValueExplicit(
                        "C{$row}",
                        $rule['status'],
                        DataType::TYPE_FORMULA
                    );

                    $row++;
                }
            }
        ];
    }

    private function rules()
    {
        return match ($this->type) {

            // =========================
            // LAPORAN KEUANGAN (TIDAK DIUBAH)
            // =========================
            'laporan-keuangan' => [
                [
                    'label' => 'NERACA BALANCE',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*BALANCE*",\'DETAIL_AUDIT\'!B:B,"selisih")',
                    'status' => '=IF(B2=0,"VALID","ERROR")'
                ],
                [
                    'label' => 'LABA vs EKUITAS',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*LABA VS EKUITAS*")',
                    'status' => '=IF(B3>0,"VALID","WARNING")'
                ],
                [
                    'label' => 'KAS CHECK',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*KAS CHECK*")',
                    'status' => '=IF(B4>0,"VALID","ERROR")'
                ],
            ],

            // =========================
            // KAS & BANK (TIDAK DIUBAH)
            // =========================
            'kas-bank' => [
                [
                    'label' => 'SALDO BUKU vs BANK',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*SALDO BUKU*",\'DETAIL_AUDIT\'!B:B,"selisih")',
                    'status' => '=IF(B2=0,"VALID","WARNING")'
                ],
                [
                    'label' => 'REKONSILIASI BANK',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*REKONSILIASI*",\'DETAIL_AUDIT\'!B:B,"selisih")',
                    'status' => '=IF(B3<1000,"VALID","WARNING")'
                ],
                [
                    'label' => 'BUKTI KAS ADA',
                    'formula' => '=COUNTIF(\'DETAIL_AUDIT\'!A:A,"*BUKTI KAS*")',
                    'status' => '=IF(B4>0,"VALID","WARNING")'
                ],
            ],

            // =========================
            // 🔥 TRANSAKSI (BARU)
            // =========================
            'transaksi' => [
                [
                    'label' => 'TOTAL DATA',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*Summary*",\'DETAIL_AUDIT\'!B:B,"total_data")',
                    'status' => '=IF(B2>0,"VALID","ERROR")'
                ],
                [
                    'label' => 'TOTAL WARNING',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*Summary*",\'DETAIL_AUDIT\'!B:B,"total_warning")',
                    'status' => '=IF(B3=0,"VALID","WARNING")'
                ],
                [
                    'label' => 'TOTAL FRAUD',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*Summary*",\'DETAIL_AUDIT\'!B:B,"total_fraud")',
                    'status' => '=IF(B4=0,"VALID","ERROR")'
                ],
            ],

            // =========================
            // 🔥 PERSEDIAAN (BARU)
            // =========================
            'persediaan' => [
                [
                    'label' => 'TOTAL BARANG',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*Summary*",\'DETAIL_AUDIT\'!B:B,"total_barang")',
                    'status' => '=IF(B2>=0,"VALID","ERROR")'
                ],
                [
                    'label' => 'SELISIH STOK',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*Comparison*",\'DETAIL_AUDIT\'!B:B,"selisih")',
                    'status' => '=IF(B3<100,"VALID","WARNING")'
                ],
                [
                    'label' => 'JUMLAH WARNING',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*Summary*",\'DETAIL_AUDIT\'!B:B,"jumlah_warning")',
                    'status' => '=IF(B4=0,"VALID","WARNING")'
                ],
            ],

            // =========================
            // 🔥 ASET (BARU)
            // =========================
            'aset' => [
                [
                    'label' => 'TOTAL ASET',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*Summary*",\'DETAIL_AUDIT\'!B:B,"total_aset")',
                    'status' => '=IF(B2>0,"VALID","ERROR")'
                ],
                [
                    'label' => 'NILAI PEROLEHAN',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*Data Aset*",\'DETAIL_AUDIT\'!B:B,"nilai_perolehan")',
                    'status' => '=IF(B3>0,"VALID","ERROR")'
                ],
                [
                    'label' => 'NILAI BUKU',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*Data Aset*",\'DETAIL_AUDIT\'!B:B,"nilai_buku")',
                    'status' => '=IF(B4>=0,"VALID","WARNING")'
                ],
            ],

            // =========================
            // 🔥 PAJAK (BARU)
            // =========================
            'pajak' => [
                [
                    'label' => 'TOTAL PAJAK',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*Summary*",\'DETAIL_AUDIT\'!B:B,"total_pajak")',
                    'status' => '=IF(B2>0,"VALID","ERROR")'
                ],
                [
                    'label' => 'KURANG BAYAR',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*Summary*",\'DETAIL_AUDIT\'!B:B,"kurang_bayar")',
                    'status' => '=IF(B3=0,"VALID","WARNING")'
                ],
                [
                    'label' => 'LEBIH BAYAR',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*Summary*",\'DETAIL_AUDIT\'!B:B,"lebih_bayar")',
                    'status' => '=IF(B4>=0,"VALID","WARNING")'
                ],
            ],

            // =========================
            // 🔥 FRAUD (BARU)
            // =========================
            'fraud' => [
                [
                    'label' => 'TOTAL ANOMALI',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*Summary*",\'DETAIL_AUDIT\'!B:B,"total_anomali")',
                    'status' => '=IF(B2<100,"VALID","WARNING")'
                ],
                [
                    'label' => 'HIGH RISK',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*Summary*",\'DETAIL_AUDIT\'!B:B,"high_risk")',
                    'status' => '=IF(B3=0,"VALID","ERROR")'
                ],
                [
                    'label' => 'MEDIUM RISK',
                    'formula' => '=SUMIFS(\'DETAIL_AUDIT\'!C:C,\'DETAIL_AUDIT\'!A:A,"*Summary*",\'DETAIL_AUDIT\'!B:B,"medium_risk")',
                    'status' => '=IF(B4<10,"VALID","WARNING")'
                ],
            ],

            // =========================
            // 🔥 INTERNAL CONTROL (TIDAK DIUBAH)
            // =========================
            'internal-control' => [
                [
                    'label' => 'SOP CHECK',
                    'formula' => '=COUNTIF(\'DETAIL_AUDIT\'!A:A,"*SOP*")',
                    'status' => '=IF(B2>0,"VALID","WARNING")'
                ],
                [
                    'label' => 'APPROVAL CHECK',
                    'formula' => '=COUNTIF(\'DETAIL_AUDIT\'!A:A,"*Approval*")',
                    'status' => '=IF(B3>0,"VALID","WARNING")'
                ],
            ],

            // =========================
            // DEFAULT
            // =========================
            default => [
                [
                    'label' => 'TOTAL DATA',
                    'formula' => '=COUNTA(\'DETAIL_AUDIT\'!C:C)',
                    'status' => '=IF(B2>0,"VALID","ERROR")'
                ]
            ]
        };
    }
}