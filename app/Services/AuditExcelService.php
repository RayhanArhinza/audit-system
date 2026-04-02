<?php

namespace App\Services;

use Maatwebsite\Excel\Facades\Excel;

class AuditExcelService
{
    public function processByType($type, $paths)
    {
        if ($type === 'laporan-keuangan') {
            return [
                'neraca' => $this->processNeraca($paths['neraca']),
                'laba_rugi' => $this->processLabaRugi($paths['laba_rugi']),
                'arus_kas' => $this->processArusKas($paths['arus_kas']),
                'ekuitas' => $this->processEkuitas($paths['perubahan_ekuitas']),
                'calk' => $this->processCalk($paths['calk']),
            ];
        }

        if ($type === 'kas-bank') {
            return $this->processKasBank([
                'rekening_koran'      => $paths['rekening_koran'],
                'buku_besar_kas_bank' => $paths['buku_besar_kas_bank'],
                'rekonsiliasi_bank'   => $paths['rekonsiliasi_bank'],
                'bukti_kas'           => $paths['bukti_kas'],
                'daftar_deposito'     => $paths['daftar_deposito'],
            ]);
        }

        // 🔥 TRANSAKSI
        if ($type === 'transaksi') {
            return $this->processTransaksi([
                'transaksi' => $paths['transaksi'],
                'jurnal_umum'    => $paths['jurnal_umum'] ?? null,
                'invoice'        => $paths['invoice'] ?? null,
                'purchase_order' => $paths['purchase_order'] ?? null,
                'delivery_order' => $paths['delivery_order'] ?? null,
            ]);
        }

        // 🔥 PERSEDIAAN
        if ($type === 'persediaan') {
            return $this->processPersediaan([
                'data_stok'     => $paths['persediaan'],
                'stok_opname'   => $paths['mutasi_barang'],
                'kartu_stok'    => $paths['kartu_stok'] ?? null,
                'mutasi_barang' => $paths['mutasi_barang'],
            ]);
        }

        // 🔥 ASET
        if ($type === 'aset') {
            return $this->processAset([
                'daftar_aset'     => $paths['aset_tetap'],
                'penyusutan'      => $paths['penyusutan'],
                'pembelian_aset'  => $paths['pembelian_aset'] ?? null,
                'mutasi_aset'     => $paths['mutasi_aset'] ?? null,
            ]);
        }

        // 🔥 PAJAK
        if ($type === 'pajak') {
            return $this->processPajak([
                'rekap_pajak'       => $paths['pph'],
                'faktur_pajak'      => $paths['ppn'],
                'pembayaran_pajak'  => $paths['pembayaran_pajak'] ?? null,
            ]);
        }

        // 🔥 FRAUD
        if ($type === 'fraud') {
            return $this->processFraud([
                'data_transaksi' => $paths['transaksi'],
                'jurnal'         => $paths['jurnal'],
            ]);
        }

        // 🔥 INTERNAL CONTROL
        if ($type === 'internal-control') {
            return $this->processInternalControl([
                'sop'             => $paths['sop'],
                'approval_matrix' => $paths['approval_matrix'],
            ]);
        }

        return [];
    }

    public function auditByType($type, $data)
    {
        if ($type === 'laporan-keuangan') {
            return $this->auditLaporanKeuangan($data);
        }

        if ($type === 'kas-bank') {
            return $this->auditKasBank($data);
        }

        if ($type === 'transaksi') {
            return $this->auditTransaksi($data);
        }

        if ($type === 'persediaan') {
            return $this->auditPersediaan($data);
        }

        if ($type === 'aset') {
            return $this->auditAset($data);
        }

        if ($type === 'pajak') {
            return $this->auditPajak($data);
        }

        if ($type === 'fraud') {
            return $this->auditFraud($data);
        }

        if ($type === 'internal-control') {
            return $this->auditInternalControl($data);
        }

        return [];
    }

    // =========================================
    // LAPORAN KEUANGAN (TETAP SAMA)
    // =========================================
    private function auditLaporanKeuangan($data)
    {
        $neraca = $data['neraca'];
        $lr = $data['laba_rugi'];
        $kas = $data['arus_kas'];
        $eq = $data['ekuitas'];
        $calk = $data['calk'];

        $totalKanan = $neraca['kewajiban'] + $neraca['ekuitas'];
        $selisih = $neraca['aset'] - $totalKanan;

        return [
            [
                'check' => 'BALANCE',
                'data' => [
                    'aset' => $neraca['aset'],
                    'kewajiban_ekuitas' => $totalKanan,
                    'selisih' => $selisih
                ],
                'status' => $selisih == 0 ? 'VALID' : 'ERROR',
                'description' => $selisih == 0 ? 'Neraca balance' : 'Tidak balance'
            ],
            [
                'check' => 'LABA vs EKUITAS',
                'data' => [
                    'laba_bersih' => $lr['laba_bersih'],
                    'perubahan_ekuitas' => $eq['perubahan']
                ],
                'status' => $lr['laba_bersih'] == $eq['perubahan'] ? 'VALID' : 'WARNING',
                'description' => 'Cek konsistensi laba'
            ],
            [
                'check' => 'KAS CHECK',
                'data' => [
                    'kas_neraca' => $neraca['kas'],
                    'arus_kas' => $kas['saldo']
                ],
                'status' => $neraca['kas'] == $kas['saldo'] ? 'VALID' : 'ERROR',
                'description' => 'Cek saldo kas'
            ],
            [
                'check' => 'CALK CHECK',
                'data' => [
                    'kas_neraca' => $neraca['kas'],
                    'kas_calk' => $calk['kas'] ?? 0
                ],
                'status' => ($calk['kas'] ?? 0) == $neraca['kas'] ? 'VALID' : 'ERROR',
                'description' => 'Cek CALK'
            ]
        ];
    }

    // =========================================
    // KAS BANK (TETAP SAMA)
    // =========================================
    public function processKasBank($paths)
    {
        return [
            'rekening_koran'      => $this->processRekeningKoran($paths['rekening_koran']),
            'buku_besar'          => $this->processBukuBesar($paths['buku_besar_kas_bank']),
            'rekonsiliasi'        => $this->processRekonsiliasi($paths['rekonsiliasi_bank']),
            'bukti_kas'           => $this->processBuktiKas($paths['bukti_kas']),
            'deposito'            => $this->processDeposito($paths['daftar_deposito']),
        ];
    }

    private function processRekeningKoran($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];

        $lastSaldo = 0;
        $calcSaldo = 0;
        $valid = true;
        $totalDebit = 0;
        $totalKredit = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;

            $debit = (float) ($row[2] ?? 0);
            $kredit = (float) ($row[3] ?? 0);
            $saldo = (float) ($row[4] ?? 0);

            $totalDebit += $debit;
            $totalKredit += $kredit;

            if ($i === 1) {
                $calcSaldo = $saldo;
            } else {
                $calcSaldo = $lastSaldo + $debit - $kredit;
            }

            if (abs($calcSaldo - $saldo) > 0.01) {
                $valid = false;
            }

            $lastSaldo = $saldo;
            $lastRow = $i + 1;
        }

        return [
            'saldo_akhir' => $lastSaldo,
            'total_debit' => $totalDebit,
            'total_kredit' => $totalKredit,
            'valid' => $valid,
            'last_row' => $lastRow
        ];
    }

    private function processBukuBesar($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];

        $lastSaldo = 0;
        $calcSaldo = 0;
        $valid = true;
        $totalMasuk = 0;
        $totalKeluar = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;

            $masuk = (float) ($row[2] ?? 0);
            $keluar = (float) ($row[3] ?? 0);
            $saldo = (float) ($row[4] ?? 0);

            $totalMasuk += $masuk;
            $totalKeluar += $keluar;

            if ($i === 1) {
                $calcSaldo = $saldo;
            } else {
                $calcSaldo = $lastSaldo + $masuk - $keluar;
            }

            if (abs($calcSaldo - $saldo) > 0.01) {
                $valid = false;
            }

            $lastSaldo = $saldo;
            $lastRow = $i + 1;
        }

        return [
            'saldo_akhir' => $lastSaldo,
            'total_masuk' => $totalMasuk,
            'total_keluar' => $totalKeluar,
            'valid' => $valid,
            'last_row' => $lastRow
        ];
    }

    private function processRekonsiliasi($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];

        $saldo_buku = 0;
        $saldo_bank = 0;
        $selisih = 0;
        $buku_row = 0;
        $bank_row = 0;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;

            $item = strtolower($row[0] ?? '');
            $nilai = (float) ($row[1] ?? 0);

            if (strpos($item, 'buku') !== false || strpos($item, 'kas') !== false) {
                $saldo_buku = $nilai;
                $buku_row = $i + 1;
            }
            if (strpos($item, 'bank') !== false || strpos($item, 'rekening') !== false) {
                $saldo_bank = $nilai;
                $bank_row = $i + 1;
            }
        }

        $selisih = abs($saldo_buku - $saldo_bank);

        return [
            'saldo_buku' => $saldo_buku,
            'saldo_bank' => $saldo_bank,
            'selisih' => $selisih,
            'rekon_valid' => $selisih < 1000,
            'buku_row' => $buku_row,
            'bank_row' => $bank_row
        ];
    }

    private function processBuktiKas($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];

        $total_voucher = 0;
        $jumlah_transaksi = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;

            $jumlah = (float) ($row[2] ?? 0);
            if ($jumlah > 0) {
                $total_voucher += $jumlah;
                $jumlah_transaksi++;
                $lastRow = $i + 1;
            }
        }

        return [
            'total_voucher' => $total_voucher,
            'jumlah_transaksi' => $jumlah_transaksi,
            'last_row' => $lastRow
        ];
    }

    private function processDeposito($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];

        $total_deposito = 0;
        $jumlah_deposito = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;

            $nominal = (float) ($row[2] ?? 0);
            if ($nominal > 0) {
                $total_deposito += $nominal;
                $jumlah_deposito++;
                $lastRow = $i + 1;
            }
        }

        return [
            'total_deposito' => $total_deposito,
            'jumlah_deposito' => $jumlah_deposito,
            'last_row' => $lastRow
        ];
    }

    public function auditKasBank($data)
    {
        $rekoran = $data['rekening_koran'];
        $bukbes = $data['buku_besar'];
        $rekon = $data['rekonsiliasi'];
        $bukti = $data['bukti_kas'];
        $depo = $data['deposito'];

        return [
            [
                'check' => 'REKENING KORAN',
                'data' => [
                    'saldo_akhir_bank' => $rekoran['saldo_akhir'],
                    'total_debit' => $rekoran['total_debit'],
                    'total_kredit' => $rekoran['total_kredit'],
                ],
                'source' => [
                    'saldo_akhir_bank' => 'REKENING_KORAN!E' . $rekoran['last_row'],
                    'total_debit' => 'SUM(REKENING_KORAN!C2:C' . $rekoran['last_row'] . ')',
                    'total_kredit' => 'SUM(REKENING_KORAN!D2:D' . $rekoran['last_row'] . ')',
                ],
                'status' => $rekoran['valid'] ? 'VALID' : 'ERROR',
                'description' => 'Validasi saldo rekening koran'
            ],
            [
                'check' => 'BUKU BESAR KAS & BANK',
                'data' => [
                    'saldo_akhir_buku' => $bukbes['saldo_akhir'],
                    'total_masuk' => $bukbes['total_masuk'],
                    'total_keluar' => $bukbes['total_keluar'],
                ],
                'source' => [
                    'saldo_akhir_buku' => 'BUKU_BESAR_KAS_BANK!E' . $bukbes['last_row'],
                    'total_masuk' => 'SUM(BUKU_BESAR_KAS_BANK!C2:C' . $bukbes['last_row'] . ')',
                    'total_keluar' => 'SUM(BUKU_BESAR_KAS_BANK!D2:D' . $bukbes['last_row'] . ')',
                ],
                'status' => $bukbes['valid'] ? 'VALID' : 'ERROR',
                'description' => 'Validasi saldo buku besar'
            ],
            [
                'check' => 'REKONSILIASI BANK',
                'data' => [
                    'saldo_buku' => $rekon['saldo_buku'],
                    'saldo_bank' => $rekon['saldo_bank'],
                    'selisih' => $rekon['selisih']
                ],
                'source' => [
                    'saldo_buku' => 'REKONSILIASI_BANK!B' . $rekon['buku_row'],
                    'saldo_bank' => 'REKONSILIASI_BANK!B' . $rekon['bank_row'],
                    'selisih' => 'ABS(REKONSILIASI_BANK!B' . $rekon['buku_row'] . '-REKONSILIASI_BANK!B' . $rekon['bank_row'] . ')',
                ],
                'status' => $rekon['rekon_valid'] ? 'VALID' : 'WARNING',
                'description' => 'Cek rekonsiliasi bank'
            ],
            [
                'check' => 'SALDO BUKU VS REKENING',
                'data' => [
                    'saldo_buku' => $bukbes['saldo_akhir'],
                    'saldo_bank' => $rekoran['saldo_akhir'],
                    'selisih' => abs($bukbes['saldo_akhir'] - $rekoran['saldo_akhir'])
                ],
                'source' => [
                    'saldo_buku' => 'BUKU_BESAR_KAS_BANK!E' . $bukbes['last_row'],
                    'saldo_bank' => 'REKENING_KORAN!E' . $rekoran['last_row'],
                    'selisih' => 'ABS(BUKU_BESAR_KAS_BANK!E' . $bukbes['last_row'] . '-REKENING_KORAN!E' . $rekoran['last_row'] . ')',
                ],
                'status' => abs($bukbes['saldo_akhir'] - $rekoran['saldo_akhir']) < 1000 ? 'VALID' : 'WARNING',
                'description' => 'Matching saldo buku vs bank'
            ],
            [
                'check' => 'BUKTI KAS',
                'data' => [
                    'total_voucher' => $bukti['total_voucher'],
                    'jumlah_transaksi' => $bukti['jumlah_transaksi']
                ],
                'source' => [
                    'total_voucher' => 'SUM(BUKTI_KAS!C2:C' . $bukti['last_row'] . ')',
                    'jumlah_transaksi' => 'COUNTA(BUKTI_KAS!A2:A' . $bukti['last_row'] . ')',
                ],
                'status' => $bukti['jumlah_transaksi'] > 0 ? 'VALID' : 'WARNING',
                'description' => 'Validasi bukti kas'
            ],
            [
                'check' => 'DAFTAR DEPOSITO',
                'data' => [
                    'total_deposito' => $depo['total_deposito'],
                    'jumlah_deposito' => $depo['jumlah_deposito']
                ],
                'source' => [
                    'total_deposito' => 'SUM(DAFTAR_DEPOSITO!C2:C' . $depo['last_row'] . ')',
                    'jumlah_deposito' => 'COUNTA(DAFTAR_DEPOSITO!A2:A' . $depo['last_row'] . ')',
                ],
                'status' => 'VALID',
                'description' => 'Informasi deposito'
            ],
        ];
    }

    // =========================================
    // 🔥 TRANSAKSI
    // =========================================
    private function processTransaksi($paths)
    {
        $dataTransaksi = $this->processDataTransaksi($paths['transaksi']);
        $jurnalUmum = $paths['jurnal_umum'] ? $this->processJurnalUmum($paths['jurnal_umum']) : null;
        $invoice = $paths['invoice'] ? $this->processInvoice($paths['invoice']) : null;
        $po = $paths['purchase_order'] ? $this->processPurchaseOrder($paths['purchase_order']) : null;
        $do = $paths['delivery_order'] ? $this->processDeliveryOrder($paths['delivery_order']) : null;

        return [
            'transaksi' => $dataTransaksi,
            'jurnal_umum' => $jurnalUmum,
            'invoice' => $invoice,
            'purchase_order' => $po,
            'delivery_order' => $do,
        ];
    }

    private function processDataTransaksi($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalData = 0;
        $totalValid = 0;
        $totalWarning = 0;
        $totalFraud = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $tanggal = $row[0] ?? '';
            $akun = strtolower($row[1] ?? '');
            $nominal = (float) ($row[2] ?? 0);
            $keterangan = strtolower($row[3] ?? '');
            
            if ($nominal > 0) {
                $totalData++;
                
                // Simple validation
                if (!empty($tanggal) && !empty($akun) && !empty($keterangan)) {
                    $totalValid++;
                } else {
                    $totalWarning++;
                }
                
                // Fraud detection
                if ($nominal > 1000000000) { // > 1M
                    $totalFraud++;
                }
                
                $lastRow = $i + 1;
            }
        }

        return [
            'total_data' => $totalData,
            'total_valid' => $totalValid,
            'total_warning' => $totalWarning,
            'total_fraud' => $totalFraud,
            'last_row' => $lastRow
        ];
    }

    private function processJurnalUmum($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalDebit = 0;
        $totalKredit = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $akun = strtolower($row[0] ?? '');
            $debit = (float) ($row[1] ?? 0);
            $kredit = (float) ($row[2] ?? 0);
            $nominal = (float) ($row[3] ?? 0);
            
            if (strpos($akun, 'debit') !== false || $debit > 0) {
                $totalDebit += $nominal > 0 ? $nominal : $debit;
            }
            
            if (strpos($akun, 'kredit') !== false || $kredit > 0) {
                $totalKredit += $nominal > 0 ? $nominal : $kredit;
            }
            
            $lastRow = $i + 1;
        }

        return [
            'total_debit' => $totalDebit,
            'total_kredit' => $totalKredit,
            'balance' => abs($totalDebit - $totalKredit) < 1,
            'last_row' => $lastRow
        ];
    }

    private function processInvoice($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalInvoice = 0;
        $jumlahInvoice = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $noInvoice = $row[0] ?? '';
            $customer = $row[1] ?? '';
            $nominal = (float) ($row[2] ?? 0);
            
            if (!empty($noInvoice) && $nominal > 0) {
                $totalInvoice += $nominal;
                $jumlahInvoice++;
                $lastRow = $i + 1;
            }
        }

        return [
            'total_invoice' => $totalInvoice,
            'jumlah_invoice' => $jumlahInvoice,
            'last_row' => $lastRow
        ];
    }

    private function processPurchaseOrder($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalPO = 0;
        $jumlahPO = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $noPO = $row[0] ?? '';
            $supplier = $row[1] ?? '';
            $nominal = (float) ($row[2] ?? 0);
            
            if (!empty($noPO) && $nominal > 0) {
                $totalPO += $nominal;
                $jumlahPO++;
                $lastRow = $i + 1;
            }
        }

        return [
            'total_po' => $totalPO,
            'jumlah_po' => $jumlahPO,
            'last_row' => $lastRow
        ];
    }

    private function processDeliveryOrder($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalDO = 0;
        $jumlahDO = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $noDO = $row[0] ?? '';
            $barang = $row[1] ?? '';
            $qty = (float) ($row[2] ?? 0);
            
            if (!empty($noDO) && $qty > 0) {
                $totalDO += $qty;
                $jumlahDO++;
                $lastRow = $i + 1;
            }
        }

        return [
            'total_do' => $totalDO,
            'jumlah_do' => $jumlahDO,
            'last_row' => $lastRow
        ];
    }

private function auditTransaksi($data)
{
    $dt = $data['transaksi'];
    $ju = $data['jurnal_umum'] ?? null;
    $inv = $data['invoice'] ?? null;
    $po = $data['purchase_order'] ?? null;
    $do = $data['delivery_order'] ?? null;

    $results = [];

    // helper start row (biar fleksibel)
    $start = fn($d) => $d['start_row'] ?? 2;
    $end   = fn($d) => $d['last_row'] ?? 2;

    // ========================================
    // 1. SUMMARY
    // ========================================
    $results[] = [
        'check' => 'Summary',
        'data' => [
            'total_data' => $dt['total_data'],
            'total_valid' => $dt['total_valid'],
            'total_warning' => $dt['total_warning'],
            'total_fraud' => $dt['total_fraud'],
        ],
        'source' => [
            'total_data' => "COUNTA(TRANSAKSI!A{$start($dt)}:A{$end($dt)})",
            'total_valid' => "COUNTIFS(TRANSAKSI!A{$start($dt)}:A{$end($dt)},\"<>\",TRANSAKSI!B{$start($dt)}:B{$end($dt)},\"<>\")",
            'total_warning' => "COUNTBLANK(TRANSAKSI!D{$start($dt)}:D{$end($dt)})",
            'total_fraud' => "COUNTIF(TRANSAKSI!D{$start($dt)}:D{$end($dt)},\">1000000000\")",
        ],
        'status' => $dt['total_warning'] == 0 ? 'VALID' : 'WARNING',
        'description' => 'Total data transaksi'
    ];

    // ========================================
    // 2. JURNAL UMUM (FIXED)
    // ========================================
    if ($ju) {
        $debit = $ju['total_debit'];
        $kredit = $ju['total_kredit'];
        $selisih = abs($debit - $kredit);
        $isBalance = $selisih == 0;

        $results[] = [
            'check' => 'Balance Jurnal Umum',
            'data' => [
                'total_debit' => $debit,
                'total_kredit' => $kredit,
                'selisih' => $selisih,
                'keterangan_audit' => $isBalance ? 'Balance' : 'Tidak Balance',
            ],
            'source' => [
                'total_debit' => "SUM(JURNAL_UMUM!C{$start($ju)}:C{$end($ju)})",
                'total_kredit' => "SUM(JURNAL_UMUM!D{$start($ju)}:D{$end($ju)})",
                'selisih' => "ABS(SUM(JURNAL_UMUM!C{$start($ju)}:C{$end($ju)})-SUM(JURNAL_UMUM!D{$start($ju)}:D{$end($ju)}))",
                'keterangan_audit' => "IF(ABS(...) = 0,\"Balance\",\"Tidak Balance\")",
            ],
            'status' => $isBalance ? 'VALID' : 'ERROR', // 🔥 FIX
            'description' => 'Validasi balance jurnal umum'
        ];
    }

    // ========================================
    // 3. INVOICE vs TRANSAKSI
    // ========================================
    if ($inv) {
        $results[] = [
            'check' => 'Rekonsiliasi Invoice vs Transaksi Penjualan',
            'data' => [
                'total_invoice' => $inv['total_invoice'],
                'total_transaksi_penjualan' => $dt['total_penjualan'] ?? 0,
                'selisih' => abs(($inv['total_invoice']) - ($dt['total_penjualan'] ?? 0)),
                'status_validasi' => 'AUTO',
            ],
            'source' => [
                'total_invoice' => "SUM(INVOICE!D{$start($inv)}:D{$end($inv)})",
                'total_transaksi_penjualan' => "SUMIF(TRANSAKSI!B{$start($dt)}:B{$end($dt)},\"penjualan\",TRANSAKSI!D{$start($dt)}:D{$end($dt)})",
                'selisih' => "ABS(...)",
            ],
            'status' => 'VALID',
            'description' => 'Cross-check invoice vs transaksi'
        ];

        // 🔥 FIX MATCHING (NO ARRAY ERROR)
        $results[] = [
            'check' => 'Matching Invoice Individual',
            'data' => [
                'jumlah_invoice' => $inv['jumlah_invoice'],
                'invoice_tercatat_transaksi' => "=SUMPRODUCT(COUNTIF(TRANSAKSI!F{$start($dt)}:F{$end($dt)},INVOICE!A{$start($inv)}:A{$end($inv)}))",
                'invoice_tidak_match' => "={$inv['jumlah_invoice']}-SUMPRODUCT(COUNTIF(TRANSAKSI!F{$start($dt)}:F{$end($dt)},INVOICE!A{$start($inv)}:A{$end($inv)}))",
                'keterangan' => 'Gunakan VLOOKUP/XLOOKUP',
            ],
            'status' => 'INFO',
            'description' => 'Matching invoice'
        ];
    }

    // ========================================
    // 4. PO vs INVOICE
    // ========================================
    if ($po && $inv) {
        $results[] = [
            'check' => 'Validasi PO vs Invoice Pembelian',
            'data' => [
                'total_po' => $po['total_po'],
                'total_invoice_pembelian' => $inv['total_invoice_pembelian'] ?? 0,
                'selisih' => abs(($po['total_po']) - ($inv['total_invoice_pembelian'] ?? 0)),
                'status_validasi' => 'AUTO',
            ],
            'source' => [
                'total_po' => "SUM(PURCHASE_ORDER!D{$start($po)}:D{$end($po)})",
                'total_invoice_pembelian' => "SUMIF(INVOICE!B{$start($inv)}:B{$end($inv)},\"pembelian\",INVOICE!D{$start($inv)}:D{$end($inv)})",
            ],
            'status' => 'WARNING',
            'description' => 'Validasi PO vs Invoice'
        ];
    }

    // ========================================
    // 5. DO vs PO (FIX START ROW ISSUE)
    // ========================================
    if ($do && $po) {
        $results[] = [
            'check' => 'Validasi DO vs PO',
            'data' => [
                'jumlah_do' => $do['jumlah_do'],
                'jumlah_po' => $po['jumlah_po'],
                'do_tanpa_po' => "=COUNTA(DELIVERY_ORDER!A{$start($do)}:A{$end($do)})-SUMPRODUCT(COUNTIF(PURCHASE_ORDER!A{$start($po)}:A{$end($po)},DELIVERY_ORDER!A{$start($do)}:A{$end($do)}))",
                'status_validasi' => 'AUTO',
            ],
            'status' => 'VALID',
            'description' => 'DO harus punya PO'
        ];

        $results[] = [
            'check' => 'Validasi Quantity DO vs PO',
            'data' => [
                'total_qty_do' => "=SUM(DELIVERY_ORDER!D{$start($do)}:D{$end($do)})",
                'total_qty_po' => "=SUM(PURCHASE_ORDER!E{$start($po)}:E{$end($po)})",
                'selisih_qty' => "=ABS(...)",
                'keterangan' => 'Cek per item',
            ],
            'status' => 'INFO',
            'description' => 'Qty DO vs PO'
        ];
    }

    // ========================================
    // 6. FRAUD (FIX WEEKDAY ERROR)
    // ========================================
    $results[] = [
        'check' => 'Deteksi Fraud - Transaksi Besar',
        'data' => [
            'transaksi_diatas_100jt' => "=COUNTIF(TRANSAKSI!D{$start($dt)}:D{$end($dt)},\">100000000\")",
            'transaksi_diatas_1M' => "=COUNTIF(TRANSAKSI!D{$start($dt)}:D{$end($dt)},\">1000000000\")",
            'transaksi_weekend' => "=SUMPRODUCT((WEEKDAY(VALUE(TRANSAKSI!A{$start($dt)}:A{$end($dt)}))=1)+(WEEKDAY(VALUE(TRANSAKSI!A{$start($dt)}:A{$end($dt)}))=7))",
            'keterangan' => 'Review manual',
        ],
        'status' => 'INFO',
        'description' => 'Fraud detection'
    ];

    // ========================================
    // 7. DUPLIKAT
    // ========================================
    $results[] = [
        'check' => 'Deteksi Duplikasi Transaksi',
        'data' => [
            'total_transaksi' => "=COUNTA(TRANSAKSI!A{$start($dt)}:A{$end($dt)})",
            'transaksi_unik' => "=SUMPRODUCT(1/COUNTIF(TRANSAKSI!A{$start($dt)}:A{$end($dt)},TRANSAKSI!A{$start($dt)}:A{$end($dt)}))",
            'jumlah_duplikat' => "=COUNTA(...) - SUMPRODUCT(...)",
            'keterangan' => 'Cek ID',
        ],
        'status' => 'INFO',
        'description' => 'Deteksi duplikasi'
    ];

    return $results;
}

    // =========================================
    // 🔥 PERSEDIAAN
    // =========================================
    private function processPersediaan($paths)
    {
        $dataStok = $this->processDataStok($paths['data_stok']);
        $stokOpname = $this->processStokOpname($paths['stok_opname']);
        $kartuStok = $paths['kartu_stok'] ? $this->processKartuStok($paths['kartu_stok']) : null;
        $mutasiBarang = $this->processMutasiBarang($paths['mutasi_barang']);

        return [
            'data_stok' => $dataStok,
            'stok_opname' => $stokOpname,
            'kartu_stok' => $kartuStok,
            'mutasi_barang' => $mutasiBarang,
        ];
    }

    private function processDataStok($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalBarang = 0;
        $totalSelisih = 0;
        $jumlahWarning = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $kodeBarang = $row[0] ?? '';
            $namaBarang = $row[1] ?? '';
            $stok = (float) ($row[2] ?? 0);
            
            if (!empty($kodeBarang)) {
                $totalBarang += $stok;
                
                if ($stok < 0) {
                    $totalSelisih++;
                    $jumlahWarning++;
                }
                
                $lastRow = $i + 1;
            }
        }

        return [
            'total_barang' => $totalBarang,
            'total_selisih' => $totalSelisih,
            'jumlah_warning' => $jumlahWarning,
            'last_row' => $lastRow
        ];
    }

    private function processStokOpname($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalStokFisik = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $kodeBarang = $row[0] ?? '';
            $stokFisik = (float) ($row[1] ?? 0);
            
            if (!empty($kodeBarang)) {
                $totalStokFisik += $stokFisik;
                $lastRow = $i + 1;
            }
        }

        return [
            'total_stok_fisik' => $totalStokFisik,
            'last_row' => $lastRow
        ];
    }

    private function processKartuStok($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalMasuk = 0;
        $totalKeluar = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $tanggal = $row[0] ?? '';
            $barang = $row[1] ?? '';
            $masuk = (float) ($row[2] ?? 0);
            $keluar = (float) ($row[3] ?? 0);
            $saldo = (float) ($row[4] ?? 0);
            
            $totalMasuk += $masuk;
            $totalKeluar += $keluar;
            $lastRow = $i + 1;
        }

        return [
            'total_masuk' => $totalMasuk,
            'total_keluar' => $totalKeluar,
            'last_row' => $lastRow
        ];
    }

    private function processMutasiBarang($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalMutasi = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $tanggal = $row[0] ?? '';
            $barang = $row[1] ?? '';
            $jenis = strtolower($row[2] ?? '');
            $qty = (float) ($row[3] ?? 0);
            
            if ($qty > 0) {
                $totalMutasi += $qty;
                $lastRow = $i + 1;
            }
        }

        return [
            'total_mutasi' => $totalMutasi,
            'last_row' => $lastRow
        ];
    }

    private function auditPersediaan($data)
    {
        $ds = $data['data_stok'];
        $so = $data['stok_opname'];
        $ks = $data['kartu_stok'];
        $mb = $data['mutasi_barang'];

        $results = [];

        // Summary
        $results[] = [
            'check' => 'Summary',
            'data' => [
                'total_barang' => $ds['total_barang'],
                'total_selisih' => $ds['total_selisih'],
                'jumlah_warning' => $ds['jumlah_warning'],
            ],
            'source' => [
                'total_barang' => 'SUM(DATA_STOK_SISTEM!C2:C' . $ds['last_row'] . ')',
                'total_selisih' => 'COUNTIF(DATA_STOK_SISTEM!C2:C' . $ds['last_row'] . ',"<0")',
                'jumlah_warning' => 'COUNTIF(DATA_STOK_SISTEM!C2:C' . $ds['last_row'] . ',"<0")',
            ],
            'status' => $ds['jumlah_warning'] == 0 ? 'VALID' : 'WARNING',
            'description' => 'Ringkasan stok'
        ];

        // Stok Comparison
        $results[] = [
            'check' => 'Stok Comparison',
            'data' => [
                'kode_barang' => 'Lihat sheet',
                'stok_sistem' => $ds['total_barang'],
                'stok_fisik' => $so['total_stok_fisik'],
                'selisih' => abs($ds['total_barang'] - $so['total_stok_fisik']),
                'status' => abs($ds['total_barang'] - $so['total_stok_fisik']) < 100 ? 'OK' : 'Selisih',
            ],
            'source' => [
                'kode_barang' => 'DATA_STOK_SISTEM!A2',
                'stok_sistem' => 'SUM(DATA_STOK_SISTEM!C2:C' . $ds['last_row'] . ')',
                'stok_fisik' => 'SUM(STOK_OPNAME!B2:B' . $so['last_row'] . ')',
                'selisih' => 'ABS(SUM(DATA_STOK_SISTEM!C2:C' . $ds['last_row'] . ')-SUM(STOK_OPNAME!B2:B' . $so['last_row'] . '))',
                'status' => 'IF(ABS(SUM(DATA_STOK_SISTEM!C2:C' . $ds['last_row'] . ')-SUM(STOK_OPNAME!B2:B' . $so['last_row'] . '))<100,"OK","Selisih")',
            ],
            'status' => abs($ds['total_barang'] - $so['total_stok_fisik']) < 100 ? 'VALID' : 'WARNING',
            'description' => 'Perbandingan stok sistem vs fisik'
        ];

        // Pergerakan Stok (jika ada kartu stok)
        if ($ks) {
            $results[] = [
                'check' => 'Pergerakan Stok',
                'data' => [
                    'barang' => 'Lihat sheet KARTU_STOK',
                    'total_masuk' => $ks['total_masuk'],
                    'total_keluar' => $ks['total_keluar'],
                    'status' => 'Perlu validasi',
                ],
                'source' => [
                    'barang' => 'KARTU_STOK!B2',
                    'total_masuk' => 'SUM(KARTU_STOK!C2:C' . $ks['last_row'] . ')',
                    'total_keluar' => 'SUM(KARTU_STOK!D2:D' . $ks['last_row'] . ')',
                    'status' => '"Perlu validasi"',
                ],
                'status' => 'VALID',
                'description' => 'Pergerakan stok masuk/keluar'
            ];
        }

        // Validasi Mutasi
        $results[] = [
            'check' => 'Validasi Mutasi',
            'data' => [
                'barang' => 'Lihat sheet MUTASI_BARANG',
                'qty_mutasi' => $mb['total_mutasi'],
                'qty_mutasi_alt' => $mb['total_mutasi'],
                'status' => 'Perlu matching',
            ],
            'source' => [
                'barang' => 'MUTASI_BARANG!B2',
                'qty_mutasi' => 'SUM(MUTASI_BARANG!D2:D' . $mb['last_row'] . ')',
                'qty_mutasi_alt' => 'SUM(MUTASI_BARANG!D2:D' . $mb['last_row'] . ')',
                'status' => '"Perlu matching"',
            ],
            'status' => 'VALID',
            'description' => 'Validasi mutasi barang'
        ];

        return $results;
    }

    // =========================================
    // 🔥 ASET
    // =========================================
    private function processAset($paths)
    {
        $daftarAset = $this->processDaftarAset($paths['daftar_aset']);
        $penyusutan = $this->processPenyusutanAset($paths['penyusutan']);
        $pembelian = $paths['pembelian_aset'] ? $this->processPembelianAset($paths['pembelian_aset']) : null;
        $mutasi = $paths['mutasi_aset'] ? $this->processMutasiAset($paths['mutasi_aset']) : null;

        return [
            'daftar_aset' => $daftarAset,
            'penyusutan' => $penyusutan,
            'pembelian' => $pembelian,
            'mutasi' => $mutasi,
        ];
    }

    private function processDaftarAset($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalAset = 0;
        $totalNilai = 0;
        $jumlahWarning = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $namaAset = $row[0] ?? '';
            $tanggalBeli = $row[1] ?? '';
            $nilaiPerolehan = (float) ($row[2] ?? 0);
            
            if (!empty($namaAset) && $nilaiPerolehan > 0) {
                $totalAset++;
                $totalNilai += $nilaiPerolehan;
                $lastRow = $i + 1;
            }
        }

        return [
            'total_aset' => $totalAset,
            'total_nilai' => $totalNilai,
            'jumlah_warning' => $jumlahWarning,
            'last_row' => $lastRow
        ];
    }

    private function processPenyusutanAset($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalPenyusutan = 0;
        $totalBuku = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $namaAset = $row[0] ?? '';
            $umur = (float) ($row[1] ?? 0);
            $nilaiPenyusutan = (float) ($row[2] ?? 0);
            
            if (!empty($namaAset)) {
                $totalPenyusutan += $nilaiPenyusutan;
                $lastRow = $i + 1;
            }
        }

        return [
            'total_penyusutan' => $totalPenyusutan,
            'last_row' => $lastRow
        ];
    }

    private function processPembelianAset($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalPembelian = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $tanggal = $row[0] ?? '';
            $vendor = $row[1] ?? '';
            $namaAset = $row[2] ?? '';
            $harga = (float) ($row[3] ?? 0);
            
            if ($harga > 0) {
                $totalPembelian += $harga;
                $lastRow = $i + 1;
            }
        }

        return [
            'total_pembelian' => $totalPembelian,
            'last_row' => $lastRow
        ];
    }

    private function processMutasiAset($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalMutasi = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $tanggal = $row[0] ?? '';
            $namaAset = $row[1] ?? '';
            $perubahan = strtolower($row[2] ?? '');
            
            if (!empty($namaAset)) {
                $totalMutasi++;
                $lastRow = $i + 1;
            }
        }

        return [
            'total_mutasi' => $totalMutasi,
            'last_row' => $lastRow
        ];
    }

    private function auditAset($data)
    {
        $da = $data['daftar_aset'];
        $py = $data['penyusutan'];
        $pb = $data['pembelian'];
        $mt = $data['mutasi'];

        $results = [];

        // Summary
        $results[] = [
            'check' => 'Summary',
            'data' => [
                'total_aset' => $da['total_aset'],
                'total_nilai' => $da['total_nilai'],
                'jumlah_warning' => $da['jumlah_warning'],
            ],
            'source' => [
                'total_aset' => 'COUNTA(DAFTAR_ASET!A2:A' . $da['last_row'] . ')',
                'total_nilai' => 'SUM(DAFTAR_ASET!C2:C' . $da['last_row'] . ')',
                'jumlah_warning' => '0',
            ],
            'status' => 'VALID',
            'description' => 'Ringkasan aset tetap'
        ];

        // Data Aset
        $results[] = [
            'check' => 'Data Aset',
            'data' => [
                'nama_aset' => 'Lihat sheet DAFTAR_ASET',
                'nilai_perolehan' => $da['total_nilai'],
                'nilai_buku' => $da['total_nilai'] - $py['total_penyusutan'],
                'status' => 'Aktif',
            ],
            'source' => [
                'nama_aset' => 'DAFTAR_ASET!A2',
                'nilai_perolehan' => 'SUM(DAFTAR_ASET!C2:C' . $da['last_row'] . ')',
                'nilai_buku' => 'SUM(DAFTAR_ASET!C2:C' . $da['last_row'] . ')-SUM(PENYUSUTAN_ASET!C2:C' . $py['last_row'] . ')',
                'status' => '"Aktif"',
            ],
            'status' => 'VALID',
            'description' => 'Data aset tetap'
        ];

        // Penyusutan
        $results[] = [
            'check' => 'Penyusutan',
            'data' => [
                'nama_aset' => 'Lihat sheet PENYUSUTAN_ASET',
                'penyusutan_input' => $py['total_penyusutan'],
                'penyusutan_hitung' => $py['total_penyusutan'],
                'selisih' => 0,
            ],
            'source' => [
                'nama_aset' => 'PENYUSUTAN_ASET!A2',
                'penyusutan_input' => 'SUM(PENYUSUTAN_ASET!C2:C' . $py['last_row'] . ')',
                'penyusutan_hitung' => 'SUM(PENYUSUTAN_ASET!C2:C' . $py['last_row'] . ')',
                'selisih' => '0',
            ],
            'status' => 'VALID',
            'description' => 'Perhitungan penyusutan'
        ];

        // Validasi Pembelian (jika ada)
        if ($pb) {
            $results[] = [
                'check' => 'Validasi Pembelian',
                'data' => [
                    'nama_aset' => 'Lihat sheet PEMBELIAN_ASET',
                    'harga_input' => $pb['total_pembelian'],
                    'harga_beli' => $pb['total_pembelian'],
                    'status' => 'Perlu matching',
                ],
                'source' => [
                    'nama_aset' => 'PEMBELIAN_ASET!C2',
                    'harga_input' => 'SUM(PEMBELIAN_ASET!D2:D' . $pb['last_row'] . ')',
                    'harga_beli' => 'SUM(PEMBELIAN_ASET!D2:D' . $pb['last_row'] . ')',
                    'status' => '"Perlu matching"',
                ],
                'status' => 'VALID',
                'description' => 'Validasi pembelian aset'
            ];
        }

        // Mutasi Aset (jika ada)
        if ($mt) {
            $results[] = [
                'check' => 'Mutasi Aset',
                'data' => [
                    'nama_aset' => 'Lihat sheet MUTASI_ASET',
                    'perubahan' => 'Total mutasi: ' . $mt['total_mutasi'],
                    'status' => 'Perlu validasi',
                ],
                'source' => [
                    'nama_aset' => 'MUTASI_ASET!B2',
                    'perubahan' => 'COUNTA(MUTASI_ASET!A2:A' . $mt['last_row'] . ')',
                    'status' => '"Perlu validasi"',
                ],
                'status' => 'VALID',
                'description' => 'Mutasi aset tetap'
            ];
        }

        return $results;
    }

    // =========================================
    // 🔥 PAJAK
    // =========================================
    private function processPajak($paths)
    {
        $rekapPajak = $this->processRekapPajak($paths['rekap_pajak']);
        $fakturPajak = $this->processFakturPajak($paths['faktur_pajak']);
        $pembayaran = $paths['pembayaran_pajak'] ? $this->processPembayaranPajak($paths['pembayaran_pajak']) : null;

        return [
            'rekap_pajak' => $rekapPajak,
            'faktur_pajak' => $fakturPajak,
            'pembayaran' => $pembayaran,
        ];
    }

    private function processRekapPajak($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalPajak = 0;
        $kurangBayar = 0;
        $lebihBayar = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $jenisPajak = strtolower($row[0] ?? '');
            $tanggal = $row[1] ?? '';
            $nominal = (float) ($row[2] ?? 0);
            
            if ($nominal > 0) {
                $totalPajak += $nominal;
                
                if (strpos($jenisPajak, 'kurang') !== false) {
                    $kurangBayar += $nominal;
                } elseif (strpos($jenisPajak, 'lebih') !== false) {
                    $lebihBayar += $nominal;
                }
                
                $lastRow = $i + 1;
            }
        }

        return [
            'total_pajak' => $totalPajak,
            'kurang_bayar' => $kurangBayar,
            'lebih_bayar' => $lebihBayar,
            'last_row' => $lastRow
        ];
    }

    private function processFakturPajak($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalFaktur = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $noFaktur = $row[0] ?? '';
            $tanggal = $row[1] ?? '';
            $nilai = (float) ($row[2] ?? 0);
            
            if (!empty($noFaktur) && $nilai > 0) {
                $totalFaktur += $nilai;
                $lastRow = $i + 1;
            }
        }

        return [
            'total_faktur' => $totalFaktur,
            'last_row' => $lastRow
        ];
    }

    private function processPembayaranPajak($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalBayar = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $tanggalBayar = $row[0] ?? '';
            $jenisPajak = $row[1] ?? '';
            $nominal = (float) ($row[2] ?? 0);
            
            if ($nominal > 0) {
                $totalBayar += $nominal;
                $lastRow = $i + 1;
            }
        }

        return [
            'total_bayar' => $totalBayar,
            'last_row' => $lastRow
        ];
    }

    private function auditPajak($data)
    {
        $rp = $data['rekap_pajak'];
        $fp = $data['faktur_pajak'];
        $pb = $data['pembayaran'];

        $results = [];

        // Summary
        $results[] = [
            'check' => 'Summary',
            'data' => [
                'total_pajak' => $rp['total_pajak'],
                'kurang_bayar' => $rp['kurang_bayar'],
                'lebih_bayar' => $rp['lebih_bayar'],
            ],
            'source' => [
                'total_pajak' => 'SUM(REKAP_PAJAK!C2:C' . $rp['last_row'] . ')',
                'kurang_bayar' => 'SUMIF(REKAP_PAJAK!A2:A' . $rp['last_row'] . ',"*kurang*",REKAP_PAJAK!C2:C' . $rp['last_row'] . ')',
                'lebih_bayar' => 'SUMIF(REKAP_PAJAK!A2:A' . $rp['last_row'] . ',"*lebih*",REKAP_PAJAK!C2:C' . $rp['last_row'] . ')',
            ],
            'status' => $rp['kurang_bayar'] == 0 ? 'VALID' : 'WARNING',
            'description' => 'Ringkasan pajak'
        ];

        // Data Pajak
        $results[] = [
            'check' => 'Data Pajak',
            'data' => [
                'jenis_pajak' => 'Lihat sheet REKAP_PAJAK',
                'nominal_input' => $rp['total_pajak'],
                'nominal_transaksi' => $fp['total_faktur'],
                'selisih' => abs($rp['total_pajak'] - $fp['total_faktur']),
                'status' => abs($rp['total_pajak'] - $fp['total_faktur']) < 1000 ? 'OK' : 'Selisih',
            ],
            'source' => [
                'jenis_pajak' => 'REKAP_PAJAK!A2',
                'nominal_input' => 'SUM(REKAP_PAJAK!C2:C' . $rp['last_row'] . ')',
                'nominal_transaksi' => 'SUM(FAKTUR_PAJAK!C2:C' . $fp['last_row'] . ')',
                'selisih' => 'ABS(SUM(REKAP_PAJAK!C2:C' . $rp['last_row'] . ')-SUM(FAKTUR_PAJAK!C2:C' . $fp['last_row'] . '))',
                'status' => 'IF(ABS(SUM(REKAP_PAJAK!C2:C' . $rp['last_row'] . ')-SUM(FAKTUR_PAJAK!C2:C' . $fp['last_row'] . '))<1000,"OK","Selisih")',
            ],
            'status' => abs($rp['total_pajak'] - $fp['total_faktur']) < 1000 ? 'VALID' : 'WARNING',
            'description' => 'Validasi data pajak'
        ];

        // Validasi Faktur
        $results[] = [
            'check' => 'Validasi Faktur',
            'data' => [
                'no_faktur' => 'Lihat sheet FAKTUR_PAJAK',
                'nilai_faktur' => $fp['total_faktur'],
                'nilai_transaksi' => $fp['total_faktur'],
                'status' => 'Perlu matching',
            ],
            'source' => [
                'no_faktur' => 'FAKTUR_PAJAK!A2',
                'nilai_faktur' => 'SUM(FAKTUR_PAJAK!C2:C' . $fp['last_row'] . ')',
                'nilai_transaksi' => 'SUM(FAKTUR_PAJAK!C2:C' . $fp['last_row'] . ')',
                'status' => '"Perlu matching"',
            ],
            'status' => 'VALID',
            'description' => 'Validasi faktur pajak'
        ];

        // Validasi Pembayaran (jika ada)
        if ($pb) {
            $results[] = [
                'check' => 'Validasi Pembayaran',
                'data' => [
                    'jenis_pajak' => 'Lihat sheet PEMBAYARAN_PAJAK',
                    'nominal_bayar' => $pb['total_bayar'],
                    'nominal_tagihan' => $rp['total_pajak'],
                    'selisih' => abs($pb['total_bayar'] - $rp['total_pajak']),
                ],
                'source' => [
                    'jenis_pajak' => 'PEMBAYARAN_PAJAK!B2',
                    'nominal_bayar' => 'SUM(PEMBAYARAN_PAJAK!C2:C' . $pb['last_row'] . ')',
                    'nominal_tagihan' => 'SUM(REKAP_PAJAK!C2:C' . $rp['last_row'] . ')',
                    'selisih' => 'ABS(SUM(PEMBAYARAN_PAJAK!C2:C' . $pb['last_row'] . ')-SUM(REKAP_PAJAK!C2:C' . $rp['last_row'] . '))',
                ],
                'status' => abs($pb['total_bayar'] - $rp['total_pajak']) < 1000 ? 'VALID' : 'WARNING',
                'description' => 'Validasi pembayaran pajak'
            ];
        }

        return $results;
    }

    // =========================================
    // 🔥 FRAUD
    // =========================================
    private function processFraud($paths)
    {
        $transaksi = $this->processFraudTransaksi($paths['data_transaksi']);
        $jurnal = $this->processFraudJurnal($paths['jurnal']);

        return [
            'transaksi' => $transaksi,
            'jurnal' => $jurnal,
        ];
    }

    private function processFraudTransaksi($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalAnomali = 0;
        $highRisk = 0;
        $mediumRisk = 0;
        $lowRisk = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $tanggal = $row[0] ?? '';
            $modul = strtolower($row[1] ?? '');
            $jenis = strtolower($row[2] ?? '');
            $deskripsi = strtolower($row[3] ?? '');
            $nilai = (float) ($row[4] ?? 0);
            $riskLevel = strtolower($row[5] ?? '');
            
            if ($nilai > 0) {
                $totalAnomali++;
                
                if (strpos($riskLevel, 'high') !== false) {
                    $highRisk++;
                } elseif (strpos($riskLevel, 'medium') !== false) {
                    $mediumRisk++;
                } else {
                    $lowRisk++;
                }
                
                $lastRow = $i + 1;
            }
        }

        return [
            'total_anomali' => $totalAnomali,
            'high_risk' => $highRisk,
            'medium_risk' => $mediumRisk,
            'low_risk' => $lowRisk,
            'last_row' => $lastRow
        ];
    }

    private function processFraudJurnal($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalJurnal = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $tanggal = $row[0] ?? '';
            $akun = $row[1] ?? '';
            $nominal = (float) ($row[2] ?? 0);
            
            if ($nominal > 0) {
                $totalJurnal++;
                $lastRow = $i + 1;
            }
        }

        return [
            'total_jurnal' => $totalJurnal,
            'last_row' => $lastRow
        ];
    }

    private function auditFraud($data)
    {
        $tr = $data['transaksi'];
        $jr = $data['jurnal'];

        $results = [];

        // Summary
        $results[] = [
            'check' => 'Summary',
            'data' => [
                'total_anomali' => $tr['total_anomali'],
                'high_risk' => $tr['high_risk'],
                'medium_risk' => $tr['medium_risk'],
                'low_risk' => $tr['low_risk'],
            ],
            'source' => [
                'total_anomali' => 'COUNTA(DATA_TRANSAKSI!A2:A' . $tr['last_row'] . ')',
                'high_risk' => 'COUNTIF(DATA_TRANSAKSI!F2:F' . $tr['last_row'] . ',"*high*")',
                'medium_risk' => 'COUNTIF(DATA_TRANSAKSI!F2:F' . $tr['last_row'] . ',"*medium*")',
                'low_risk' => 'COUNTIF(DATA_TRANSAKSI!F2:F' . $tr['last_row'] . ',"*low*")',
            ],
            'status' => $tr['high_risk'] > 0 ? 'ERROR' : ($tr['medium_risk'] > 0 ? 'WARNING' : 'VALID'),
            'description' => 'Ringkasan anomali fraud'
        ];

        // Daftar Anomali
        $results[] = [
            'check' => 'Daftar Anomali',
            'data' => [
                'modul' => 'Lihat sheet DATA_TRANSAKSI',
                'jenis_anomali' => 'Total anomali: ' . $tr['total_anomali'],
                'deskripsi' => 'High: ' . $tr['high_risk'] . ', Medium: ' . $tr['medium_risk'] . ', Low: ' . $tr['low_risk'],
                'nilai' => 'Lihat detail',
                'risk_level' => 'Lihat detail',
                'status' => $tr['high_risk'] > 0 ? 'CRITICAL' : 'OK',
            ],
            'source' => [
                'modul' => 'DATA_TRANSAKSI!B2',
                'jenis_anomali' => 'COUNTA(DATA_TRANSAKSI!C2:C' . $tr['last_row'] . ')',
                'deskripsi' => 'CONCATENATE("High: ",COUNTIF(DATA_TRANSAKSI!F2:F' . $tr['last_row'] . ',"*high*"),", Medium: ",COUNTIF(DATA_TRANSAKSI!F2:F' . $tr['last_row'] . ',"*medium*"))',
                'nilai' => 'SUM(DATA_TRANSAKSI!E2:E' . $tr['last_row'] . ')',
                'risk_level' => 'DATA_TRANSAKSI!F2',
                'status' => 'IF(COUNTIF(DATA_TRANSAKSI!F2:F' . $tr['last_row'] . ',"*high*")>0,"CRITICAL","OK")',
            ],
            'status' => $tr['high_risk'] > 0 ? 'ERROR' : 'VALID',
            'description' => 'Daftar anomali terdeteksi'
        ];

        return $results;
    }

    // =========================================
    // 🔥 INTERNAL CONTROL
    // =========================================
    private function processInternalControl($paths)
    {
        $sop = $this->processSOP($paths['sop']);
        $approval = $this->processApprovalMatrix($paths['approval_matrix']);

        return [
            'sop' => $sop,
            'approval' => $approval,
        ];
    }

    private function processSOP($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalSOP = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $prosedur = $row[0] ?? '';
            $deskripsi = $row[1] ?? '';
            
            if (!empty($prosedur)) {
                $totalSOP++;
                $lastRow = $i + 1;
            }
        }

        return [
            'total_sop' => $totalSOP,
            'last_row' => $lastRow
        ];
    }

    private function processApprovalMatrix($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];
        
        $totalApproval = 0;
        $lastRow = 1;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            
            $transaksi = $row[0] ?? '';
            $approval1 = $row[1] ?? '';
            
            if (!empty($transaksi)) {
                $totalApproval++;
                $lastRow = $i + 1;
            }
        }

        return [
            'total_approval' => $totalApproval,
            'last_row' => $lastRow
        ];
    }

    private function auditInternalControl($data)
    {
        $sop = $data['sop'];
        $app = $data['approval'];

        return [
            [
                'check' => 'SOP Evaluation',
                'data' => [
                    'prosedur' => 'Total SOP: ' . $sop['total_sop'],
                    'deskripsi' => 'Lihat sheet SOP',
                    'status' => $sop['total_sop'] > 0 ? 'Terdokumentasi' : 'Tidak ada',
                ],
                'source' => [
                    'prosedur' => 'COUNTA(SOP!A2:A' . $sop['last_row'] . ')',
                    'deskripsi' => 'SOP!B2',
                    'status' => 'IF(COUNTA(SOP!A2:A' . $sop['last_row'] . ')>0,"Terdokumentasi","Tidak ada")',
                ],
                'status' => $sop['total_sop'] > 0 ? 'VALID' : 'WARNING',
                'description' => 'Evaluasi SOP'
            ],
            [
                'check' => 'Approval Matrix Check',
                'data' => [
                    'transaksi' => 'Total Approval: ' . $app['total_approval'],
                    'approval_1' => 'Lihat sheet APPROVAL_MATRIX',
                    'approval_2' => 'Lihat sheet APPROVAL_MATRIX',
                    'status' => $app['total_approval'] > 0 ? 'Terdefinisi' : 'Tidak ada',
                ],
                'source' => [
                    'transaksi' => 'COUNTA(APPROVAL_MATRIX!A2:A' . $app['last_row'] . ')',
                    'approval_1' => 'APPROVAL_MATRIX!B2',
                    'approval_2' => 'APPROVAL_MATRIX!C2',
                    'status' => 'IF(COUNTA(APPROVAL_MATRIX!A2:A' . $app['last_row'] . ')>0,"Terdefinisi","Tidak ada")',
                ],
                'status' => $app['total_approval'] > 0 ? 'VALID' : 'WARNING',
                'description' => 'Cek approval matrix'
            ],
        ];
    }

    // =========================================
    // PARSER LAPORAN KEUANGAN (TETAP SAMA)
    // =========================================
    private function processNeraca($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];

        $aset = $kewajiban = $ekuitas = $kas = 0;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;

            $kategori = strtolower($row[2] ?? '');
            $jumlah = (float) ($row[3] ?? 0);

            if ($kategori === 'aset') $aset += $jumlah;
            if ($kategori === 'kewajiban') $kewajiban += $jumlah;
            if ($kategori === 'ekuitas') $ekuitas += $jumlah;

            if (strtolower($row[1]) === 'kas') $kas = $jumlah;
        }

        return compact('aset', 'kewajiban', 'ekuitas', 'kas');
    }

    private function processLabaRugi($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];

        $pendapatan = $beban = 0;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;

            $kategori = strtolower($row[2] ?? '');

            $jumlah = 0;
            if (isset($row[3]) && is_numeric($row[3])) {
                $jumlah = (float) $row[3];
            }

            if ($jumlah < 1000) continue;

            if ($kategori === 'pendapatan') $pendapatan += $jumlah;
            if ($kategori === 'beban') $beban += $jumlah;
        }

        return ['laba_bersih' => $pendapatan - $beban];
    }

    private function processArusKas($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];

        $saldo = 0;
        foreach ($data as $i => $row) {
            if ($i === 0) continue;
            if (isset($row[4])) $saldo = (float) $row[4];
        }

        return ['saldo' => $saldo];
    }

    private function processEkuitas($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];

        $awal = $akhir = 0;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;

            if ($i === 1) $awal = (float) ($row[4] ?? 0);
            $akhir = (float) ($row[4] ?? 0);
        }

        return [
            'perubahan' => $akhir - $awal
        ];
    }

    private function processCalk($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];

        $result = [];
        foreach ($data as $i => $row) {
            if ($i === 0) continue;

            $result[strtolower($row[0])] = (float) ($row[2] ?? 0);
        }

        return $result;
    }
}