<?php

namespace App\Http\Controllers;

use App\Models\AuditSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\AuditExcelService;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\AuditExport;
use Illuminate\Support\Facades\Log;

class AuditController extends Controller
{
    /**
     * =========================
     * AUTHORIZATION
     * =========================
     */
    private function authorizeSession($session)
    {
        if ($session->user_id !== Auth::id()) abort(403);
    }

    /**
     * =========================
     * GET MODEL BY TYPE
     * =========================
     */
    private function getModelByType($type)
    {
        return match ($type) {
            'laporan-keuangan' => \App\Models\AuditLaporanKeuangan::class,
            'kas-bank' => \App\Models\AuditKasBank::class,
            'transaksi' => \App\Models\AuditTransaksi::class,
            'persediaan' => \App\Models\AuditInventory::class,
            'aset' => \App\Models\AuditAset::class,
            'pajak' => \App\Models\AuditPajak::class,
            'fraud' => \App\Models\AuditFraud::class,
            'internal-control' => \App\Models\AuditInternalControl::class,
            default => abort(404, 'Type tidak valid'),
        };
    }

    /**
     * =========================
     * UPLOAD PAGE
     * =========================
     */
    public function upload(AuditSession $session, $type)
    {
        $this->authorizeSession($session);

        $auditTypes = $this->getAuditTypes();
        if (!isset($auditTypes[$type])) abort(404);

        $model = $this->getModelByType($type);

        $data = $model::where('audit_session_id', $session->id)->get();

        return view('audit.upload', compact('session', 'type', 'auditTypes', 'data'));
    }

    /**
     * =========================
     * PROCESS
     * =========================
     */
// Di AuditController.php - method process()
/**
 * =========================
 * PROCESS
 * =========================
 */
public function process(Request $request, AuditSession $session, $type)
{
    $this->authorizeSession($session);

    $auditTypes = $this->getAuditTypes();
    if (!isset($auditTypes[$type])) abort(404);

    // VALIDASI FILE
    $rules = [];
    foreach ($auditTypes[$type]['files'] as $file) {
        $rules[$file] = 'nullable|file|mimes:xlsx,xls';
    }

    $request->validate($rules);

    // SIMPAN FILE
    $paths = [];
    foreach ($auditTypes[$type]['files'] as $file) {
        if ($request->hasFile($file)) {
            $uploadedFile = $request->file($file);
            $path = $uploadedFile->store('audits');
            $paths[$file] = $path;
            
            Log::info("File uploaded: {$file}", [
                'original_name' => $uploadedFile->getClientOriginalName(),
                'path' => $path
            ]);
        }
    }

    // DEBUG: Cek isi paths
    Log::info('Audit Paths:', $paths);

    // CEK: Apakah ada file yang diupload?
    if (empty($paths)) {
        return back()->with('error', 'Minimal upload 1 file!');
    }

    // WAJIB: SIMPAN KE SESSION
    $request->session()->put('audit_paths', $paths);

    try {
        $service = new AuditExcelService();

        // PROCESS & AUDIT
        $parsed = $service->processByType($type, $paths);
        $results = $service->auditByType($type, $parsed);

        // AMBIL MODEL SESUAI TYPE
        $model = $this->getModelByType($type);

        // HAPUS DATA LAMA
        $model::where('audit_session_id', $session->id)->delete();

        // SIMPAN DATA BARU
        foreach ($results as $row) {
            $model::create([
                'audit_session_id' => $session->id,
                'data' => json_encode(array_merge([
                    'check' => $row['check'],
                    'description' => $row['description'],
                    'source' => $row['source'] ?? []
                ], $row['data'])),
                'status' => $row['status']
            ]);
        }

        Log::info('Audit completed successfully', [
            'session_id' => $session->id,
            'type' => $type,
            'total_results' => count($results)
        ]);

        return redirect()->route('audit.result', [$session, $type])
            ->with('success', 'Audit berhasil diproses!');

    } catch (\Exception $e) {
        Log::error('Audit process failed', [
            'session_id' => $session->id,
            'type' => $type,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);

        return back()->with('error', 'Gagal memproses audit: ' . $e->getMessage());
    }
}

    /**
     * =========================
     * RESULT
     * =========================
     */
    public function result(AuditSession $session, $type)
    {
        $this->authorizeSession($session);

        $model = $this->getModelByType($type);

        $data = $model::where('audit_session_id', $session->id)->get();

        $hasError = $data->where('status', 'ERROR')->count() > 0;

        $kesimpulan = $hasError
            ? 'Ditemukan anomali, perlu investigasi lebih lanjut'
            : 'Laporan valid dan konsisten';

        return view('audit.result', [
            'session' => $session,
            'type' => $type,
            'results' => [
                'details' => $data,
                'kesimpulan' => $kesimpulan
            ],
            'details' => $data
        ]);
    }

    /**
     * =========================
     * DOWNLOAD
     * =========================
     */
    public function download($session, $type)
    {
        $session = AuditSession::findOrFail($session);

        $this->authorizeSession($session);

        $model = $this->getModelByType($type);

        $data = $model::where('audit_session_id', $session->id)->get();

        if ($data->isEmpty()) {
            return back()->with('error', 'Belum ada data audit');
        }

        // ambil path dari session / DB
        $paths = session()->get('audit_paths');

        if (!$paths) {
            return back()->with('error', 'File tidak ditemukan, upload ulang');
        }

        return Excel::download(
            new AuditExport($data, $paths, $type),
            'audit_'.$type.'.xlsx'
        );
    }

    /**
     * =========================
     * AUDIT TYPES
     * =========================
     */
    private function getAuditTypes()
    {
        return [
            'laporan-keuangan' => [
                'name' => 'Audit Laporan Keuangan',
                'files' => ['neraca', 'laba_rugi', 'arus_kas', 'perubahan_ekuitas', 'calk'],
            ],
            'kas-bank' => [
                'name' => 'Audit Kas & Bank',
                'files' => [
                    'rekening_koran',      // 1. Bank Statements
                    'buku_besar_kas_bank', // 2. Buku Besar Kas & Bank
                    'rekonsiliasi_bank',   // 3. Rekonsiliasi Bank
                    'bukti_kas',           // 4. Bukti Kas Masuk/Keluar (voucher, cek, giro)
                    'daftar_deposito'      // 5. Daftar Deposito
                ],
            ],
            'transaksi' => [
                'name' => 'Audit Transaksi',
                'files' => [
                    'transaksi',       // Data Transaksi
                    'jurnal_umum',     // Jurnal Umum
                    'invoice',         // Invoice
                    'purchase_order',  // Purchase Order
                    'delivery_order',  // Delivery Order
                ],
            ],
            'persediaan' => [
                'name' => 'Audit Persediaan',
                'files' => [
                    'persediaan',      // Data Stok Sistem
                    'stock_opname',    // Stok Fisik
                    'mutasi_barang',   // Pergerakan barang
                    'kartu_stok',      // Kartu Stok
                ],
            ],
            'aset' => [
                'name' => 'Audit Aset',
                'files' => [
                    'aset_tetap',      // Daftar Aset
                    'penyusutan',      // Penyusutan Aset
                    'pembelian_aset',  // Pembelian Aset (Optional)
                    'mutasi_aset',     // Mutasi Aset (Optional)
                ],
            ],
            'pajak' => [
                'name' => 'Audit Pajak',
                'files' => [
                    'pph',             // Rekap Pajak
                    'ppn',             // Faktur Pajak
                    'pembayaran_pajak', // Pembayaran Pajak (Optional)
                ],
            ],
            'fraud' => [
                'name' => 'Audit Fraud Detection',
                'files' => [
                    'transaksi',       // Semua File Input (gabungan semua data audit)
                    'jurnal',          // Data tambahan untuk deteksi fraud
                ],
            ],
            'internal-control' => [
                'name' => 'Audit Internal Control',
                'files' => [
                    'sop',             // SOP
                    'approval_matrix', // Approval Matrix
                ],
            ],
        ];
    }
}