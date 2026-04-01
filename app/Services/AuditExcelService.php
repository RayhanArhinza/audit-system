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

        return [];
    }

    // 🔥 AUDIT ENGINE - LAPORAN KEUANGAN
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

    /**
     * =========================
     * PROCESS KAS BANK - 5 FILES
     * =========================
     */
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

    /**
     * =========================
     * 1. PROCESS REKENING KORAN
     * =========================
     */
    private function processRekeningKoran($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];

        $lastSaldo = 0;
        $calcSaldo = 0;
        $valid = true;
        $totalDebit = 0;
        $totalKredit = 0;

        foreach ($data as $i => $row) {
            if ($i === 0) continue; // Skip header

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
        }

        return [
            'saldo_akhir' => $lastSaldo,
            'total_debit' => $totalDebit,
            'total_kredit' => $totalKredit,
            'valid' => $valid
        ];
    }

    /**
     * =========================
     * 2. PROCESS BUKU BESAR KAS & BANK
     * =========================
     */
    private function processBukuBesar($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];

        $lastSaldo = 0;
        $calcSaldo = 0;
        $valid = true;
        $totalMasuk = 0;
        $totalKeluar = 0;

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
        }

        return [
            'saldo_akhir' => $lastSaldo,
            'total_masuk' => $totalMasuk,
            'total_keluar' => $totalKeluar,
            'valid' => $valid
        ];
    }

    /**
     * =========================
     * 3. PROCESS REKONSILIASI BANK
     * =========================
     */
    private function processRekonsiliasi($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];

        $saldo_buku = 0;
        $saldo_bank = 0;
        $selisih = 0;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;

            $item = strtolower($row[0] ?? '');
            $nilai = (float) ($row[1] ?? 0);

            if (strpos($item, 'buku') !== false || strpos($item, 'kas') !== false) {
                $saldo_buku = $nilai;
            }
            if (strpos($item, 'bank') !== false || strpos($item, 'rekening') !== false) {
                $saldo_bank = $nilai;
            }
        }

        $selisih = abs($saldo_buku - $saldo_bank);

        return [
            'saldo_buku' => $saldo_buku,
            'saldo_bank' => $saldo_bank,
            'selisih' => $selisih,
            'rekon_valid' => $selisih < 1000
        ];
    }

    /**
     * =========================
     * 4. PROCESS BUKTI KAS
     * =========================
     */
    private function processBuktiKas($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];

        $total_voucher = 0;
        $jumlah_transaksi = 0;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;

            $jumlah = (float) ($row[2] ?? 0);
            if ($jumlah > 0) {
                $total_voucher += $jumlah;
                $jumlah_transaksi++;
            }
        }

        return [
            'total_voucher' => $total_voucher,
            'jumlah_transaksi' => $jumlah_transaksi
        ];
    }

    /**
     * =========================
     * 5. PROCESS DEPOSITO
     * =========================
     */
    private function processDeposito($path)
    {
        $data = Excel::toArray([], storage_path('app/'.$path))[0];

        $total_deposito = 0;
        $jumlah_deposito = 0;

        foreach ($data as $i => $row) {
            if ($i === 0) continue;

            $nominal = (float) ($row[2] ?? 0);
            if ($nominal > 0) {
                $total_deposito += $nominal;
                $jumlah_deposito++;
            }
        }

        return [
            'total_deposito' => $total_deposito,
            'jumlah_deposito' => $jumlah_deposito
        ];
    }

    /**
     * =========================
     * AUDIT KAS BANK
     * =========================
     */
    public function auditKasBank($data)
    {
        $rekoran = $data['rekening_koran'];
        $bukbes = $data['buku_besar'];
        $rekon = $data['rekonsiliasi'];
        $bukti = $data['bukti_kas'];
        $depo = $data['deposito'];

        return [
            // 1. CEK REKENING KORAN
            [
                'check' => 'REKENING KORAN',
                'data' => [
                    'saldo_akhir_bank' => $rekoran['saldo_akhir'],
                    'total_debit' => $rekoran['total_debit'],
                    'total_kredit' => $rekoran['total_kredit'],
                ],
                'status' => $rekoran['valid'] ? 'VALID' : 'ERROR',
                'description' => 'Validasi saldo rekening koran'
            ],

            // 2. CEK BUKU BESAR
            [
                'check' => 'BUKU BESAR KAS & BANK',
                'data' => [
                    'saldo_akhir_buku' => $bukbes['saldo_akhir'],
                    'total_masuk' => $bukbes['total_masuk'],
                    'total_keluar' => $bukbes['total_keluar'],
                ],
                'status' => $bukbes['valid'] ? 'VALID' : 'ERROR',
                'description' => 'Validasi saldo buku besar'
            ],

            // 3. CEK REKONSILIASI
            [
                'check' => 'REKONSILIASI BANK',
                'data' => [
                    'saldo_buku' => $rekon['saldo_buku'],
                    'saldo_bank' => $rekon['saldo_bank'],
                    'selisih' => $rekon['selisih']
                ],
                'status' => $rekon['rekon_valid'] ? 'VALID' : 'WARNING',
                'description' => 'Cek rekonsiliasi bank'
            ],

            // 4. CROSS-CHECK BUKU vs BANK
            [
                'check' => 'SALDO BUKU vs REKENING',
                'data' => [
                    'saldo_buku' => $bukbes['saldo_akhir'],
                    'saldo_bank' => $rekoran['saldo_akhir'],
                    'selisih' => abs($bukbes['saldo_akhir'] - $rekoran['saldo_akhir'])
                ],
                'status' => abs($bukbes['saldo_akhir'] - $rekoran['saldo_akhir']) < 1000 ? 'VALID' : 'WARNING',
                'description' => 'Matching saldo buku vs bank'
            ],

            // 5. CEK BUKTI KAS
            [
                'check' => 'BUKTI KAS',
                'data' => [
                    'total_voucher' => $bukti['total_voucher'],
                    'jumlah_transaksi' => $bukti['jumlah_transaksi']
                ],
                'status' => $bukti['jumlah_transaksi'] > 0 ? 'VALID' : 'WARNING',
                'description' => 'Validasi bukti kas masuk/keluar'
            ],

            // 6. CEK DEPOSITO
            [
                'check' => 'DAFTAR DEPOSITO',
                'data' => [
                    'total_deposito' => $depo['total_deposito'],
                    'jumlah_deposito' => $depo['jumlah_deposito']
                ],
                'status' => 'VALID',
                'description' => 'Informasi deposito'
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